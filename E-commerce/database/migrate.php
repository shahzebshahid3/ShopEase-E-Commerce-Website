<?php
// ============================================================
// ShopEase AI — Database Migration Runner
// ============================================================
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain');

try {
    echo "Starting migration...\n";

    // 1. Create Admins Table
    echo "Creating 'admins' table if it doesn't exist...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL,
            name VARCHAR(100) DEFAULT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'admin',
            phone VARCHAR(20) DEFAULT NULL,
            avatar VARCHAR(255) DEFAULT NULL,
            remember_token VARCHAR(100) DEFAULT NULL,
            reset_token VARCHAR(100) DEFAULT NULL,
            reset_expires DATETIME DEFAULT NULL,
            last_login DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Seed Admin User
    echo "Seeding/Updating Admin credentials...\n";
    $adminEmail = 'shopeasesep@gmail.com';
    $adminName = 'Shahzeb Shahid';
    $adminUsername = 'admin';
    $adminPass = password_hash('Shahzeb1234', PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$adminEmail]);
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE admins SET password = ?, name = ?, username = ? WHERE email = ?");
        $stmt->execute([$adminPass, $adminName, $adminUsername, $adminEmail]);
        echo "Admin account updated successfully.\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO admins (username, name, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
        $stmt->execute([$adminUsername, $adminName, $adminEmail, $adminPass]);
        echo "Admin account created successfully.\n";
    }

    // 2.5. Alter Admins Table (Add reset_token, reset_expires)
    echo "Checking 'admins' table columns...\n";
    $adminCols = $pdo->query("DESCRIBE admins")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('reset_token', $adminCols)) {
        $pdo->exec("ALTER TABLE admins ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
        echo "Added 'reset_token' to 'admins' table.\n";
    }
    if (!in_array('reset_expires', $adminCols)) {
        $pdo->exec("ALTER TABLE admins ADD COLUMN reset_expires DATETIME DEFAULT NULL");
        echo "Added 'reset_expires' to 'admins' table.\n";
    }

    // 3. Alter Users Table (Add remember_token)
    echo "Checking 'users' table columns...\n";
    $userCols = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('remember_token', $userCols)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN remember_token VARCHAR(100) DEFAULT NULL");
        echo "Added 'remember_token' to 'users' table.\n";
    }
    if (!in_array('is_active', $userCols)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1 AFTER last_login");
        echo "Added 'is_active' to 'users' table.\n";
    } else {
        echo "'is_active' column already exists in 'users' table.\n";
    }

    // 4. Alter Orders Table (Add tracking_id, latitude, longitude)
    echo "Checking 'orders' table columns...\n";
    $orderCols = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('tracking_id', $orderCols)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN tracking_id VARCHAR(50) UNIQUE DEFAULT NULL AFTER order_number");
        echo "Added 'tracking_id' to 'orders' table.\n";
    }
    if (!in_array('latitude', $orderCols)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN latitude VARCHAR(50) DEFAULT NULL");
        echo "Added 'latitude' to 'orders' table.\n";
    }
    if (!in_array('longitude', $orderCols)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN longitude VARCHAR(50) DEFAULT NULL");
        echo "Added 'longitude' to 'orders' table.\n";
    }

    // 5. Create Tracking Table
    echo "Creating 'tracking' table if it doesn't exist...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tracking (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            tracking_id VARCHAR(50) NOT NULL,
            status VARCHAR(100) NOT NULL,
            description TEXT,
            location VARCHAR(150),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 6. Create Notifications Table
    echo "Creating 'notifications' table if it doesn't exist...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT,
            data JSON DEFAULT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 7. Create Email Logs Table
    echo "Creating 'email_logs' table if it doesn't exist...\n";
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

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
