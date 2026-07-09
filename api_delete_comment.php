<?php
require_once 'auth.php';
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $comment_id = (int)($data['comment_id'] ?? 0);

    if (empty($comment_id)) {
        echo json_encode(['status' => 'error', 'message' => 'ID Komentar tidak valid.']);
        exit;
    }

    $user_id = $_SESSION['user_id'];

    try {
        // Cek apakah komentar ada dan milik user yang sedang login, atau user adalah admin
        if ($_SESSION['role'] === 'admin') {
            $stmtCheck = $pdo->prepare("SELECT id FROM comments WHERE id = ?");
            $stmtCheck->execute([$comment_id]);
        } else {
            $stmtCheck = $pdo->prepare("SELECT id FROM comments WHERE id = ? AND user_id = ?");
            $stmtCheck->execute([$comment_id, $user_id]);
        }
        if ($stmtCheck->fetch()) {
            $stmtDel = $pdo->prepare("DELETE FROM comments WHERE id = ?");
            $stmtDel->execute([$comment_id]);
            echo json_encode(['status' => 'success', 'message' => 'Komentar berhasil dihapus.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak berhak menghapus komentar ini.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus komentar.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
}
?>
