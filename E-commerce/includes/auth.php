<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
// ============================================================
// ShopEase AI — Auth Helpers
// ============================================================
require_once __DIR__ . '/db.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['admin_id']);
}

function requireLogin(string $redirect = '/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . $redirect . '?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/admin/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function loginUser(array $user): void {
    global $pdo;
    
    // Clear previous user session variables to prevent data mixing on account switch
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    unset($_SESSION['user_email']);
    unset($_SESSION['user_avatar']);
    unset($_SESSION['user_role']);
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true); // Prevent session fixation
    }
    
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_name']   = $user['name'];
    $_SESSION['user_email']  = $user['email'];
    $_SESSION['user_role']   = 'customer';
    $_SESSION['user_avatar'] = $user['avatar'] ?? null;
    
    // Remember Me functionality
    if (!empty($_POST['remember_me'])) {
        $token = generateToken(32);
        $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
        // Secure, HttpOnly cookie valid for 30 days
        setcookie('remember_me_user', $token, time() + 30*24*60*60, '/', '', false, true);
    }

    // Update last login
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
}

function loginAdmin(array $admin): void {
    global $pdo;
    
    // Clear previous admin session variables
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_role']);
    unset($_SESSION['admin_avatar']);
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true); // Prevent session fixation
    }
    
    $_SESSION['admin_id']       = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'] ?? $admin['name'] ?? '';
    $_SESSION['admin_email']    = $admin['email'];
    $_SESSION['admin_role']     = $admin['role'] ?? 'admin';
    $_SESSION['admin_avatar']   = $admin['avatar'] ?? null;
    
    // Remember Me functionality for admin
    if (!empty($_POST['remember_me'])) {
        $token = generateToken(32);
        $stmt = $pdo->prepare("UPDATE admins SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $admin['id']]);
        setcookie('remember_me_admin', $token, time() + 30*24*60*60, '/', '', false, true);
    }

    // Update last login
    $stmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$admin['id']]);
}

function logoutUser(): void {
    global $pdo;
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$userId]);
        
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['user_email']);
        unset($_SESSION['user_role']);
        unset($_SESSION['user_avatar']);
    }
    
    // Clear Remember Me cookie
    if (isset($_COOKIE['remember_me_user'])) {
        setcookie('remember_me_user', '', time() - 3600, '/');
    }
}

function logoutAdmin(): void {
    global $pdo;
    if (isset($_SESSION['admin_id'])) {
        $adminId = $_SESSION['admin_id'];
        $stmt = $pdo->prepare("UPDATE admins SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$adminId]);
        
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_username']);
        unset($_SESSION['admin_email']);
        unset($_SESSION['admin_role']);
        unset($_SESSION['admin_avatar']);
    }
    
    // Clear Remember Me cookie
    if (isset($_COOKIE['remember_me_admin'])) {
        setcookie('remember_me_admin', '', time() - 3600, '/');
    }
}

function getCurrentUser(): ?array {
    global $pdo;
    
    // Intelligently check if we are currently serving an admin script
    $isAdminPage = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
    
    if ($isAdminPage) {
        if (isset($_SESSION['admin_id'])) {
            $stmt = $pdo->prepare("SELECT id, username, name, email, role, avatar FROM admins WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id']]);
            $admin = $stmt->fetch();
            if ($admin) {
                $admin['role'] = $admin['role'] ?? 'admin';
                if (!isset($admin['name']) && isset($admin['username'])) {
                    $admin['name'] = $admin['username'];
                }
                if (!isset($admin['username']) && isset($admin['name'])) {
                    $admin['username'] = $admin['name'];
                }
                return $admin;
            }
        }
        return null;
    } else {
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT id, name, email, avatar FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if ($user) {
                $user['role'] = 'customer';
                return $user;
            }
        }
        return null;
    }
}

function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

function generateToken(int $length = 64): string {
    return bin2hex(random_bytes($length / 2));
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Remember Me Auto-Login Handler for Users
if (!isLoggedIn() && isset($_COOKIE['remember_me_user'])) {
    $token = $_COOKIE['remember_me_user'];
    
    $stmt = $pdo->prepare("SELECT id, name, email, avatar FROM users WHERE remember_token = ? AND remember_token IS NOT NULL AND is_active = 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) {
        loginUser($user);
    }
}

// Remember Me Auto-Login Handler for Admins
if (!isAdmin() && isset($_COOKIE['remember_me_admin'])) {
    $token = $_COOKIE['remember_me_admin'];
    
    $stmt = $pdo->prepare("SELECT id, username, name, email, role, avatar FROM admins WHERE remember_token = ? AND remember_token IS NOT NULL AND is_active = 1");
    $stmt->execute([$token]);
    $admin = $stmt->fetch();
    if ($admin) {
        loginAdmin($admin);
    }
}

