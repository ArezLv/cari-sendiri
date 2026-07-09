<?php require 'config.php'; $stmt = $pdo->query('DESCRIBE private_messages'); print_r($stmt->fetchAll(PDO::FETCH_ASSOC)); ?>
