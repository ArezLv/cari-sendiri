<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$target_user_id = $input['user_id'] ?? 0;

if (!$target_user_id) {
    echo json_encode(['status' => 'error', 'message' => 'User ID tidak valid']);
    exit;
}

if ($target_user_id == $_SESSION['user_id']) {
    echo json_encode(['status' => 'error', 'message' => 'Anda tidak bisa memblokir diri sendiri']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
    $stmt->execute([$target_user_id]);
    
    echo json_encode(['status' => 'success', 'message' => 'User berhasil diblokir']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan database']);
}
?>
