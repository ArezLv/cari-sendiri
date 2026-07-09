<?php
require_once 'auth.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_id = $_POST['report_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    if (empty($report_id) || empty($action)) {
        header("Location: reports.php");
        exit;
    }

    try {
        // Cek kepemilikan laporan
        $stmt = $pdo->prepare("SELECT user_id, image FROM items_reports WHERE id = ?");
        $stmt->execute([$report_id]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($report && ($report['user_id'] == $user_id || (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'))) {
            if ($action === 'resolve') {
                // Update status ke resolved
                $updateStmt = $pdo->prepare("UPDATE items_reports SET status = 'resolved' WHERE id = ?");
                $updateStmt->execute([$report_id]);
                header("Location: resolved.php");
                exit;
            } elseif ($action === 'reopen' && $_SESSION['role'] === 'admin') {
                // Update status ke open (Post Ulang)
                $updateStmt = $pdo->prepare("UPDATE items_reports SET status = 'open' WHERE id = ?");
                $updateStmt->execute([$report_id]);
                
                // Redirect ke halaman detail untuk melihatnya lagi, atau reports.php
                header("Location: detail.php?id=" . $report_id);
                exit;
            } elseif ($action === 'delete') {
                // Hapus gambar laporan jika ada
                if (!empty($report['image']) && file_exists("uploads/reports/" . $report['image'])) {
                    unlink("uploads/reports/" . $report['image']);
                }
                
                // Hapus komentar beserta gambar-gambarnya
                $stmtC = $pdo->prepare("SELECT image FROM comments WHERE report_id = ?");
                $stmtC->execute([$report_id]);
                $comments = $stmtC->fetchAll(PDO::FETCH_ASSOC);
                foreach($comments as $c) {
                    if(!empty($c['image']) && file_exists("uploads/comments/" . $c['image'])) {
                        unlink("uploads/comments/" . $c['image']);
                    }
                }
                $pdo->prepare("DELETE FROM comments WHERE report_id = ?")->execute([$report_id]);
                
                // Hapus laporan
                $delStmt = $pdo->prepare("DELETE FROM items_reports WHERE id = ?");
                $delStmt->execute([$report_id]);
                
                header("Location: reports.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
header("Location: index.php");
exit;
?>
