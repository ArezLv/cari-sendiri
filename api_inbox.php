<?php
require_once 'auth.php';
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Parsing JSON input if sent via fetch
    $data = json_decode(file_get_contents('php://input'), true);
    if ($data) {
        $action = $data['action'] ?? $action;
    } else {
        $action = $_POST['action'] ?? $action;
    }

    if ($action === 'send') {
        $receiver_id = $data['receiver_id'] ?? $_POST['receiver_id'] ?? null;
        $message = trim($data['message'] ?? $_POST['message'] ?? '');
        $reply_to_id = $data['reply_to_id'] ?? $_POST['reply_to_id'] ?? null;
        $reply_to_id = !empty($reply_to_id) ? $reply_to_id : null;

        $attachment = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/messages/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $file = $_FILES['attachment'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','pdf','doc','docx','zip','rar','txt'];
            
            if (in_array($ext, $allowed)) {
                $filename = uniqid('msg_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    chmod($uploadDir . $filename, 0644);
                    $attachment = $filename;
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Ekstensi file tidak diizinkan']);
                exit;
            }
        }

        if (!$receiver_id || (empty($message) && empty($attachment))) {
            echo json_encode(['status' => 'error', 'message' => 'Pesan atau file tidak boleh kosong']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO private_messages (sender_id, receiver_id, message, reply_to_id, attachment) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $receiver_id, $message, $reply_to_id, $attachment]);
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'id' => $pdo->lastInsertId(),
                    'sender_id' => $user_id,
                    'receiver_id' => $receiver_id,
                    'message' => htmlspecialchars($message),
                    'attachment' => $attachment,
                    'time_formatted' => date('H:i')
                ]
            ]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengirim pesan']);
        }
        exit;
    }

    if ($action === 'end_call') {
        $channel_name = $data['channel_name'] ?? $_POST['channel_name'] ?? '';
        if ($channel_name) {
            $msgContent = '[AGORACALL:' . $channel_name . ']';
            try {
                $stmt = $pdo->prepare("UPDATE private_messages SET message = '[CALL_ENDED]' WHERE message = ? AND (sender_id = ? OR receiver_id = ?)");
                $stmt->execute([$msgContent, $user_id, $user_id]);
                echo json_encode(['status' => 'success']);
            } catch (PDOException $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database error']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Channel name empty']);
        }
        exit;
    }

    if ($action === 'delete') {
        $msg_id = $data['msg_id'] ?? null;
        $type = $data['type'] ?? null; // 'self' or 'all'
        
        if (!$msg_id || !$type) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM private_messages WHERE id = ?");
            $stmt->execute([$msg_id]);
            $msg = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$msg) {
                echo json_encode(['status' => 'error', 'message' => 'Pesan tidak ditemukan']);
                exit;
            }
            
            if ($msg['sender_id'] != $user_id && $msg['receiver_id'] != $user_id) {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
                exit;
            }
            
            if ($type === 'self') {
                if ($msg['sender_id'] == $user_id) {
                    $pdo->prepare("UPDATE private_messages SET deleted_by_sender = TRUE WHERE id = ?")->execute([$msg_id]);
                } else {
                    $pdo->prepare("UPDATE private_messages SET deleted_by_receiver = TRUE WHERE id = ?")->execute([$msg_id]);
                }
                echo json_encode(['status' => 'success']);
            } elseif ($type === 'all') {
                if ($msg['sender_id'] == $user_id) {
                    $pdo->prepare("UPDATE private_messages SET is_deleted_for_all = TRUE WHERE id = ?")->execute([$msg_id]);
                    echo json_encode(['status' => 'success']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Hanya pengirim yang dapat menghapus untuk semua']);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Tipe hapus tidak valid']);
            }
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus pesan']);
        }
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'fetch') {
        $other_user_id = $_GET['user_id'] ?? null;
        $last_id = $_GET['last_id'] ?? 0;

        if (!$other_user_id) {
            echo json_encode(['status' => 'error', 'message' => 'User ID tidak ditemukan']);
            exit;
        }

        try {
            // Update is_read
            $stmtUpdate = $pdo->prepare("UPDATE private_messages SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ? AND is_read = FALSE");
            $stmtUpdate->execute([$user_id, $other_user_id]);

            // Fetch messages
            $stmt = $pdo->prepare("
                SELECT pm.*, 
                       CASE 
                           WHEN DATE(pm.created_at) = CURDATE() THEN DATE_FORMAT(pm.created_at, '%H:%i')
                           WHEN DATE(pm.created_at) = CURDATE() - INTERVAL 1 DAY THEN CONCAT('Kemarin ', DATE_FORMAT(pm.created_at, '%H:%i'))
                           ELSE DATE_FORMAT(pm.created_at, '%d %b %Y %H:%i')
                       END as time_formatted,
                       pm2.message as reply_message,
                       u2.username as reply_username,
                       u2.avatar as reply_avatar
                FROM private_messages pm
                LEFT JOIN private_messages pm2 ON pm.reply_to_id = pm2.id
                LEFT JOIN users u2 ON pm2.sender_id = u2.id
                WHERE ((pm.sender_id = ? AND pm.receiver_id = ?) OR (pm.sender_id = ? AND pm.receiver_id = ?))
                  AND pm.id > ?
                  AND NOT (pm.sender_id = ? AND pm.deleted_by_sender = TRUE)
                  AND NOT (pm.receiver_id = ? AND pm.deleted_by_receiver = TRUE)
                ORDER BY pm.created_at ASC
            ");
            $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id, $last_id, $user_id, $user_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Process deleted messages
            foreach ($messages as &$m) {
                if ($m['is_deleted_for_all']) {
                    $m['message'] = "pesan terhapus";
                    $m['attachment'] = null;
                    $m['is_deleted'] = true;
                } else {
                    $m['is_deleted'] = false;
                }
                
                // If the message it replied to was deleted for all, mask it
                if ($m['reply_to_id']) {
                    $stmtCheck = $pdo->prepare("SELECT is_deleted_for_all FROM private_messages WHERE id = ?");
                    $stmtCheck->execute([$m['reply_to_id']]);
                    $replyMsg = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                    if ($replyMsg && $replyMsg['is_deleted_for_all']) {
                        $m['reply_message'] = "pesan terhapus";
                    }
                }
            }

            // Fetch other user detail if this is the first load
            $other_user = null;
            if ($last_id == 0) {
                $stmtUser = $pdo->prepare("SELECT id, username, avatar FROM users WHERE id = ?");
                $stmtUser->execute([$other_user_id]);
                $other_user = $stmtUser->fetch(PDO::FETCH_ASSOC);
            }

            echo json_encode([
                'status' => 'success',
                'messages' => $messages,
                'other_user' => $other_user
            ]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil pesan']);
        }
        exit;
    }
    
    if ($action === 'get_users') {
        $search = trim($_GET['search'] ?? '');
        if (empty($search)) {
            echo json_encode(['status' => 'success', 'users' => []]);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT id, username, avatar FROM users WHERE id != ? AND username LIKE ? ORDER BY username ASC LIMIT 50");
            $stmt->execute([$user_id, "%$search%"]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'users' => $users]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil data user']);
        }
        exit;
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
