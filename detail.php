<?php
require_once 'auth.php';
require_once 'config.php';

// Validasi ID Laporan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<div style='padding: 20px; color:#fff;'>ID tidak ditemukan. <a href='reports.php' style='color:#6366f1;'>Kembali</a></div>");
}

$id = $_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT items_reports.*, users.username, users.avatar, users.role FROM items_reports JOIN users ON items_reports.user_id = users.id WHERE items_reports.id = ?");
    $stmt->execute([$id]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) {
        die("<div style='padding: 20px; color:#fff;'>Laporan tidak ditemukan. <a href='reports.php' style='color:#6366f1;'>Kembali</a></div>");
    }

    // Ambil semua komentar beserta username, avatar, dan data reply
    $stmtComments = $pdo->prepare("
        SELECT c.*, u.username, u.avatar, u.role, 
               r.comment_text AS reply_text, ru.username AS reply_username, ru.avatar AS reply_avatar
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        LEFT JOIN comments r ON c.reply_to_id = r.id
        LEFT JOIN users ru ON r.user_id = ru.id
        WHERE c.report_id = ? 
        ORDER BY c.created_at ASC
    ");
    $stmtComments->execute([$id]);
    $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

function getSenderName($username, $role = 'user') {
    $name = htmlspecialchars($username);
    if ($role === 'admin') {
        return $name . ' <span class="admin-badge-wrapper" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle(\'expanded\')" title="Developer"><span class="admin-badge-icon text-[12px] text-yellow-400 drop-shadow-md"><i class="fas fa-crown"></i></span><span class="admin-badge-text">Admin</span><div class="admin-badge-liquid"></div></span>';
    }
    return $name;
}

function time_elapsed_string($datetime, $full = false) {
    $time = strtotime($datetime);
    $now = time();
    $today = strtotime('today', $now);
    $yesterday = strtotime('yesterday', $now);
    
    if ($time >= $today) {
        return date('H:i', $time);
    } elseif ($time >= $yesterday && $time < $today) {
        return 'Kemarin ' . date('H:i', $time);
    } else {
        $months = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Ags',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        return date('d', $time) . ' ' . $months[(int)date('n', $time)] . ' ' . date('Y H:i', $time);
    }
}

// Convert date for the divider
$reportDate = date('d F Y', strtotime($report['created_at']));
$reportTime = time_elapsed_string($report['created_at']);

$hideMobileNav = true; // Sembunyikan navigasi bawah di halaman detail
require_once 'header.php';
?>

<!-- Full Page wrapper to mimic the dark forum/discord look -->
<div class="bg-bgMain min-h-screen -mx-4 -mt-4 md:-mx-8 md:-mt-8 p-4 md:p-8 pb-[76px] text-gray-200 rounded-lg flex flex-col">


    <!-- Title: Big Chat Icon & Title -->
    <div class="mb-6 mt-4 max-w-4xl mx-auto w-full px-2">
        <div class="w-16 h-16 rounded-full bg-[#2b2d31] flex items-center justify-center mb-4">
            <i class="fas fa-comment text-white text-3xl"></i>
        </div>
        <h1 class="text-[32px] font-bold text-white leading-tight">
            <?php echo htmlspecialchars($report['title']); ?>
        </h1>
    </div>

    <!-- The Original Post (OP) -->
    <div class="flex gap-4 mb-0 p-2 max-w-4xl mx-auto w-full relative group">
        <!-- Avatar -->
            <div class="user-avatar-trigger w-12 h-12 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-xl shadow-sm uppercase overflow-hidden cursor-pointer hover:opacity-90 transition-opacity z-10 relative" data-userid="<?php echo $report['user_id']; ?>" data-username="<?php echo htmlspecialchars($report['username']); ?>" data-avatar="<?php echo $report['avatar'] ? htmlspecialchars($report['avatar']) : ''; ?>" data-role="<?php echo htmlspecialchars($report['role'] ?? 'user'); ?>">
            <?php if($report['avatar']): ?>
                <img src="uploads/avatars/<?php echo htmlspecialchars($report['avatar']); ?>" class="w-full h-full object-cover">
            <?php else: ?>
                <?php echo substr(htmlspecialchars($report['username']), 0, 1); ?>
            <?php endif; ?>
        </div>
        
        <div class="flex-1 min-w-0">
            <!-- Username & Badges & Time -->
            <div class="flex items-center flex-wrap gap-2 mb-0.5 leading-none">
                <span class="font-bold text-white text-[15px] hover:underline cursor-pointer tracking-wide"><?php echo getSenderName($report['username'], $report['role']); ?></span>
                
                <div class="relative inline-flex items-center justify-center cursor-pointer" onclick="this.querySelector('.op-tooltip').classList.toggle('hidden')">
                    <span class="bg-[#5865F2]/20 text-[#5865F2] text-[10px] font-bold px-1.5 py-0.5 rounded">OP</span>
                    <div class="op-tooltip hidden absolute bottom-full mb-2 w-max bg-[#111214] text-gray-200 text-xs font-bold py-1.5 px-3 rounded shadow-lg z-50">
                        Original Poster
                        <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-[#111214]"></div>
                    </div>
                </div>
                
                <span class="text-gray-400 text-[13px] font-medium ml-1">&bull; <?php echo $reportTime; ?></span>
            </div>
            
            <!-- Description Content -->
            <div class="text-gray-300 text-[15px] leading-relaxed whitespace-pre-wrap mb-2 mt-1"><?php echo htmlspecialchars($report['description']); ?></div>
            
            <?php if (!empty($report['location'])): ?>
            <div class="flex items-center gap-2 text-[14px] text-gray-300 mb-3 bg-[#2b2d31]/50 px-3 py-1.5 rounded-lg w-max border border-[#1e1f22]">
                <i class="fas fa-map-marker-alt text-red-500"></i>
                <span class="font-medium"><?php echo htmlspecialchars($report['location']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($report['image'])): ?>
                <div class="mb-3 rounded-lg overflow-hidden max-w-sm md:max-w-md">
                    <img src="uploads/reports/<?php echo htmlspecialchars($report['image']); ?>" alt="Foto Barang" class="w-auto max-h-80 object-cover hover:opacity-90 transition-opacity duration-300 cursor-pointer previewable-img rounded-lg">
                </div>
            <?php endif; ?>
        </div>

        <?php if ($report['user_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'admin'): ?>
            <!-- OP Menu (Moved up inside OP post) -->
            <div class="absolute right-4 top-2 opacity-0 group-hover:opacity-100 transition-opacity z-20" id="opMenuWrapper">
                <button type="button" id="opMenuBtn" class="bg-[#2b2d31] hover:bg-[#383a40] text-gray-300 p-1.5 rounded border border-[#1e1f22] shadow-sm transition-colors">
                    <i class="fas fa-ellipsis-h px-1"></i>
                </button>
                <div id="opDropdown" class="hidden absolute right-0 mt-2 w-64 bg-slate-800 border border-slate-600 rounded-xl shadow-xl z-50 overflow-hidden">
                    <form action="process_delete.php" method="POST" class="w-full m-0">
                        <input type="hidden" name="report_id" value="<?php echo $id; ?>">
                        <?php if ($report['status'] !== 'resolved'): ?>
                        <button type="submit" name="action" value="resolve" class="w-full text-left px-4 py-3 text-sm text-emerald-400 hover:bg-slate-700 transition-colors flex items-center gap-2 border-b border-slate-700 font-bold" onclick="return confirm('Tandai masalah ini sebagai selesai? Laporan akan dipindah ke Kasus Selesai.');">
                            <i class="fas fa-check-circle text-lg"></i> Kasus Selesai
                        </button>
                        <?php elseif ($_SESSION['role'] === 'admin'): ?>
                        <button type="submit" name="action" value="reopen" class="w-full text-left px-4 py-3 text-sm text-blue-400 hover:bg-slate-700 transition-colors flex items-center gap-2 border-b border-slate-700 font-bold" onclick="return confirm('Yakin ingin membuka kembali (Post Ulang) kasus ini? Laporan akan dipindah kembali ke menu utama.');">
                            <i class="fas fa-redo text-lg"></i> Post Ulang
                        </button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="delete" class="w-full text-left px-4 py-3 text-sm text-red-500 hover:bg-slate-700 transition-colors flex items-center gap-2 font-bold" onclick="return confirm('Yakin ingin menghapus PERMANEN postingan ini?');">
                            <i class="fas fa-trash-alt text-lg"></i> Hapus Postingan
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Divider for everyone -->
    <div class="border-b border-slate-600/50 my-4 -mx-4 md:-mx-8 px-4 md:px-8 shadow-sm"></div>
    
    <?php if ($report['user_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'admin'): ?>
        <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const opMenuBtn = document.getElementById('opMenuBtn');
                    const opDropdown = document.getElementById('opDropdown');
                    const opMenuWrapper = document.getElementById('opMenuWrapper');

                    if (opMenuBtn) {
                        opMenuBtn.addEventListener('click', function(e) {
                            e.stopPropagation();
                            opDropdown.classList.toggle('hidden');
                        });
                    }

                    document.addEventListener('click', function(e) {
                        if (opMenuWrapper && !opMenuWrapper.contains(e.target) && opDropdown) {
                            opDropdown.classList.add('hidden');
                        }
                    });
                });
            </script>
        <?php endif; ?>

    <!-- Comments List -->
    <div id="comments-container" class="max-w-4xl mx-auto w-full">
        <?php 
        $lastUserId = null;
        $lastTimestamp = null;
        foreach($comments as $c): 
            $cTime = time_elapsed_string($c['created_at']); 
            $isOP = ($c['user_id'] === $report['user_id']);
            
            $currentTimestamp = strtotime($c['created_at']);
            $timeDiff = $lastTimestamp ? ($currentTimestamp - $lastTimestamp) : 9999;
            
            $isGrouped = ($lastUserId === $c['user_id'] && empty($c['reply_username']) && $timeDiff < 300);
            
            $lastUserId = $c['user_id'];
            $lastTimestamp = $currentTimestamp;
        ?>
        <div class="flex flex-col relative hover:bg-slate-800/30 rounded-lg px-2 py-0.5 transition-colors comment-item group <?php echo $isGrouped ? 'mt-0' : 'mt-4 pt-1'; ?>" id="comment-<?php echo $c['id']; ?>" data-id="<?php echo $c['id']; ?>" data-user="<?php echo htmlspecialchars($c['username']); ?>" data-text="<?php echo htmlspecialchars($c['comment_text']); ?>">
            
            <?php if (!empty($c['reply_username'])): ?>
                <div class="flex items-center gap-1.5 mb-1 ml-[56px] relative">
                    <div class="absolute right-full mr-1.5 top-1/2 w-[32px] h-[16px] border-l-2 border-t-2 border-[#4e5058] rounded-tl-[6px] -mt-px"></div>
                    <img src="<?php echo !empty($c['reply_avatar']) ? 'uploads/avatars/'.htmlspecialchars($c['reply_avatar']) : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZmlsbD0iI2NmZDJkNiIgZD0iTTEyIDJjNS41MjMgMCAxMCA0LjQ3NyAxMCAxMHMtNC40NzcgMTAtMTAgMTBTMiAxNy41MjMgMiAxMiA2LjQ3NyAyIDEyIDJ6bTAgM2MtMi4yMDYgMC00IDEuNzk0LTQgNHMwIDEuNzk0IDQgNCA0LTEuNzk0IDQtNC0xLjc5NC00LTQtNHptMCA5Yy0zLjMwNSAwLTggMS42Ny04IDV2MWMwIC41NTIuNDQ4IDEgMSAxbDE0LS4wMDJWMjBjMC0zLjMzLTRuNjk1LTUtOC01eiIvPjwvc3ZnPg=='; ?>" class="w-4 h-4 rounded-full opacity-70 object-cover">
                    <span class="text-[13px] font-bold text-[#b5bac1] hover:text-gray-300 cursor-pointer hover:underline">@<?php echo htmlspecialchars($c['reply_username']); ?></span>
                    <span class="text-[13px] text-[#b5bac1] truncate max-w-[200px] md:max-w-md cursor-pointer hover:text-white"><?php echo htmlspecialchars(substr($c['reply_text'] ?? '', 0, 50)); ?></span>
                </div>
            <?php endif; ?>

            <div class="flex gap-4 w-full relative">
                <?php if (!$isGrouped): ?>
                <div class="user-avatar-trigger w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-lg flex-shrink-0 shadow-sm uppercase overflow-hidden cursor-pointer hover:opacity-90 transition-opacity z-10 relative" data-userid="<?php echo $c['user_id']; ?>" data-username="<?php echo htmlspecialchars($c['username']); ?>" data-avatar="<?php echo $c['avatar'] ? htmlspecialchars($c['avatar']) : ''; ?>" data-role="<?php echo htmlspecialchars($c['role'] ?? 'user'); ?>">
                    <?php if($c['avatar']): ?>
                        <img src="uploads/avatars/<?php echo htmlspecialchars($c['avatar']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <?php echo substr(htmlspecialchars($c['username']), 0, 1); ?>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="w-10 flex-shrink-0 flex items-start pt-1 justify-center opacity-0 group-hover:opacity-100 transition-opacity text-[#b5bac1] text-[10px] select-none font-medium cursor-default">
                    <?php echo date('H:i', strtotime($c['created_at'])); ?>
                </div>
                <?php endif; ?>
                
                <div class="flex-1 min-w-0">
                    <?php if (!$isGrouped): ?>
                    <div class="flex items-center flex-wrap gap-2 mb-0.5 leading-none">
                        <span class="font-bold text-white text-[15px] hover:underline cursor-pointer tracking-wide"><?php echo getSenderName($c['username'], $c['role']); ?></span>
                        <?php if($isOP): ?>
                            <div class="relative inline-flex items-center justify-center cursor-pointer" onclick="this.querySelector('.op-tooltip').classList.toggle('hidden')">
                                <span class="bg-[#5865F2]/20 text-[#5865F2] text-[10px] font-bold px-1.5 py-0.5 rounded">OP</span>
                                <div class="op-tooltip hidden absolute bottom-full mb-2 w-max bg-[#111214] text-gray-200 text-xs font-bold py-1.5 px-3 rounded shadow-lg z-50">
                                    Original Poster
                                    <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-[#111214]"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <span class="text-gray-400 text-[13px] font-medium ml-1">&bull; <?php echo $cTime; ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="text-gray-300 text-[15px] leading-relaxed whitespace-pre-wrap comment-body <?php echo $isGrouped ? '' : 'mt-1'; ?>"><?php echo htmlspecialchars($c['comment_text']); ?></div>
                    <?php if(!empty($c['image'])): ?>
                        <?php
                            $ext = strtolower(pathinfo($c['image'], PATHINFO_EXTENSION));
                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);
                        ?>
                        <?php if($isImg): ?>
                            <div class="mt-2 rounded-lg overflow-hidden max-w-sm md:max-w-md">
                                <img src="uploads/comments/<?php echo htmlspecialchars($c['image']); ?>" class="w-auto max-h-80 object-cover hover:opacity-90 transition-opacity duration-300 cursor-pointer previewable-img rounded-lg">
                            </div>
                        <?php else: ?>
                            <a href="uploads/comments/<?php echo htmlspecialchars($c['image']); ?>" target="_blank" class="mt-2 inline-flex items-center gap-3 bg-slate-800 p-3 rounded-lg border border-slate-700 hover:bg-slate-700 transition-colors max-w-full overflow-hidden">
                                <i class="fas fa-file-alt text-2xl text-blue-400 flex-shrink-0"></i>
                                <span class="text-sm text-gray-200 truncate font-medium"><?php echo htmlspecialchars($c['image']); ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Comment Action Menu Container -->
                <div class="absolute right-4 top-2 opacity-0 group-hover:opacity-100 transition-opacity z-20">
                    <div class="relative comment-action-wrapper">
                        <button type="button" class="bg-[#2b2d31] hover:bg-[#383a40] text-gray-300 p-1.5 rounded border border-[#1e1f22] shadow-sm transition-colors comment-action-btn">
                            <i class="fas fa-ellipsis-h px-1"></i>
                        </button>
                        <div class="comment-action-dropdown hidden absolute right-0 bottom-full mb-1 w-48 bg-[#111214] border border-[#1e1f22] rounded shadow-xl py-1 z-50">
                            <?php if ($report['status'] !== 'resolved'): ?>
                                <button type="button" class="action-reply w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                    <i class="fas fa-reply w-4"></i> Reply
                                </button>
                            <?php endif; ?>
                            <button type="button" class="action-copy w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                <i class="far fa-copy w-4"></i> Copy Text
                            </button>
                            <?php if (($c['user_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'admin') && $report['status'] !== 'resolved'): ?>
                                <?php if ($c['user_id'] == $_SESSION['user_id']): ?>
                                    <button type="button" class="action-edit w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                        <i class="fas fa-pencil-alt w-4"></i> Edit Message
                                    </button>
                                <?php endif; ?>
                                <div class="h-px bg-[#1e1f22] my-1"></div>
                                <button type="button" class="action-delete w-full text-left px-3 py-2 text-sm text-red-500 hover:bg-red-500 hover:text-white transition-colors flex items-center gap-2">
                                    <i class="fas fa-trash-alt w-4"></i> Delete Message
                                </button>
                            <?php endif; ?>
                            <?php if ($c['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] === 'admin'): ?>
                                <div class="h-px bg-[#1e1f22] my-1"></div>
                                <button type="button" onclick="blockUser(<?php echo $c['user_id']; ?>)" class="w-full text-left px-3 py-2 text-sm text-red-500 hover:bg-red-500 hover:text-white transition-colors flex items-center gap-2">
                                    <i class="fas fa-ban w-4"></i> Block User
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($report['status'] !== 'resolved' || $_SESSION['role'] === 'admin'): ?>
<!-- Discord-like Sticky Input -->
<div class="fixed bottom-0 left-0 right-0 md:left-64 bg-bgMain p-3 md:p-4 z-40 border-t border-gray-800 pb-safe">
    <div class="max-w-4xl mx-auto">
        <!-- Image/File Preview Area for Comment -->
        <div id="comment_image_preview_container" class="hidden mb-3 relative inline-block">
            <div class="w-24 h-24 rounded-lg overflow-hidden border border-gray-600 relative shadow-md bg-slate-800 flex items-center justify-center">
                <img id="comment_image_preview" src="" class="w-full h-full object-cover hidden">
                <div id="file_preview_icon" class="flex flex-col items-center justify-center w-full h-full text-center hidden text-gray-400 p-1"></div>
                <button type="button" id="remove_comment_image_btn" class="absolute top-1 right-1 w-5 h-5 bg-red-500 text-white rounded-full flex items-center justify-center text-[10px] hover:bg-red-600 transition-colors shadow-sm z-10">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Context Banner (Replying to / Editing) -->
        <div id="comment_context_banner" class="hidden bg-[#2b2d31] border border-gray-700/50 rounded-t-xl px-4 py-2 -mb-2 z-0 relative flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2 text-sm">
                <span id="context_icon" class="text-gray-400"></span>
                <span id="context_text" class="text-gray-300 font-medium"></span>
            </div>
            <button type="button" id="cancel_context_btn" class="text-gray-400 hover:text-white transition-colors">
                <i class="fas fa-times-circle"></i>
            </button>
        </div>

        <form id="comment-form" class="flex items-center gap-3 bg-[#383a40] rounded-xl px-4 py-2.5 focus-within:ring-0 transition-colors relative shadow-sm z-10">
            <input type="hidden" id="report_id" value="<?php echo $id; ?>">
            <input type="hidden" id="reply_to_id" value="">
            <input type="hidden" id="edit_comment_id" value="">
            <input type="file" id="comment_image_input" accept="image/*" class="hidden">
            
            <!-- Plus Button & Dropdown -->
            <div class="relative flex items-center" id="commentUploadWrapper">
                <button type="button" id="commentPlusBtn" class="w-6 h-6 rounded-full bg-[#b5bac1] text-[#383a40] flex items-center justify-center font-bold flex-shrink-0 hover:bg-white transition-colors">
                    <i class="fas fa-plus text-xs"></i>
                </button>
                <div id="commentUploadDropdown" class="hidden absolute bottom-full mb-3 left-0 w-44 bg-slate-800 border border-slate-700 rounded-xl shadow-lg z-50 overflow-hidden">
                    <button type="button" id="commentUploadPhotoOption" class="w-full text-left px-3 py-2.5 text-sm font-bold text-gray-200 hover:text-white hover:bg-slate-700 transition-colors flex items-center gap-2 border-b border-slate-700/50">
                        <i class="fas fa-image text-emerald-400 text-lg"></i> Upload Foto
                    </button>
                    <button type="button" id="commentUploadFileOption" class="w-full text-left px-3 py-2.5 text-sm font-bold text-gray-200 hover:text-white hover:bg-slate-700 transition-colors flex items-center gap-2">
                        <i class="fas fa-file-alt text-blue-400 text-lg"></i> Upload File
                    </button>
                </div>
            </div>
            
            <!-- Input Field -->
            <?php 
                $shortTitle = strlen($report['title']) > 25 ? substr($report['title'], 0, 25) . '...' : $report['title'];
            ?>
            <input type="text" id="comment_input" autocomplete="off" placeholder='Send a message in "<?php echo htmlspecialchars($shortTitle); ?>"' 
                   class="flex-1 bg-transparent border-none focus:outline-none focus:ring-0 text-[#dbdee1] text-[15px] placeholder-[#b5bac1] py-1.5 w-full">
            
            <!-- Right Icons -->
            <div class="flex items-center gap-4 text-[#b5bac1] flex-shrink-0 text-lg relative">
                <button type="button" id="emojiBtn" class="hover:text-white transition-colors relative" title="Pilih Emoji">
                    <i class="far fa-smile"></i>
                </button>
                <div id="emojiPickerContainer" class="hidden absolute bottom-full right-0 mb-4 z-50 shadow-2xl rounded-xl overflow-hidden border border-gray-700 opacity-0 transition-opacity duration-200 bg-[#2b2d31] w-64 p-3">
                    <div class="grid grid-cols-6 gap-2 max-h-48 overflow-y-auto custom-scrollbar">
                        <?php 
                        $emojis = ['😀','😂','🤣','😊','😍','😘','😭','😅','🥺','🙄','🤔','🤐','😴','🤬','🤯','💀','🤡','👻','👽','👾','💖','💔','🔥','🌟','💯','👏','🙏','👍','👎','✌️','🤞','💅','👑','🌈','☀️','🌙','🍔','🍟','🍕','🍺','☕','🚗','✈️','💡','💰','🎁','🎉','🎈'];
                        foreach($emojis as $em) {
                            echo '<button type="button" class="emoji-btn hover:bg-white/10 rounded p-1 text-xl transition-colors">' . $em . '</button>';
                        }
                        ?>
                    </div>
                </div>
                <button type="submit" id="submit_btn" class="hover:text-accent transition-colors"><i class="fas fa-paper-plane"></i></button>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
<!-- Closed Case Notification -->
<div class="fixed bottom-0 left-0 right-0 md:left-64 bg-[#2b2d31] p-4 z-40 border-t border-gray-800 pb-safe text-center flex items-center justify-center shadow-[0_-10px_15px_-3px_rgba(0,0,0,0.1)]">
    <div class="bg-slate-800/80 px-6 py-2 rounded-full border border-slate-700/50">
        <span class="text-gray-400 text-sm font-bold flex items-center gap-2">
            <i class="fas fa-lock text-slate-500"></i> Kasus ini telah ditutup, Anda tidak dapat mengirim pesan lagi.
        </span>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const plusBtn = document.getElementById('commentPlusBtn');
    const uploadPhotoOption = document.getElementById('commentUploadPhotoOption');
    const uploadFileOption = document.getElementById('commentUploadFileOption');
    const dropdown = document.getElementById('commentUploadDropdown');
    const wrapper = document.getElementById('commentUploadWrapper');
    const fileInput = document.getElementById('comment_image_input');
    const previewContainer = document.getElementById('comment_image_preview_container');
    const previewImg = document.getElementById('comment_image_preview');
    const removeBtn = document.getElementById('remove_comment_image_btn');

    if(plusBtn) {
        plusBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('hidden');
        });
    }

    document.addEventListener('click', function(e) {
        if (wrapper && !wrapper.contains(e.target) && dropdown) {
            dropdown.classList.add('hidden');
        }
    });

    if(uploadPhotoOption) {
        uploadPhotoOption.addEventListener('click', function() {
            dropdown.classList.add('hidden');
            fileInput.accept = 'image/*';
            fileInput.click();
        });
    }

    if(uploadFileOption) {
        uploadFileOption.addEventListener('click', function() {
            dropdown.classList.add('hidden');
            fileInput.accept = '.pdf,.doc,.docx,.zip,.rar,.txt';
            fileInput.click();
        });
    }

    if(fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        previewImg.classList.remove('hidden');
                        document.getElementById('file_preview_icon').classList.add('hidden');
                        previewContainer.classList.remove('hidden');
                    }
                    reader.readAsDataURL(file);
                } else {
                    previewImg.classList.add('hidden');
                    const fileIcon = document.getElementById('file_preview_icon');
                    fileIcon.classList.remove('hidden');
                    fileIcon.innerHTML = `<i class="fas fa-file-alt text-3xl mb-1 text-blue-400"></i><span class="text-[9px] leading-tight break-all px-2 text-center w-full max-h-8 overflow-hidden inline-block">${file.name}</span>`;
                    previewContainer.classList.remove('hidden');
                }
            }
        });
    }

    if(removeBtn) {
        removeBtn.addEventListener('click', function() {
            fileInput.value = '';
            previewImg.src = '';
            previewContainer.classList.add('hidden');
        });
    }

    document.getElementById('comment-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('comment_input');
        const reportId = document.getElementById('report_id').value;
        const text = input.value.trim();
        const file = fileInput.files[0];
        
        if(!text && !file) return;
        
        input.disabled = true;
        document.getElementById('submit_btn').disabled = true;

        const formData = new FormData();
        formData.append('report_id', reportId);
        formData.append('comment_text', text);
        if (file) {
            formData.append('comment_image', file);
        }

        const replyToId = document.getElementById('reply_to_id').value;
        if (replyToId) formData.append('reply_to_id', replyToId);
        
        const editCommentId = document.getElementById('edit_comment_id').value;
        if (editCommentId) formData.append('edit_comment_id', editCommentId);

        fetch('api_comment.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            input.disabled = false;
            document.getElementById('submit_btn').disabled = false;
            
            if(data.status === 'success') {
                if (data.action === 'edit') {
                    // Update existing comment
                    const commentEl = document.querySelector(`#comment-${data.data.comment_id} .comment-body`);
                    if (commentEl) commentEl.textContent = data.data.comment_text;
                    const commentDataEl = document.getElementById(`comment-${data.data.comment_id}`);
                    if (commentDataEl) commentDataEl.setAttribute('data-text', data.data.comment_text);
                } else {
                    // Insert new comment
                    const container = document.getElementById('comments-container');
                    const initial = data.data.sender_name.charAt(0);
                    const avatarHtml = data.data.avatar 
                        ? `<img src="uploads/avatars/${data.data.avatar}" class="w-full h-full object-cover">` 
                        : initial;
                    
                    const timeStr = data.data.time_formatted;
                    
                    const isOP = (data.data.user_id == <?php echo $report['user_id']; ?>);
                    const opBadge = isOP ? `
                        <div class="relative inline-flex items-center justify-center cursor-pointer" onclick="this.querySelector('.op-tooltip').classList.toggle('hidden')">
                            <span class="bg-[#5865F2]/20 text-[#5865F2] text-[10px] font-bold px-1.5 py-0.5 rounded">OP</span>
                            <div class="op-tooltip hidden absolute bottom-full mb-2 w-max bg-[#111214] text-gray-200 text-xs font-bold py-1.5 px-3 rounded shadow-lg z-50">
                                Original Poster
                                <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-[#111214]"></div>
                            </div>
                        </div>` : '';

                    let imageHtml = '';
                    if(data.data.image) {
                        const ext = data.data.image.split('.').pop().toLowerCase();
                        const isImg = ['jpg', 'jpeg', 'png', 'gif'].includes(ext);
                        
                        if (isImg) {
                            imageHtml = `
                            <div class="mt-2 rounded-lg overflow-hidden max-w-sm md:max-w-md">
                                <img src="uploads/comments/${data.data.image}" class="w-auto max-h-80 object-cover hover:opacity-90 transition-opacity duration-300 cursor-pointer previewable-img rounded-lg">
                            </div>`;
                        } else {
                            imageHtml = `
                            <a href="uploads/comments/${data.data.image}" target="_blank" class="mt-2 inline-flex items-center gap-3 bg-slate-800 p-3 rounded-lg border border-slate-700 hover:bg-slate-700 transition-colors max-w-full overflow-hidden">
                                <i class="fas fa-file-alt text-2xl text-blue-400 flex-shrink-0"></i>
                                <span class="text-sm text-gray-200 truncate font-medium">${data.data.image}</span>
                            </a>`;
                        }
                    }

                    let replyHtml = '';
                    if (data.data.reply_username) {
                        replyHtml = `
                        <div class="flex items-center gap-1.5 mb-1 ml-[56px] relative">
                            <div class="absolute right-full mr-1.5 top-1/2 w-[32px] h-[16px] border-l-2 border-t-2 border-[#4e5058] rounded-tl-[6px] -mt-px"></div>
                            <img src="${data.data.reply_avatar ? 'uploads/avatars/'+data.data.reply_avatar : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZmlsbD0iI2NmZDJkNiIgZD0iTTEyIDJjNS41MjMgMCAxMCA0LjQ3NyAxMCAxMHMtNC40NzcgMTAtMTAgMTBTMiAxNy41MjMgMiAxMiA2LjQ3NyAyIDEyIDJ6bTAgM2MtMi4yMDYgMC00IDEuNzk0LTQgNHMwIDEuNzk0IDQgNCA0LTEuNzk0IDQtNC0xLjc5NC00LTQtNHptMCA5Yy0zLjMwNSAwLTggMS42Ny04IDV2MWMwIC41NTIuNDQ4IDEgMSAxbDE0LS4wMDJWMjBjMC0zLjMzLTRuNjk1LTUtOC01eiIvPjwvc3ZnPg=='}" class="w-4 h-4 rounded-full opacity-70 object-cover">
                            <span class="text-[13px] font-bold text-[#b5bac1] hover:text-gray-300 cursor-pointer hover:underline">@${data.data.reply_username}</span>
                            <span class="text-[13px] text-[#b5bac1] truncate max-w-[200px] md:max-w-md cursor-pointer hover:text-white">${data.data.reply_text}</span>
                        </div>`;
                    }

                    let actionMenuHtml = `
                    <div class="absolute right-4 top-2 opacity-0 group-hover:opacity-100 transition-opacity z-20">
                        <div class="relative comment-action-wrapper">
                            <button type="button" class="bg-[#2b2d31] hover:bg-[#383a40] text-gray-300 p-1.5 rounded border border-[#1e1f22] shadow-sm transition-colors comment-action-btn">
                                <i class="fas fa-ellipsis-h px-1"></i>
                            </button>
                            <div class="comment-action-dropdown hidden absolute right-0 bottom-full mb-1 w-48 bg-[#111214] border border-[#1e1f22] rounded shadow-xl py-1 z-50">
                                <?php if ($report['status'] !== 'resolved'): ?>
                                    <button type="button" class="action-reply w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                        <i class="fas fa-reply w-4"></i> Reply
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="action-copy w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                    <i class="far fa-copy w-4"></i> Copy Text
                                </button>
                                <button type="button" class="action-edit w-full text-left px-3 py-2 text-sm text-gray-300 hover:bg-[#4752c4] hover:text-white transition-colors flex items-center gap-2">
                                    <i class="fas fa-pencil-alt w-4"></i> Edit Message
                                </button>
                                <div class="h-px bg-[#1e1f22] my-1"></div>
                                <button type="button" class="action-delete w-full text-left px-3 py-2 text-sm text-red-500 hover:bg-red-500 hover:text-white transition-colors flex items-center gap-2">
                                    <i class="fas fa-trash-alt w-4"></i> Delete Message
                                </button>
                            </div>
                        </div>
                    </div>`;

                    const lastCommentItem = container.lastElementChild;
                    let isGrouped = false;
                    
                    if (lastCommentItem && !data.data.reply_username) {
                        const lastUser = lastCommentItem.getAttribute('data-user');
                        if (lastUser === data.data.sender_name) {
                            isGrouped = true;
                        }
                    }

                    const html = `
                    <div class="flex flex-col relative hover:bg-slate-800/30 rounded-lg px-2 py-0.5 transition-colors comment-item group ${isGrouped ? 'mt-0' : 'mt-4 pt-1'}" id="comment-${data.data.id}" data-id="${data.data.id}" data-user="${data.data.sender_name}" data-text="${data.data.comment_text}">
                        ${replyHtml}
                        <div class="flex gap-4 w-full relative">
                            ${!isGrouped ? `
                            <div class="w-10 h-10 mt-1 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-lg flex-shrink-0 shadow-sm uppercase overflow-hidden cursor-pointer hover:opacity-90 transition-opacity z-10 relative">
                                ${avatarHtml}
                            </div>
                            ` : `
                            <div class="w-10 flex-shrink-0 flex items-start pt-1 justify-center opacity-0 group-hover:opacity-100 transition-opacity text-[#b5bac1] text-[10px] select-none font-medium cursor-default">
                                ${timeStr}
                            </div>
                            `}
                            <div class="flex-1 min-w-0">
                                ${!isGrouped ? `
                                <div class="flex items-center flex-wrap gap-2 mb-0.5 leading-none mt-1">
                                    <span class="font-bold text-white text-[15px] hover:underline cursor-pointer tracking-wide">
                                        ${data.data.sender_name}
                                        ${data.data.role === 'admin' ? ' <span class="admin-badge-wrapper" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle(\\\'expanded\\\')" title="Developer"><span class="admin-badge-icon text-[12px] text-yellow-400 drop-shadow-md"><i class="fas fa-crown"></i></span><span class="admin-badge-text">Admin</span><div class="admin-badge-liquid"></div></span>' : ''}
                                    </span>
                                    ${opBadge}
                                    <span class="text-gray-400 text-[13px] font-medium ml-1">&bull; ${timeStr}</span>
                                </div>
                                ` : ''}
                                <div class="text-gray-300 text-[15px] leading-relaxed whitespace-pre-wrap comment-body ${isGrouped ? '' : 'mt-1'}">${data.data.comment_text}</div>
                                ${imageHtml}
                            </div>
                            ${actionMenuHtml}
                        </div>
                    </div>`;
                    
                    container.insertAdjacentHTML('beforeend', html);
                    window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
                }

                // Reset form state
                input.value = '';
                fileInput.value = '';
                previewImg.src = '';
                previewContainer.classList.add('hidden');
                document.getElementById('comment_context_banner').classList.add('hidden');
                document.getElementById('reply_to_id').value = '';
                document.getElementById('edit_comment_id').value = '';
                document.getElementById('commentUploadWrapper').classList.remove('hidden'); // Show attachment btn
                input.placeholder = `Send a message in "<?php echo htmlspecialchars($shortTitle); ?>"`;
                input.focus();
            } else {
                alert(data.message);
            }
        })
        .catch(err => {
            input.disabled = false;
            document.getElementById('submit_btn').disabled = false;
            alert('Terjadi kesalahan jaringan.');
        });
    });

    // Event Delegation for Comment Actions
    document.body.addEventListener('click', function(e) {
        // Toggle Action Menu Dropdown
        const actionBtn = e.target.closest('.comment-action-btn');
        if (actionBtn) {
            e.stopPropagation();
            const dropdown = actionBtn.nextElementSibling;
            const container = actionBtn.closest('.absolute'); // The wrapper with opacity-0
            
            // Close all other dropdowns
            document.querySelectorAll('.comment-action-dropdown').forEach(d => {
                if (d !== dropdown) {
                    d.classList.add('hidden');
                    if (d.closest('.absolute')) d.closest('.absolute').classList.remove('!opacity-100');
                }
            });
            
            dropdown.classList.toggle('hidden');
            if (!dropdown.classList.contains('hidden')) {
                if (container) container.classList.add('!opacity-100');
            } else {
                if (container) container.classList.remove('!opacity-100');
            }
            return;
        }

        // Close dropdown when clicking outside
        if (!e.target.closest('.comment-action-wrapper')) {
            document.querySelectorAll('.comment-action-dropdown').forEach(d => {
                d.classList.add('hidden');
                if (d.closest('.absolute')) d.closest('.absolute').classList.remove('!opacity-100');
            });
        }
        
        // Restore hidden action menus from double-clicks
        document.querySelectorAll('.comment-item .absolute.right-4.top-2.\\!hidden').forEach(el => {
            el.classList.remove('!hidden');
        });

        const commentItem = e.target.closest('.comment-item');
        if (!commentItem) return;

        const commentId = commentItem.getAttribute('data-id');
        const commentUser = commentItem.getAttribute('data-user');
        const commentText = commentItem.getAttribute('data-text');

        // Context Elements
        const banner = document.getElementById('comment_context_banner');
        const contextIcon = document.getElementById('context_icon');
        const contextText = document.getElementById('context_text');
        const inputField = document.getElementById('comment_input');
        const replyInput = document.getElementById('reply_to_id');
        const editInput = document.getElementById('edit_comment_id');
        const uploadWrapper = document.getElementById('commentUploadWrapper');

        // Handle Reply
        if (e.target.closest('.action-reply')) {
            e.target.closest('.comment-action-dropdown').classList.add('hidden');
            replyInput.value = commentId;
            editInput.value = '';
            
            contextIcon.innerHTML = '<i class="fas fa-reply"></i>';
            contextText.innerHTML = `Replying to <span class="font-bold">@${commentUser}</span>`;
            banner.classList.remove('hidden');
            uploadWrapper.classList.remove('hidden');
            inputField.placeholder = `Message @${commentUser}`;
            inputField.focus();
            return;
        }

        // Handle Edit
        if (e.target.closest('.action-edit')) {
            e.target.closest('.comment-action-dropdown').classList.add('hidden');
            editInput.value = commentId;
            replyInput.value = '';
            
            contextIcon.innerHTML = '<i class="fas fa-pencil-alt"></i>';
            contextText.innerHTML = `Editing Message`;
            banner.classList.remove('hidden');
            uploadWrapper.classList.add('hidden'); // Cannot attach image on edit
            inputField.value = commentText;
            inputField.focus();
            return;
        }

        // Handle Copy
        if (e.target.closest('.action-copy')) {
            e.target.closest('.comment-action-dropdown').classList.add('hidden');
            navigator.clipboard.writeText(commentText).then(() => {
                // Optional: show a small toast or just silently succeed
            });
            return;
        }

        // Handle Delete
        if (e.target.closest('.action-delete')) {
            e.target.closest('.comment-action-dropdown').classList.add('hidden');
            if (confirm('Yakin ingin menghapus pesan ini?')) {
                fetch('api_delete_comment.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ comment_id: commentId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        commentItem.remove();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => alert('Gagal menghapus komentar.'));
            }
            return;
        }
    });

    // Cancel Context
    const cancelContextBtn = document.getElementById('cancel_context_btn');
    if (cancelContextBtn) {
        cancelContextBtn.addEventListener('click', function() {
            document.getElementById('comment_context_banner').classList.add('hidden');
            document.getElementById('reply_to_id').value = '';
            document.getElementById('edit_comment_id').value = '';
            document.getElementById('comment_input').value = '';
            document.getElementById('commentUploadWrapper').classList.remove('hidden');
            document.getElementById('comment_input').placeholder = `Send a message in "<?php echo htmlspecialchars($shortTitle); ?>"`;
        });
    }

    // Hide action menu on double click text
    document.body.addEventListener('dblclick', function(e) {
        const commentBody = e.target.closest('.comment-body');
        if (commentBody) {
            const commentItem = commentBody.closest('.comment-item');
            if (commentItem) {
                const actionContainer = commentItem.querySelector('.absolute.right-4.top-2');
                if (actionContainer) {
                    actionContainer.classList.add('!hidden');
                }
            }
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // Emoji Picker Logic
    const emojiBtn = document.getElementById('emojiBtn');
    const emojiContainer = document.getElementById('emojiPickerContainer');
    const commentInput = document.getElementById('comment_input');

    if (emojiBtn && emojiContainer) {
        emojiBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (emojiContainer.classList.contains('hidden')) {
                emojiContainer.classList.remove('hidden');
                setTimeout(() => emojiContainer.classList.remove('opacity-0'), 10);
            } else {
                emojiContainer.classList.add('opacity-0');
                setTimeout(() => emojiContainer.classList.add('hidden'), 200);
            }
        });

        document.addEventListener('click', function(e) {
            if (!emojiContainer.contains(e.target) && e.target !== emojiBtn && !emojiBtn.contains(e.target)) {
                emojiContainer.classList.add('opacity-0');
                setTimeout(() => emojiContainer.classList.add('hidden'), 200);
            }
        });

        document.querySelectorAll('.emoji-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const startPos = commentInput.selectionStart;
                const endPos = commentInput.selectionEnd;
                const text = commentInput.value;
                const emoji = this.textContent;
                
                commentInput.value = text.substring(0, startPos) + emoji + text.substring(endPos, text.length);
                commentInput.selectionStart = startPos + emoji.length;
                commentInput.selectionEnd = startPos + emoji.length;
                commentInput.focus();
            });
        });
    }

});

function blockUser(userId) {
    if (confirm("Apakah Anda yakin ingin memblokir user ini? Semua aksesnya akan dihentikan.")) {
        fetch('api_block_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: userId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert("User berhasil diblokir.");
                location.reload();
            } else {
                alert(data.message || "Gagal memblokir user.");
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Terjadi kesalahan.");
        });
    }
}
</script>

<!-- Mini Profile Dropdown -->
<div id="miniProfileDropdown" class="hidden absolute z-[100] w-[300px] bg-[#111214] border border-[#1e1f22] rounded-xl shadow-2xl overflow-hidden transition-opacity duration-200 opacity-0 p-4">
    <div class="flex items-center gap-4">
        <div class="w-14 h-14 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-xl uppercase overflow-hidden shadow-sm flex-shrink-0" id="mpAvatarContainer">
            <!-- Avatar or Initial -->
        </div>
        <div class="flex-1 min-w-0">
            <h3 class="text-lg font-black text-white truncate" id="mpUsername">Username</h3>
            <p class="text-[12px] text-gray-400 mt-0.5 font-medium truncate" id="mpRoleText">Pengguna Bantuin Aja</p>
        </div>
    </div>
    <div class="mt-4">
        <a href="#" id="mpChatBtn" class="block w-full py-2 bg-[#5865F2] hover:bg-[#4752c4] text-white text-center font-bold rounded-lg transition-colors text-sm">
            <i class="fas fa-comment-dots mr-2"></i> Kirim Pesan
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const miniProfile = document.getElementById('miniProfileDropdown');
    const mpAvatarContainer = document.getElementById('mpAvatarContainer');
    const mpUsername = document.getElementById('mpUsername');
    const mpChatBtn = document.getElementById('mpChatBtn');
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;

    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('.user-avatar-trigger');
        
        if (trigger) {
            e.stopPropagation();
            const userId = trigger.getAttribute('data-userid');
            const username = trigger.getAttribute('data-username');
            const avatar = trigger.getAttribute('data-avatar');
            const role = trigger.getAttribute('data-role') || 'user';

            // Hide if clicking same user (self)
            if (parseInt(userId) === currentUserId) {
                return;
            }

            mpUsername.textContent = username;
            
            const roleTextEl = document.getElementById('mpRoleText');
            if (role === 'admin') {
                roleTextEl.innerHTML = '<span class="text-yellow-400"><i class="fas fa-crown text-[10px] mr-1"></i>Admin Bantuin Aja</span>';
            } else {
                roleTextEl.textContent = 'Pengguna Bantuin Aja';
            }

            mpChatBtn.href = `inbox.php?user_id=${userId}`;

            if (avatar) {
                mpAvatarContainer.innerHTML = `<img src="uploads/avatars/${avatar}" class="w-full h-full object-cover">`;
            } else {
                mpAvatarContainer.innerHTML = username.charAt(0);
            }

            // Position calculation
            const rect = trigger.getBoundingClientRect();
            let top = rect.bottom + window.scrollY + 10;
            let left = rect.left + window.scrollX;

            // Adjust if goes off screen
            if (left + 256 > window.innerWidth) { 
                left = window.innerWidth - 270;
            }

            miniProfile.style.top = top + 'px';
            miniProfile.style.left = left + 'px';
            
            miniProfile.classList.remove('hidden');
            setTimeout(() => {
                miniProfile.classList.remove('opacity-0');
            }, 10);
        } else if (!e.target.closest('#miniProfileDropdown')) {
            miniProfile.classList.add('opacity-0');
            setTimeout(() => {
                if(miniProfile.classList.contains('opacity-0')) {
                    miniProfile.classList.add('hidden');
                }
            }, 200);
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>
