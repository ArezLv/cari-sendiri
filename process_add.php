<?php
require_once 'auth.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil & Validasi input dari form
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type        = trim($_POST['type'] ?? ''); // 'lost' atau 'found'
    $category_id = (int)($_POST['category_id'] ?? 0);
    $location    = trim($_POST['location'] ?? '');
    
    // Menggunakan user_id asli dari session login
    $user_id     = $_SESSION['user_id'];

    if (empty($title) || empty($description) || empty($type) || empty($category_id) || empty($location)) {
        die("Gagal: Semua field wajib diisi.");
    }

    // 1.5 Handle file upload
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        $fileType = $_FILES['image']['type'];
        
        if (in_array($fileType, $allowedTypes)) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('report_') . '.' . $ext;
            $targetDir = 'uploads/reports/';
            
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $targetPath = $targetDir . $fileName;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = $fileName;
            }
        }
    }

    try {
        // === MULAI TRANSACTION ===
        $pdo->beginTransaction();

        // 2. Insert Laporan Baru ke tabel items_reports
        $stmtInsert = $pdo->prepare("
            INSERT INTO items_reports (title, description, type, category_id, location, image, status, user_id) 
            VALUES (?, ?, ?, ?, ?, ?, 'open', ?)
        ");
        $stmtInsert->execute([$title, $description, $type, $category_id, $location, $imagePath, $user_id]);
        
        // Ambil ID dari laporan yang baru saja dibuat
        $newReportId = $pdo->lastInsertId();

        // 3. Logika Matching Otomatis (Cari Kecocokan)
        // Tentukan tipe yang berlawanan
        $oppositeType = ($type === 'lost') ? 'found' : 'lost';

        // Query SELECT mencari laporan dengan tipe berlawanan, kategori sama, dan masih open.
        // Kita juga pastikan tidak mencocokkan dengan laporan milik user itu sendiri.
        $stmtMatch = $pdo->prepare("
            SELECT id, user_id, title 
            FROM items_reports 
            WHERE type = ? 
              AND category_id = ? 
              AND status = 'open' 
              AND user_id != ?
        ");
        $stmtMatch->execute([$oppositeType, $category_id, $user_id]);
        
        $matches = $stmtMatch->fetchAll(PDO::FETCH_ASSOC);

        // 4. Jika ada kecocokan (num_rows > 0), insert ke tabel notifications
        if (count($matches) > 0) {
            $stmtNotif = $pdo->prepare("
                INSERT INTO notifications (user_id, message, is_read) 
                VALUES (?, ?, FALSE)
            ");

            foreach ($matches as $match) {
                // Tentukan isi pesan notifikasi
                if ($type === 'found') {
                    $message = "Kabar Baik! Seseorang mungkin menemukan barang yang Anda cari. Laporan Anda: '{$match['title']}', cocok dengan penemuan baru: '{$title}'.";
                } else {
                    $message = "Info: Seseorang melaporkan kehilangan barang ('{$title}') yang mungkin sama dengan barang yang Anda temukan ('{$match['title']}').";
                }

                // Kirim notifikasi ke pembuat laporan yang sudah ada di database
                $stmtNotif->execute([$match['user_id'], $message]);
            }
        }

        // === COMMIT TRANSACTION (Simpan permanen semua perubahan) ===
        $pdo->commit();

        // Selesai, arahkan kembali ke daftar laporan
        header("Location: index.php?status=success");
        exit;

    } catch (PDOException $e) {
        // === ROLLBACK TRANSACTION jika terjadi error ===
        // Mencegah data korup (misal insert laporan berhasil tapi insert notifikasi gagal)
        $pdo->rollBack();
        die("Terjadi kesalahan sistem: " . $e->getMessage());
    }
} else {
    // Jika diakses tidak melalui POST
    die("Akses ditolak.");
}
?>
