<?php
require 'config.php';

try {
    $sql = "
    ALTER TABLE private_messages 
    ADD COLUMN reply_to_id INT NULL;
    ";
    $pdo->exec($sql);
    
    $sql2 = "
    ALTER TABLE private_messages 
    ADD CONSTRAINT fk_pm_reply 
    FOREIGN KEY (reply_to_id) REFERENCES private_messages(id) ON DELETE SET NULL;
    ";
    $pdo->exec($sql2);
    
    echo "Tabel private_messages berhasil diperbarui.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
