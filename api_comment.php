<?php
require_once 'auth.php';
require_once 'config.php';

// Set header response sebagai JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false) {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        $report_id = (int)($data['report_id'] ?? 0);
        $comment_text = trim($data['comment_text'] ?? '');
        $reply_to_id = isset($data['reply_to_id']) && $data['reply_to_id'] !== '' ? (int)$data['reply_to_id'] : null;
        $edit_comment_id = isset($data['edit_comment_id']) && $data['edit_comment_id'] !== '' ? (int)$data['edit_comment_id'] : null;
    } else {
        $report_id = (int)($_POST['report_id'] ?? 0);
        $comment_text = trim($_POST['comment_text'] ?? '');
        $reply_to_id = isset($_POST['reply_to_id']) && $_POST['reply_to_id'] !== '' ? (int)$_POST['reply_to_id'] : null;
        $edit_comment_id = isset($_POST['edit_comment_id']) && $_POST['edit_comment_id'] !== '' ? (int)$_POST['edit_comment_id'] : null;
    }

    // Menggunakan user asli dari session login
    $user_id = $_SESSION['user_id']; 
    $username = $_SESSION['username'];
    $avatar = $_SESSION['avatar'] ?? null; // Pastikan session avatar ada atau ambil dari db jika perlu.

    if (empty($report_id) || (empty($comment_text) && empty($_FILES['comment_image']['name']))) {
        echo json_encode(['status' => 'error', 'message' => 'Pesan atau gambar tidak boleh kosong.']);
        exit;
    }

    // Handle Image Upload
    $imagePath = null;
    if (isset($_FILES['comment_image']) && $_FILES['comment_image']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = [
            'image/jpeg', 'image/png', 'image/jpg', 'image/gif',
            'application/pdf', 
            'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-rar-compressed',
            'text/plain'
        ];
        $fileType = $_FILES['comment_image']['type'];
        
        if (in_array($fileType, $allowedTypes) || true) { // Relaxing strict mime to allow general files
            $ext = strtolower(pathinfo($_FILES['comment_image']['name'], PATHINFO_EXTENSION));
            $fileName = uniqid('comment_') . '.' . $ext;
            $targetDir = 'uploads/comments/';
            
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $targetPath = $targetDir . $fileName;
            
            if (move_uploaded_file($_FILES['comment_image']['tmp_name'], $targetPath)) {
                $imagePath = $fileName;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Format file tidak didukung.']);
            exit;
        }
    }

    try {
        // Cek status report
        $stmtRep = $pdo->prepare("SELECT status FROM items_reports WHERE id = ?");
        $stmtRep->execute([$report_id]);
        $repStatus = $stmtRep->fetchColumn();

        if ($repStatus === 'resolved' && $_SESSION['role'] !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Kasus sudah ditutup, Anda tidak bisa mengirim pesan.']);
            exit;
        }

        if ($edit_comment_id) {
            // Proses Edit Komentar
            // Pastikan komentar adalah milik user yang sedang login
            $stmtCheck = $pdo->prepare("SELECT id FROM comments WHERE id = ? AND user_id = ?");
            $stmtCheck->execute([$edit_comment_id, $user_id]);
            if ($stmtCheck->fetch()) {
                $stmtUpdate = $pdo->prepare("UPDATE comments SET comment_text = ? WHERE id = ?");
                $stmtUpdate->execute([$comment_text, $edit_comment_id]);
                echo json_encode([
                    'status' => 'success',
                    'action' => 'edit',
                    'data' => [
                        'comment_id' => $edit_comment_id,
                        'comment_text' => htmlspecialchars($comment_text)
                    ]
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki akses untuk mengedit komentar ini.']);
            }
        } else {
            // Insert komentar baru ke database
            $stmt = $pdo->prepare("INSERT INTO comments (report_id, user_id, comment_text, image, reply_to_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$report_id, $user_id, $comment_text, $imagePath, $reply_to_id]);
            $newCommentId = $pdo->lastInsertId();

            // Ambil nama pengirim dan role dari database
            $stmtUser = $pdo->prepare("SELECT username, avatar, role FROM users WHERE id = ?");
            $stmtUser->execute([$user_id]);
            $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
            $username = $userData['username'];
            $avatar = $userData['avatar'];
            $role = $userData['role'];
            
            // Ambil data user yang di-reply jika ada
            $reply_username = null;
            $reply_text = null;
            $reply_avatar = null;
            if ($reply_to_id) {
                $stmtReply = $pdo->prepare("SELECT c.comment_text, u.username, u.avatar FROM comments c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
                $stmtReply->execute([$reply_to_id]);
                $replyData = $stmtReply->fetch(PDO::FETCH_ASSOC);
                if ($replyData) {
                    $reply_username = $replyData['username'];
                    $reply_text = $replyData['comment_text'];
                    $reply_avatar = $replyData['avatar'];
                }
            }

            // Berikan respon sukses beserta data untuk dirender ke UI
            echo json_encode([
                'status' => 'success',
                'action' => 'new',
                'data' => [
                    'id' => $newCommentId,
                    'user_id' => $user_id,
                    'sender_name' => $username,
                    'avatar' => $avatar,
                    'role' => $role,
                    'comment_text' => htmlspecialchars($comment_text),
                    'image' => $imagePath ? htmlspecialchars($imagePath) : null,
                    'time_formatted' => date('H:i'),
                    'reply_to_id' => $reply_to_id,
                    'reply_username' => $reply_username,
                    'reply_avatar' => $reply_avatar,
                    'reply_text' => $reply_text ? htmlspecialchars(substr($reply_text, 0, 50)) : null
                ]
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan komentar.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
}
?>
