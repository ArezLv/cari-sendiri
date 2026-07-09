<?php
require_once 'auth.php';
require_once 'config.php';
require_once 'header.php';

// Ambil statistik sederhana dari database
try {
    // Total Kehilangan (Aktif)
    $stmtLost = $pdo->query("SELECT COUNT(*) FROM items_reports WHERE type = 'lost' AND status != 'resolved'");
    $totalLost = $stmtLost->fetchColumn();

    // Total Penemuan (Aktif)
    $stmtFound = $pdo->query("SELECT COUNT(*) FROM items_reports WHERE type = 'found' AND status != 'resolved'");
    $totalFound = $stmtFound->fetchColumn();

    // Total Resolved
    $stmtResolved = $pdo->query("SELECT COUNT(*) FROM items_reports WHERE status = 'resolved'");
    $totalResolved = $stmtResolved->fetchColumn();

    // Total Semua Laporan
    $totalAll = $totalLost + $totalFound;
} catch (PDOException $e) {
    $totalLost = $totalFound = $totalResolved = $totalAll = 0;
}
?>

<!-- Bagian Header Dashboard -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-white flex items-center gap-3">
        <i class="fas fa-chart-pie text-accent"></i> Dashboard Utama
    </h1>
</div>

<!-- Kartu Statistik Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-10">
    
    <!-- Total Semua -->
    <div class="relative">
        <button id="btnTotalSemua" class="w-full text-left bg-bgCard rounded-2xl p-6 border border-slate-800 shadow-sm flex flex-col justify-center relative overflow-hidden group hover:border-blue-500/50 transition-colors focus:outline-none">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-blue-500/5 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
            <div class="flex justify-between items-center mb-4 relative z-10">
                <div class="w-12 h-12 rounded-full bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl">
                    <i class="fas fa-list"></i>
                </div>
                <i class="fas fa-chevron-down text-slate-600 text-sm group-hover:text-blue-500 transition-colors"></i>
            </div>
            <h3 class="text-3xl font-black text-white relative z-10"><?php echo $totalAll; ?></h3>
            <p class="text-sm text-slate-400 font-medium mt-1 relative z-10">Total Semua Laporan</p>
        </button>
        
        <!-- Dropdown Options -->
        <div id="dropdownTotalSemua" class="hidden absolute top-full left-0 w-full mt-2 bg-slate-800 border border-slate-700 rounded-xl shadow-xl z-20 overflow-hidden transform origin-top transition-all">
            <a href="reports.php" class="px-4 py-3 text-sm text-blue-400 font-bold border-b border-slate-700 hover:bg-slate-700 transition-colors flex items-center gap-3">
                <i class="fas fa-folder-open"></i> Semua Laporan Aktif
            </a>
            <a href="resolved.php" class="px-4 py-3 text-sm text-amber-400 font-bold hover:bg-slate-700 transition-colors flex items-center gap-3">
                <i class="fas fa-check-circle"></i> Riwayat Kasus Selesai
            </a>
        </div>
    </div>

    <!-- Barang Hilang -->
    <a href="reports.php?type=lost" class="block bg-bgCard rounded-2xl p-6 border border-slate-800 shadow-sm flex flex-col justify-center relative overflow-hidden group hover:border-red-500/50 transition-colors">
        <div class="absolute -right-6 -top-6 w-24 h-24 bg-red-500/5 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
        <div class="flex justify-between items-center mb-4 relative z-10">
            <div class="w-12 h-12 rounded-full bg-red-500/10 text-red-500 flex items-center justify-center text-xl">
                <i class="fas fa-search"></i>
            </div>
            <i class="fas fa-arrow-right text-slate-600 text-sm group-hover:text-red-500 transition-colors opacity-0 group-hover:opacity-100 transform translate-x-2 group-hover:translate-x-0"></i>
        </div>
        <h3 class="text-3xl font-black text-white relative z-10"><?php echo $totalLost; ?></h3>
        <p class="text-sm text-slate-400 font-medium mt-1 relative z-10">Total Kehilangan</p>
    </a>

    <!-- Barang Ditemukan -->
    <a href="reports.php?type=found" class="block bg-bgCard rounded-2xl p-6 border border-slate-800 shadow-sm flex flex-col justify-center relative overflow-hidden group hover:border-emerald-500/50 transition-colors">
        <div class="absolute -right-6 -top-6 w-24 h-24 bg-emerald-500/5 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
        <div class="flex justify-between items-center mb-4 relative z-10">
            <div class="w-12 h-12 rounded-full bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl">
                <i class="fas fa-hand-holding-heart"></i>
            </div>
            <i class="fas fa-arrow-right text-slate-600 text-sm group-hover:text-emerald-500 transition-colors opacity-0 group-hover:opacity-100 transform translate-x-2 group-hover:translate-x-0"></i>
        </div>
        <h3 class="text-3xl font-black text-white relative z-10"><?php echo $totalFound; ?></h3>
        <p class="text-sm text-slate-400 font-medium mt-1 relative z-10">Total Penemuan</p>
    </a>

    <!-- Terselesaikan -->
    <a href="resolved.php" class="block bg-bgCard rounded-2xl p-6 border border-slate-800 shadow-sm flex flex-col justify-center relative overflow-hidden group hover:border-amber-500/50 transition-colors">
        <div class="absolute -right-6 -top-6 w-24 h-24 bg-amber-500/5 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
        <div class="flex justify-between items-center mb-4 relative z-10">
            <div class="w-12 h-12 rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl">
                <i class="fas fa-check-circle"></i>
            </div>
            <i class="fas fa-arrow-right text-slate-600 text-sm group-hover:text-amber-500 transition-colors opacity-0 group-hover:opacity-100 transform translate-x-2 group-hover:translate-x-0"></i>
        </div>
        <h3 class="text-3xl font-black text-white relative z-10"><?php echo $totalResolved; ?></h3>
        <p class="text-sm text-slate-400 font-medium mt-1 relative z-10">Kasus Selesai (Resolved)</p>
    </a>

</div>

<!-- Akses Cepat (Quick Actions) -->
<div class="bg-bgCard rounded-3xl p-6 md:p-8 border border-slate-800 shadow-sm relative overflow-hidden">
    <div class="absolute top-0 right-0 w-64 h-64 bg-accent/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/4 pointer-events-none"></div>
    
    <h2 class="text-xl font-bold text-white mb-6 relative z-10">Akses Cepat</h2>
    
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 relative z-10">
        <a href="reports.php" class="flex items-center gap-4 bg-bgMain p-4 rounded-xl border border-gray-800 hover:border-blue-500/50 hover:bg-blue-500/10 transition-all duration-300 group">
            <div class="w-12 h-12 rounded-full bg-blue-500/10 text-blue-500 flex items-center justify-center group-hover:scale-110 transition-transform shadow-inner">
                <i class="fas fa-folder-open text-lg"></i>
            </div>
            <div>
                <h4 class="font-bold text-gray-200 group-hover:text-blue-400 transition-colors">Semua Laporan</h4>
                <p class="text-xs text-gray-500 mt-0.5">Lihat seluruh data laporan</p>
            </div>
        </a>

        <a href="create.php?type=lost" class="flex items-center gap-4 bg-bgMain p-4 rounded-xl border border-gray-800 hover:border-red-500/50 hover:bg-red-500/10 transition-all duration-300 group">
            <div class="w-12 h-12 rounded-full bg-red-500/10 text-red-500 flex items-center justify-center group-hover:scale-110 transition-transform shadow-inner">
                <i class="fas fa-plus text-lg"></i>
            </div>
            <div>
                <h4 class="font-bold text-gray-200 group-hover:text-red-400 transition-colors">Lapor Kehilangan</h4>
                <p class="text-xs text-gray-500 mt-0.5">Buat form barang hilang</p>
            </div>
        </a>

        <a href="create.php?type=found" class="flex items-center gap-4 bg-bgMain p-4 rounded-xl border border-gray-800 hover:border-emerald-500/50 hover:bg-emerald-500/10 transition-all duration-300 group">
            <div class="w-12 h-12 rounded-full bg-emerald-500/10 text-emerald-500 flex items-center justify-center group-hover:scale-110 transition-transform shadow-inner">
                <i class="fas fa-plus text-lg"></i>
            </div>
            <div>
                <h4 class="font-bold text-gray-200 group-hover:text-emerald-400 transition-colors">Lapor Penemuan</h4>
                <p class="text-xs text-gray-500 mt-0.5">Buat form barang ditemukan</p>
            </div>
        </a>
    </div>
</div>

<!-- Script to handle dropdown toggle -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btnTotalSemua = document.getElementById('btnTotalSemua');
        const dropdownTotalSemua = document.getElementById('dropdownTotalSemua');

        if (btnTotalSemua && dropdownTotalSemua) {
            btnTotalSemua.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdownTotalSemua.classList.toggle('hidden');
            });

            // Close when clicking outside
            document.addEventListener('click', (e) => {
                if (!btnTotalSemua.contains(e.target) && !dropdownTotalSemua.contains(e.target)) {
                    dropdownTotalSemua.classList.add('hidden');
                }
            });
        }
    });
</script>

<?php require_once 'footer.php'; ?>
