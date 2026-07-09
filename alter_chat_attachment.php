<?php
require 'config.php';

try {
    $sql = "
    ALTER TABLE private_messages 
    ADD COLUMN attachment VARCHAR(255) NULL;
    ";
    
    $pdo->exec($sql);
    echo "Tabel private_messages berhasil diperbarui dengan kolom attachment.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
