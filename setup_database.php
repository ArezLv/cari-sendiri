<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Koneksi awal tanpa nama database untuk membuat database jika belum ada
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 1. Buat Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS lostandfound");
    $pdo->exec("USE lostandfound");
    
    // 2. Buat Tabel Users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            avatar VARCHAR(255) NULL,
            role ENUM('user', 'admin') DEFAULT 'user',
            status ENUM('active', 'blocked') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Seed Admin Account
    $adminUser = 'ArezLv';
    $adminPass = password_hash('lanaanjing', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$adminUser]);
    if ($stmt->rowCount() == 0) {
        $stmtInsert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmtInsert->execute([$adminUser, $adminPass]);
    }
    
    // 3. Buat Tabel Reports
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS items_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            type ENUM('lost', 'found') NOT NULL,
            category_id INT NOT NULL,
            location VARCHAR(255) NOT NULL,
            image VARCHAR(255) NULL,
            status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 4. Buat Tabel Comments
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            report_id INT NOT NULL,
            user_id INT NOT NULL,
            comment_text TEXT NOT NULL,
            image VARCHAR(255) NULL,
            reply_to_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 5. Buat Tabel Notifications
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    echo "<div style='font-family: sans-serif; max-width: 600px; margin: 50px auto; text-align: center; background: #111214; color: white; padding: 30px; border-radius: 10px;'>";
    echo "<h1 style='color: #4ade80;'>✅ Setup Database Berhasil!</h1>";
    echo "<p>Database <b>lostandfound</b> dan seluruh tabelnya sudah siap digunakan.</p>";
    echo "<br>";
    echo "<a href='login.php' style='display: inline-block; background: #5865F2; color: white; text-decoration: none; padding: 10px 20px; border-radius: 5px; font-weight: bold;'>Ke Halaman Login</a>";
    echo "</div>";
    
} catch (PDOException $e) {
    die("Error Setup Database: " . $e->getMessage());
}
?>
