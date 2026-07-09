<?php
require 'config.php';
$stmt = $pdo->query('DESCRIBE comments');
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
header('Content-Type: application/json');
echo json_encode($result);
