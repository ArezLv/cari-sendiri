<?php
require 'config.php';

try {
    $sql = "
    ALTER TABLE private_messages 
    ADD COLUMN deleted_by_sender BOOLEAN DEFAULT FALSE,
    ADD COLUMN deleted_by_receiver BOOLEAN DEFAULT FALSE,
    ADD COLUMN is_deleted_for_all BOOLEAN DEFAULT FALSE;
    ";
    
    $pdo->exec($sql);
    echo "Tabel private_messages berhasil diperbarui dengan kolom penghapusan.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
