<?php
$currentUserAvatar = null;
$currentUsername = 'User';
$unreadChatCount = 0;
if (isset($_SESSION['user_id']) && isset($pdo)) {
    $stmtUser = $pdo->prepare("SELECT username, avatar FROM users WHERE id = ?");
    $stmtUser->execute([$_SESSION['user_id']]);
    $u = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if ($u) {
        $currentUsername = $u['username'];
        $currentUserAvatar = $u['avatar'];
    }

    try {
        $stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM private_messages WHERE receiver_id = ? AND is_read = FALSE");
        $stmtUnread->execute([$_SESSION['user_id']]);
        $unreadChatCount = $stmtUnread->fetchColumn();
    } catch (PDOException $e) {
        $unreadChatCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found App</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#10B981', // Emerald 500
                        secondary: '#3B82F6', // Blue 500
                        bgMain: '#0f172a', // Slate 900
                        bgCard: '#1e293b', // Slate 800
                        accent: '#6366f1',
                    }
                }
            }
        }
    </script>
    <style>
        /* Admin Badge CSS */
        @keyframes liquidBlob {
            0%, 100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%; }
        }
        @keyframes liquidRotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .admin-badge-wrapper {
            display: inline-flex;
            align-items: center;
            position: relative;
            margin-left: 0.25rem;
            vertical-align: middle;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        .admin-badge-icon {
            position: relative;
            z-index: 10;
            transition: transform 0.2s;
        }
        .admin-badge-wrapper:hover .admin-badge-icon {
            transform: scale(1.1) rotate(-10deg);
        }
        .admin-badge-text {
            display: none;
            margin-left: 0.35rem;
            font-size: 0.65rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #e879f9; /* neon fuchsia */
            text-shadow: 0 0 5px #c084fc, 0 0 10px #a855f7, 0 0 20px #9333ea;
            position: relative;
            z-index: 10;
        }
        .admin-badge-liquid {
            display: none;
            position: absolute;
            inset: -4px -8px -4px -4px;
            background: linear-gradient(45deg, #a855f7, #3b82f6, #9333ea, #ec4899);
            background-size: 200% 200%;
            opacity: 0.5;
            mix-blend-mode: screen;
            filter: blur(4px);
            animation: liquidBlob 3s ease-in-out infinite, liquidRotate 6s linear infinite;
            z-index: 0;
            pointer-events: none;
        }
        .admin-badge-wrapper.expanded .admin-badge-text {
            display: inline-block;
            animation: fadeInAdmin 0.3s ease forwards;
        }
        .admin-badge-wrapper.expanded .admin-badge-liquid {
            display: block;
        }
        @keyframes fadeInAdmin {
            from { opacity: 0; transform: translateX(-5px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-slate-900 text-gray-200 font-sans antialiased flex flex-col md:flex-row min-h-screen">

    <!-- Mobile Navigation (Top Bar) -->
    <header class="md:hidden bg-slate-800 shadow-sm border-b border-slate-700 w-full z-50 p-3 flex justify-between items-center sticky top-0 relative">
        <a href="profile.php" class="flex items-center gap-2 z-10 hover:opacity-80 transition-opacity">
            <?php if ($currentUserAvatar): ?>
                <img src="uploads/avatars/<?php echo htmlspecialchars($currentUserAvatar); ?>" class="w-8 h-8 rounded-full object-cover border border-slate-600 shadow-sm">
            <?php else: ?>
                <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold text-white shadow-sm border border-slate-600">
                    <?php echo substr($currentUsername, 0, 1); ?>
                </div>
            <?php endif; ?>
        </a>
        <div class="text-lg font-bold text-blue-400 flex items-center gap-2 absolute left-1/2 -translate-x-1/2 z-0 cursor-default select-none">
            <div class="bg-primary/20 p-1 rounded-lg">
                <img src="uploads/app_logo.png" alt="Logo" class="h-6 w-auto">
            </div>
            Bantuin Aja
        </div>
        <div class="w-8 z-10"></div> <!-- Spacer -->
    </header>

    <?php 
    $currentPage = basename($_SERVER['PHP_SELF']);
    $currentType = $_GET['type'] ?? '';

    $isBeranda = ($currentPage === 'index.php');
    $isLaporan = ($currentPage === 'reports.php' && $currentType === '');
    $isHilang = (($currentPage === 'create.php' || $currentPage === 'reports.php') && $currentType === 'lost');
    $isTemu = (($currentPage === 'create.php' || $currentPage === 'reports.php') && $currentType === 'found');
    $isSelesai = ($currentPage === 'resolved.php');

    $navBeranda = $isBeranda ? 'text-blue-400' : 'text-slate-500';
    $navLaporan = $isLaporan ? 'text-blue-400' : 'text-slate-500';
    $navHilang = $isHilang ? 'text-red-400' : 'text-slate-500';
    $navTemu = $isTemu ? 'text-emerald-400' : 'text-slate-500';
    $navSelesai = $isSelesai ? 'text-amber-400' : 'text-slate-500';
    
    if (!isset($hideMobileNav) || !$hideMobileNav): 
    ?>
    <!-- Mobile Bottom Navigation -->
    <nav class="md:hidden fixed bottom-0 left-0 w-full bg-slate-800/95 backdrop-blur-md border-t border-slate-700 z-[60] pb-safe">
        <div class="flex justify-around items-center h-16">
            <a href="index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $navBeranda; ?> hover:text-blue-400 transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Beranda</span>
            </a>
            <a href="reports.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $navLaporan; ?> hover:text-blue-400 transition-colors">
                <i class="fas fa-list text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Laporan</span>
            </a>
            <a href="create.php?type=lost" class="flex flex-col items-center justify-center w-full h-full <?php echo $navHilang; ?> hover:text-red-400 transition-colors relative">
                <i class="fas fa-search text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Hilang</span>
            </a>
            <a href="create.php?type=found" class="flex flex-col items-center justify-center w-full h-full <?php echo $navTemu; ?> hover:text-emerald-400 transition-colors relative">
                <i class="fas fa-hand-holding-heart text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Temu</span>
            </a>
            <a href="resolved.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $navSelesai; ?> hover:text-amber-400 transition-colors relative">
                <i class="fas fa-check-circle text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Selesai</span>
            </a>
            <a href="inbox.php" class="flex flex-col items-center justify-center w-full h-full <?php echo ($currentPage === 'inbox.php') ? 'text-indigo-400' : 'text-slate-500'; ?> hover:text-indigo-400 transition-colors relative">
                <i class="fas fa-comments text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Pesan</span>
                <?php if ($unreadChatCount > 0): ?>
                    <span class="absolute top-1 right-2 bg-red-500 text-white text-[8px] font-bold px-1.5 py-0.5 rounded-full border border-slate-800 shadow-sm"><?php echo $unreadChatCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="flex flex-col items-center justify-center w-full h-full text-red-500 hover:text-red-400 transition-colors">
                <i class="fas fa-sign-out-alt text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Keluar</span>
            </a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Desktop Navigation (Sidebar) -->
    <aside class="hidden md:flex md:w-64 md:flex-col bg-slate-800 shadow-xl h-screen sticky top-0 z-10 border-r border-slate-700">
        <div class="p-6 border-b border-slate-700">
            <div class="text-2xl font-bold text-blue-400 flex items-center gap-3 cursor-default select-none">
                <div class="bg-primary/20 p-1.5 rounded-xl flex items-center justify-center">
                    <img src="uploads/app_logo.png" alt="Logo" class="h-8 w-auto">
                </div>
                <span>Bantuin Aja</span>
            </div>
        </div>
        <nav class="flex-1 p-4 flex flex-col gap-2 overflow-y-auto">
            <?php
            $sideBeranda = $isBeranda ? 'text-blue-400 bg-blue-500/10 border-blue-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-blue-400 border-transparent';
            $sideLaporan = $isLaporan ? 'text-blue-400 bg-blue-500/10 border-blue-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-blue-400 border-transparent';
            $sideHilang = $isHilang ? 'text-red-400 bg-red-500/10 border-red-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-red-400 border-transparent';
            $sideTemu = $isTemu ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-emerald-400 border-transparent';
            $sideSelesai = $isSelesai ? 'text-amber-400 bg-amber-500/10 border-amber-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-amber-400 border-transparent';
            ?>
            <a href="index.php" class="py-3 px-4 flex items-center gap-3 <?php echo $sideBeranda; ?> rounded-xl transition-all duration-200 font-medium group">
                <i class="fas fa-home text-lg group-hover:scale-110 transition-transform"></i> Dashboard
            </a>
            <a href="reports.php" class="py-3 px-4 flex items-center gap-3 <?php echo $sideLaporan; ?> rounded-xl transition-all duration-200 font-medium group">
                <i class="fas fa-list text-lg group-hover:scale-110 transition-transform"></i> Semua Laporan
            </a>
            <a href="resolved.php" class="py-3 px-4 flex items-center gap-3 <?php echo $sideSelesai; ?> border hover:shadow-lg rounded-xl transition-all duration-200 font-medium group mt-2">
                <i class="fas fa-check-circle text-lg group-hover:scale-110 transition-transform"></i> Kasus Selesai
            </a>
            <a href="create.php?type=lost" class="py-3 px-4 flex items-center gap-3 <?php echo $sideHilang; ?> border hover:shadow-lg rounded-xl transition-all duration-200 font-medium group mt-2">
                <i class="fas fa-search text-lg group-hover:scale-110 transition-transform"></i> Lapor Kehilangan
            </a>
            <a href="create.php?type=found" class="py-3 px-4 flex items-center gap-3 <?php echo $sideTemu; ?> border hover:shadow-lg rounded-xl transition-all duration-200 font-medium group mt-2">
                <i class="fas fa-hand-holding-heart text-lg group-hover:scale-110 transition-transform"></i> Lapor Penemuan
            </a>
            <a href="inbox.php" class="py-3 px-4 flex items-center justify-between <?php echo ($currentPage === 'inbox.php') ? 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20 shadow-md' : 'text-slate-400 hover:bg-primary/10 hover:text-indigo-400 border-transparent'; ?> border hover:shadow-lg rounded-xl transition-all duration-200 font-medium group mt-2">
                <div class="flex items-center gap-3">
                    <i class="fas fa-comments text-lg group-hover:scale-110 transition-transform"></i> Pesan Pribadi
                </div>
                <?php if ($unreadChatCount > 0): ?>
                    <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow-sm"><?php echo $unreadChatCount; ?></span>
                <?php endif; ?>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700 bg-slate-900/50 mt-auto">
            <!-- User Profile Block -->
            <a href="profile.php" class="flex items-center gap-3 p-2 hover:bg-slate-800 rounded-xl transition-colors mb-3 group cursor-pointer border border-transparent hover:border-slate-700">
                <?php if ($currentUserAvatar): ?>
                    <img src="uploads/avatars/<?php echo htmlspecialchars($currentUserAvatar); ?>" class="w-10 h-10 rounded-full object-cover shadow-sm group-hover:scale-105 transition-transform">
                <?php else: ?>
                    <div class="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center text-white font-bold text-lg shadow-sm group-hover:scale-105 transition-transform">
                        <?php echo substr($currentUsername, 0, 1); ?>
                    </div>
                <?php endif; ?>
                <div class="overflow-hidden flex-1">
                    <p class="text-sm font-bold text-white truncate"><?php echo htmlspecialchars($currentUsername); ?></p>
                    <p class="text-[10px] text-slate-400">Pengguna</p>
                </div>
                <i class="fas fa-cog text-slate-500 group-hover:text-white transition-colors"></i>
            </a>

            <!-- Logout Button -->
            <a href="logout.php" class="py-3 px-4 flex items-center justify-center gap-2 text-red-500 bg-red-500/10 hover:bg-red-500 hover:text-white rounded-xl transition-all font-bold text-sm">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 w-full bg-slate-900 min-h-screen <?php echo (isset($hideMobileNav) && $hideMobileNav) ? '' : 'pb-24 md:pb-10'; ?>">
        <div class="p-4 md:p-8 w-full max-w-6xl mx-auto">
