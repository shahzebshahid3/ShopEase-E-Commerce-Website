<?php
// ============================================================
// ShopEase AI — Database Connection
// ============================================================
if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'shopease');
if (!defined('DB_PORT')) define('DB_PORT', 3306);
if (!defined('DB_AUTO_MIGRATE')) define('DB_AUTO_MIGRATE', false);

if (!defined('SITE_NAME')) define('SITE_NAME', 'ShopEase AI');

// Dynamically determine the base URL
if (!defined('SITE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $projectName = basename(dirname(__DIR__));
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $baseUri = '';
    if (strpos($scriptName, '/' . $projectName) !== false) {
        $baseUri = '/' . $projectName;
    }
    define('SITE_URL', $protocol . $host . $baseUri);
}

if (!defined('SITE_EMAIL'))  define('SITE_EMAIL', 'shopeasesep@gmail.com');
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', 'shopeasesep@gmail.com');
if (!defined('CURRENCY'))    define('CURRENCY', 'Rs.');
if (!defined('CURRENCY_CODE')) define('CURRENCY_CODE', 'PKR');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    
    // Run schema setup only during explicit maintenance/migration, not on every page load.
    if (DB_AUTO_MIGRATE) {
    try {
        // Check if table users exists
        $tableExists = false;
        try {
            $result = $pdo->query("SELECT 1 FROM users LIMIT 1");
            $tableExists = ($result !== false);
        } catch (PDOException $e) {
            $tableExists = false;
        }

        if (!$tableExists) {
            // Table doesn't exist, create it with all columns or at least base columns
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    phone VARCHAR(20) DEFAULT NULL,
                    address TEXT DEFAULT NULL,
                    city VARCHAR(80) DEFAULT NULL,
                    role ENUM('customer','admin') DEFAULT 'customer',
                    avatar VARCHAR(255) DEFAULT NULL,
                    loyalty_points INT DEFAULT 0,
                    email_verified TINYINT(1) DEFAULT 1,
                    verification_token VARCHAR(100) DEFAULT NULL,
                    reset_token VARCHAR(100) DEFAULT NULL,
                    reset_expires DATETIME DEFAULT NULL,
                    last_login DATETIME DEFAULT NULL,
                    is_active TINYINT(1) DEFAULT 1,
                    remember_token VARCHAR(100) DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } elseif (DB_AUTO_MIGRATE) {
            // Table exists, check structure and add missing columns
            $columnsInfo = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
            $columns = array_column($columnsInfo, 'Field');

            // Check required columns: name, email, password, phone, address, created_at
            if (!in_array('name', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN name VARCHAR(100) NOT NULL");
            }
            
            // Ensure email exists, is VARCHAR(255) and UNIQUE
            if (!in_array('email', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NOT NULL UNIQUE");
            } else {
                $emailCol = null;
                foreach ($columnsInfo as $col) {
                    if ($col['Field'] === 'email') {
                        $emailCol = $col;
                        break;
                    }
                }
                if ($emailCol) {
                    if ($emailCol['Type'] !== 'varchar(255)') {
                        try {
                            $pdo->exec("ALTER TABLE users MODIFY COLUMN email VARCHAR(255) NOT NULL");
                        } catch (Exception $e) {}
                    }
                    if ($emailCol['Key'] !== 'UNI' && $emailCol['Key'] !== 'PRI') {
                        try {
                            $pdo->exec("ALTER TABLE users ADD UNIQUE (email)");
                        } catch (Exception $e) {}
                    }
                }
            }

            // Ensure password exists and can store hashed passwords (VARCHAR(255))
            if (!in_array('password', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) NOT NULL");
            } else {
                $passCol = null;
                foreach ($columnsInfo as $col) {
                    if ($col['Field'] === 'password') {
                        $passCol = $col;
                        break;
                    }
                }
                if ($passCol) {
                    preg_match('/varchar\((\d+)\)/', $passCol['Type'], $matches);
                    $len = isset($matches[1]) ? (int)$matches[1] : 0;
                    if ($len < 255) {
                        try {
                            $pdo->exec("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL");
                        } catch (Exception $e) {}
                    }
                }
            }

            // Check and add other missing columns (to avoid SQL errors elsewhere in the app)
            if (!in_array('phone', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
            }
            if (!in_array('address', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN address TEXT DEFAULT NULL");
            }
            if (!in_array('city', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN city VARCHAR(80) DEFAULT NULL");
            }
            if (!in_array('role', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('customer','admin') DEFAULT 'customer'");
            }
            if (!in_array('avatar', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
            }
            if (!in_array('loyalty_points', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN loyalty_points INT DEFAULT 0");
            }
            if (!in_array('email_verified', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 1");
            }
            if (!in_array('verification_token', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN verification_token VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('reset_token', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('reset_expires', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN reset_expires DATETIME DEFAULT NULL");
            }
            if (!in_array('last_login', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN last_login DATETIME DEFAULT NULL");
            }
            if (!in_array('is_active', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1");
            }
            if (!in_array('remember_token', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN remember_token VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('created_at', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
        }

        // Automatically create the admins table and ensure required columns exist
        $adminsTableExists = false;
        try {
            $result = $pdo->query("SELECT 1 FROM admins LIMIT 1");
            $adminsTableExists = ($result !== false);
        } catch (PDOException $e) {
            $adminsTableExists = false;
        }

        if (!$adminsTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS admins (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(100) NOT NULL,
                    name VARCHAR(100) DEFAULT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    role VARCHAR(50) DEFAULT 'admin',
                    phone VARCHAR(20) DEFAULT NULL,
                    avatar VARCHAR(255) DEFAULT NULL,
                    remember_token VARCHAR(100) DEFAULT NULL,
                    reset_token VARCHAR(100) DEFAULT NULL,
                    reset_expires DATETIME DEFAULT NULL,
                    last_login DATETIME DEFAULT NULL,
                    is_active TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            
            // Seed the ShopEase admin account (password: 3june2006shahzeb)
            $defaultPass = password_hash('3june2006shahzeb', PASSWORD_DEFAULT);
            $stmtSeed = $pdo->prepare("INSERT INTO admins (username, name, email, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmtSeed->execute(['shopeasesep', 'ShopEase Admin', 'shopeasesep@gmail.com', $defaultPass, 'admin']);
        } else {
            // Table exists; make sure the default admin exists without expensive repair work on every request.
            $correctAdminEmail = 'shopeasesep@gmail.com';

            // Check if our admin already exists
            $stmtCheck = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
            $stmtCheck->execute([$correctAdminEmail]);
            $existingAdmin = $stmtCheck->fetch();

            if (!$existingAdmin) {
                // Insert fresh
                $correctPass = password_hash('3june2006shahzeb', PASSWORD_DEFAULT);
                $stmtInsert = $pdo->prepare("INSERT INTO admins (username, name, email, password, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                $stmtInsert->execute(['shopeasesep', 'ShopEase Admin', $correctAdminEmail, $correctPass, 'admin']);
            }

            if (DB_AUTO_MIGRATE) {
            // Also check structure and add missing columns
            $adminColumnsInfo = $pdo->query("DESCRIBE admins")->fetchAll(PDO::FETCH_ASSOC);
            $adminColumns = array_column($adminColumnsInfo, 'Field');

            if (!in_array('username', $adminColumns)) {
            }
            if (!in_array('name', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN name VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('email', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN email VARCHAR(255) NOT NULL UNIQUE");
            }
            if (!in_array('password', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN password VARCHAR(255) NOT NULL");
            }
            if (!in_array('role', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN role VARCHAR(50) DEFAULT 'admin'");
            }
            if (!in_array('phone', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
            }
            if (!in_array('avatar', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
            }
            if (!in_array('remember_token', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN remember_token VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('reset_token', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
            }
            if (!in_array('reset_expires', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN reset_expires DATETIME DEFAULT NULL");
            }
            if (!in_array('last_login', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN last_login DATETIME DEFAULT NULL");
            }
            if (!in_array('is_active', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN is_active TINYINT(1) DEFAULT 1");
            }
            if (!in_array('created_at', $adminColumns)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
            }
        }

        // Automatically create the email_logs table and ensure required columns exist
        $emailLogsTableExists = false;
        try {
            $result = $pdo->query("SELECT 1 FROM email_logs LIMIT 1");
            $emailLogsTableExists = ($result !== false);
        } catch (PDOException $e) {
            $emailLogsTableExists = false;
        }

        if (!$emailLogsTableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS email_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    recipient VARCHAR(255) NOT NULL,
                    subject VARCHAR(255) NOT NULL,
                    body LONGTEXT NOT NULL,
                    status ENUM('success', 'failed') NOT NULL,
                    error_message TEXT DEFAULT NULL,
                    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } elseif (DB_AUTO_MIGRATE) {
            // Table exists, check structure and add missing columns
            $emailLogsColumnsInfo = $pdo->query("DESCRIBE email_logs")->fetchAll(PDO::FETCH_ASSOC);
            $emailLogsColumns = array_column($emailLogsColumnsInfo, 'Field');

            if (!in_array('recipient', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN recipient VARCHAR(255) NOT NULL");
            }
            if (!in_array('subject', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN subject VARCHAR(255) NOT NULL");
            }
            if (!in_array('body', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN body LONGTEXT NOT NULL");
            }
            if (!in_array('status', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN status ENUM('success', 'failed') NOT NULL");
            }
            if (!in_array('error_message', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN error_message TEXT DEFAULT NULL");
            }
            if (!in_array('sent_at', $emailLogsColumns)) {
                $pdo->exec("ALTER TABLE email_logs ADD COLUMN sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
        }
    } catch (PDOException $e) {
        error_log("Database table auto-setup error: " . $e->getMessage());
    }
    }
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// Session start (if not already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
