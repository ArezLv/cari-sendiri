<?php
require 'config.php';
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'");
    $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'blocked') DEFAULT 'active'");
    
    $adminUser = 'ArezLv';
    $adminPass = password_hash('lanaanjing', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$adminUser]);
    if ($stmt->rowCount() == 0) {
        $stmtInsert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmtInsert->execute([$adminUser, $adminPass]);
        echo "Admin ArezLv created.\n";
    } else {
        $stmtUpdate = $pdo->prepare("UPDATE users SET role = 'admin', password = ? WHERE username = ?");
        $stmtUpdate->execute([$adminPass, $adminUser]);
        echo "Admin ArezLv updated.\n";
    }
    
    echo "Done.";
} catch (Exception $e) {
    echo $e->getMessage();
}
