<?php
require_once 'auth.php';
require_once 'config.php';
require_once 'header.php';

// Query PDO untuk mengambil data laporan dengan username asli
try {
    $stmt = $pdo->query("SELECT items_reports.*, users.username, users.avatar, users.role, (SELECT COUNT(*) FROM comments WHERE comments.report_id = items_reports.id) AS comment_count FROM items_reports JOIN users ON items_reports.user_id = users.id WHERE items_reports.status = 'resolved' ORDER BY items_reports.created_at DESC");
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
    $reports = [];
}

// Fungsi bantu
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array('y' => 'thn','m' => 'bln','w' => 'mgg','d' => 'hari','h' => 'jam','i' => 'mnt','s' => 'dtk');
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v;
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru saja';
}

function getSenderName($username, $role = 'user') {
    $name = htmlspecialchars($username);
    if ($role === 'admin') {
        return $name . ' <span class="admin-badge-wrapper" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle(\'expanded\')" title="Developer"><span class="admin-badge-icon text-[12px] text-yellow-400 drop-shadow-md"><i class="fas fa-crown"></i></span><span class="admin-badge-text">Admin</span><div class="admin-badge-liquid"></div></span>';
    }
    return $name;
}
?>

<!-- Title & Sort View -->
<div class="flex flex-col md:flex-row md:justify-between md:items-end mb-6 gap-4 border-b border-slate-800 pb-4">
    <div>
        <h1 class="text-2xl md:text-3xl font-bold text-white">Kasus Selesai</h1>
        <p class="text-sm text-slate-400 mt-1">Daftar laporan yang telah terselesaikan</p>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-500/10 text-red-400 p-4 rounded-lg mb-6 text-sm border border-red-500/20">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- List Data (Grid pada Desktop, Stack pada Mobile) -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 md:gap-6">
    <?php if (count($reports) > 0): ?>
        <?php foreach ($reports as $report): ?>
            <a href="detail.php?id=<?php echo $report['id']; ?>" class="flex flex-col bg-bgCard rounded-2xl p-5 hover:bg-gray-800 transition-colors border border-slate-800 hover:border-accent/50 shadow-sm group">
                
                <!-- Card Header (Username & Time) -->
                <div class="flex items-center gap-2 mb-3 text-xs">
                    <div class="w-5 h-5 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-[10px] overflow-hidden uppercase shadow-sm">
                        <?php if($report['avatar']): ?>
                            <img src="uploads/avatars/<?php echo htmlspecialchars($report['avatar']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo substr(htmlspecialchars($report['username']), 0, 1); ?>
                        <?php endif; ?>
                    </div>
                        <span class="font-bold text-white"><?php echo getSenderName($report['username'], $report['role']); ?></span>
                    </span>
                    <span class="text-gray-500">
                        &bull; <?php echo time_elapsed_string($report['created_at']); ?>
                    </span>
                </div>
                
                <!-- Card Body (Title & Description) -->
                <h2 class="text-lg font-bold text-white mb-2 leading-tight transition-colors">
                    <?php if($report['type'] === 'lost'): ?>
                        <span class="text-red-400 mr-1 text-sm"><i class="fas fa-search text-xs"></i> [HILANG]</span>
                    <?php else: ?>
                        <span class="text-emerald-400 mr-1 text-sm"><i class="fas fa-hand-holding-heart text-xs"></i> [TEMU]</span>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($report['title']); ?>
                </h2>

                <?php if (!empty($report['image'])): ?>
                    <p class="text-gray-400 text-sm line-clamp-2 leading-relaxed mb-4 flex-grow">
                        <?php echo htmlspecialchars($report['description']); ?>
                    </p>
                    <div class="mb-4 h-32 w-full rounded-lg overflow-hidden bg-slate-800">
                        <img src="uploads/reports/<?php echo htmlspecialchars($report['image']); ?>" alt="Foto Barang" class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity">
                    </div>
                <?php else: ?>
                    <div class="mb-4 flex-grow bg-[#2b2d31]/50 border border-[#1e1f22] rounded-xl p-3 shadow-inner">
                        <p class="text-gray-300 text-sm line-clamp-3 leading-relaxed">
                            <?php echo htmlspecialchars($report['description']); ?>
                        </p>
                    </div>
                <?php endif; ?>
                
                <!-- Card Footer (Comments & Status) -->
                <div class="flex justify-between items-center mt-auto pt-3 border-t border-slate-700/50">
                    <div class="flex items-center gap-1.5 text-gray-400 text-[13px] font-bold hover:text-gray-200 transition-colors">
                        <i class="fas fa-comment text-gray-500"></i> <?php echo $report['comment_count']; ?>
                    </div>
                    
                    <div>
                        <?php if($report['status'] === 'open'): ?>
                            <span class="bg-amber-500/10 text-amber-500 flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold">
                                <i class="fas fa-clock"></i> OPEN
                            </span>
                        <?php else: ?>
                            <span class="bg-emerald-500/20 text-emerald-400 flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold">
                                <i class="fas fa-check-square"></i> RESOLVED
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-span-full text-center py-16 bg-slate-800/30 rounded-3xl border border-dashed border-slate-700">
            <div class="w-20 h-20 bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-5 text-slate-500 shadow-inner">
                <i class="fas fa-check-circle text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-white">Belum ada kasus selesai</h3>
            <p class="text-slate-400 mt-2">Daftar riwayat laporan yang sudah ditandai selesai akan muncul di sini.</p>
        </div>
    <?php endif; ?>
</div>



<?php require_once 'footer.php'; ?>
