<?php
require_once 'auth.php';
require_once 'config.php';

$user_id = $_SESSION['user_id'];
$active_user_id = $_GET['user_id'] ?? null;

// Fetch inbox list
$inboxQuery = "
    SELECT u.id, u.username, u.avatar,
           (SELECT message FROM private_messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM private_messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_time,
           (SELECT sender_id FROM private_messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_sender_id,
           (SELECT is_read FROM private_messages WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_is_read
    FROM users u
    WHERE u.id != ? AND EXISTS (
        SELECT 1 FROM private_messages pm WHERE (pm.sender_id = ? AND pm.receiver_id = u.id) OR (pm.sender_id = u.id AND pm.receiver_id = ?)
    )
    ORDER BY last_time DESC
";
$stmtInbox = $pdo->prepare($inboxQuery);
$stmtInbox->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$inbox = $stmtInbox->fetchAll(PDO::FETCH_ASSOC);

// If there's an active_user_id, but it's not in the inbox, fetch their basic info
$active_user_info = null;
if ($active_user_id) {
    $found = false;
    foreach ($inbox as $chat) {
        if ($chat['id'] == $active_user_id) {
            $found = true;
            $active_user_info = $chat;
            break;
        }
    }
    
    if (!$found) {
        $stmtUser = $pdo->prepare("SELECT id, username, avatar FROM users WHERE id = ?");
        $stmtUser->execute([$active_user_id]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $user['last_message'] = 'Mulai percakapan baru...';
            $user['last_time'] = null;
            array_unshift($inbox, $user);
            $active_user_info = $user;
        } else {
            $active_user_id = null; 
        }
    }
}

$hideMobileNav = true; 
require_once 'header.php';
?>

<!-- Include Agora Web SDK for voice calls -->
<script src="https://download.agora.io/sdk/release/AgoraRTC_N.js"></script>

<div class="bg-[#1e1f22] fixed top-[57px] md:top-0 left-0 md:left-64 right-0 bottom-0 flex text-gray-200 overflow-hidden z-40">
    
    <!-- New Chat Modal -->
    <div id="newChatModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-[#313338] w-full max-w-md mx-4 rounded-2xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-4 border-b border-[#1e1f22] flex justify-between items-center bg-[#2b2d31]">
                <h3 class="text-lg font-bold text-white">Mulai Obrolan Baru</h3>
                <button id="closeNewChatBtn" class="text-gray-400 hover:text-white transition-colors w-8 h-8 flex items-center justify-center rounded-full hover:bg-[#1e1f22]">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-4">
                <div class="relative mb-4">
                    <input type="text" id="searchUserInput" placeholder="Cari username..." class="w-full bg-[#1e1f22] text-sm text-gray-300 px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 placeholder-gray-500 border border-[#1e1f22] transition-shadow">
                    <i class="fas fa-search absolute right-4 top-3.5 text-gray-500"></i>
                </div>
                <div id="userListContainer" class="max-h-[50vh] overflow-y-auto custom-scrollbar space-y-1">
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-search text-3xl mb-3 text-indigo-500"></i>
                        <p class="text-sm">Ketik username untuk mencari pengguna</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar / Inbox List -->
    <div class="w-full md:w-80 bg-[#2b2d31] border-r border-[#1e1f22] flex flex-col <?php echo $active_user_id ? 'hidden md:flex' : 'flex'; ?>">
        <div class="p-4 border-b border-[#1e1f22] shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <div class="flex items-center gap-3">
                    <a href="index.php" class="md:hidden w-8 h-8 rounded-full bg-[#1e1f22] hover:bg-indigo-500 text-gray-300 hover:text-white flex items-center justify-center transition-all shadow-sm" title="Kembali ke Beranda">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h2 class="text-xl font-bold text-white">Pesan Pribadi</h2>
                </div>
                <button id="newChatBtn" class="w-8 h-8 rounded-full bg-[#1e1f22] hover:bg-indigo-500 text-gray-300 hover:text-white flex items-center justify-center transition-all shadow-sm" title="Mulai Obrolan Baru">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div class="relative">
                <input type="text" placeholder="Cari percakapan..." class="w-full bg-[#1e1f22] text-sm text-gray-300 px-3 py-2 rounded-md focus:outline-none placeholder-gray-500 border border-[#1e1f22]">
                <i class="fas fa-search absolute right-3 top-2.5 text-gray-500"></i>
            </div>
        </div>
        
        <div class="flex-1 overflow-y-auto custom-scrollbar p-3 space-y-2.5">
            <?php if (empty($inbox)): ?>
                <div class="text-center text-gray-500 mt-10 text-sm">Belum ada percakapan.</div>
            <?php else: ?>
                <?php foreach ($inbox as $chat): ?>
                    <a href="inbox.php?user_id=<?php echo $chat['id']; ?>" class="flex items-center gap-3 p-3 rounded-xl bg-[#313338]/80 border border-[#1e1f22] hover:bg-[#383a40] hover:border-gray-600/30 transition-all shadow-sm group <?php echo $active_user_id == $chat['id'] ? 'bg-[#383a40] border-gray-600/50 ring-1 ring-indigo-500/20' : ''; ?>">
                        <div class="w-12 h-12 rounded-full bg-slate-700 flex-shrink-0 overflow-hidden flex items-center justify-center font-bold text-white uppercase shadow-inner border border-slate-600/50">
                            <?php if ($chat['avatar']): ?>
                                <img src="uploads/avatars/<?php echo htmlspecialchars($chat['avatar']); ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?php echo substr(htmlspecialchars($chat['username']), 0, 1); ?>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-baseline mb-1">
                                <h4 class="font-bold text-gray-200 truncate group-hover:text-white transition-colors text-[15px]"><?php echo htmlspecialchars($chat['username']); ?></h4>
                                <?php if (!empty($chat['last_time'])): ?>
                                    <?php 
                                        $timeTime = strtotime($chat['last_time']);
                                        $timeDisplay = date('Y-m-d') === date('Y-m-d', $timeTime) ? date('H:i', $timeTime) : date('d/m', $timeTime);
                                    ?>
                                    <span class="text-[11px] text-gray-500 font-medium flex-shrink-0"><?php echo $timeDisplay; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-1">
                                <?php if (!empty($chat['last_sender_id']) && $chat['last_sender_id'] == $user_id): ?>
                                    <?php if ($chat['last_is_read']): ?>
                                        <i class="fas fa-check-double text-blue-400 text-[10px] flex-shrink-0" title="Dibaca"></i>
                                    <?php else: ?>
                                        <i class="fas fa-check text-gray-500 text-[10px] flex-shrink-0" title="Terkirim"></i>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php 
                                    $rawMsg = $chat['last_message'] ?? '';
                                    if ($rawMsg === '[CALL_ENDED]') {
                                        $displayMsg = '<i class="fas fa-phone-alt text-[11px] mr-1"></i> Telepon suara';
                                    } elseif (strpos($rawMsg, '[AGORACALL:') === 0) {
                                        $displayMsg = '<i class="fas fa-phone-alt text-[11px] mr-1"></i> Panggilan suara';
                                    } else {
                                        $displayMsg = htmlspecialchars($rawMsg);
                                    }
                                ?>
                                <p class="text-[13px] text-gray-400 truncate group-hover:text-gray-300 transition-colors"><?php echo $displayMsg; ?></p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Chat Area -->
    <div class="flex-1 flex flex-col <?php echo !$active_user_id ? 'hidden md:flex' : 'flex'; ?> bg-[#313338] relative">
        <?php if (!$active_user_id): ?>
            <div class="flex-1 flex flex-col items-center justify-center text-center p-8">
                <div class="w-24 h-24 bg-[#2b2d31] rounded-full flex items-center justify-center mb-6 shadow-lg">
                    <i class="fas fa-comments text-4xl text-indigo-500"></i>
                </div>
                <h3 class="text-2xl font-bold text-white mb-2">Pesan Pribadi</h3>
                <p class="text-gray-400 text-sm">Pilih percakapan dari daftar atau klik foto profil pengguna lain untuk mulai chatting.</p>
            </div>
        <?php else: ?>
            <!-- Chat Header -->
            <div class="h-14 border-b border-[#1e1f22] bg-[#313338] flex items-center px-4 gap-3 shadow-sm z-10 justify-between">
                <div class="flex items-center gap-3">
                    <a href="inbox.php" class="md:hidden text-gray-400 hover:text-white mr-2">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div class="w-8 h-8 rounded-full bg-slate-700 overflow-hidden flex items-center justify-center font-bold text-white uppercase text-sm">
                        <?php if ($active_user_info['avatar']): ?>
                            <img src="uploads/avatars/<?php echo htmlspecialchars($active_user_info['avatar']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo substr(htmlspecialchars($active_user_info['username']), 0, 1); ?>
                        <?php endif; ?>
                    </div>
                    <h3 class="font-bold text-white"><?php echo htmlspecialchars($active_user_info['username']); ?></h3>
                </div>
                <button type="button" id="startCallBtn" class="w-9 h-9 rounded-full bg-[#2b2d31] text-gray-300 hover:bg-indigo-500 hover:text-white transition-colors flex items-center justify-center shadow-sm">
                    <i class="fas fa-phone-alt"></i>
                </button>
            </div>

            <!-- Messages Area -->
            <div id="messagesContainer" class="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-2">
                <div class="text-center py-8">
                    <div class="w-20 h-20 rounded-full bg-slate-700 mx-auto mb-4 overflow-hidden flex items-center justify-center font-bold text-white text-3xl uppercase">
                        <?php if ($active_user_info['avatar']): ?>
                            <img src="uploads/avatars/<?php echo htmlspecialchars($active_user_info['avatar']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo substr(htmlspecialchars($active_user_info['username']), 0, 1); ?>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-2"><?php echo htmlspecialchars($active_user_info['username']); ?></h2>
                    <p class="text-gray-400 text-sm">Ini adalah awal riwayat pesan dengan <strong><?php echo htmlspecialchars($active_user_info['username']); ?></strong>.</p>
                </div>
                <!-- Chat messages loaded here via JS -->
            </div>

            <!-- Input Area -->
            <div class="p-4 bg-[#313338] mt-auto border-t border-[#1e1f22] relative z-20">
                
                <!-- Image/File Preview Area -->
                <div id="chat_image_preview_container" class="hidden mb-3 relative inline-block z-10">
                    <div class="w-24 h-24 rounded-lg overflow-hidden border border-[#1e1f22] relative shadow-md bg-[#2b2d31] flex items-center justify-center">
                        <img id="chat_image_preview" src="" class="w-full h-full object-cover hidden">
                        <div id="chat_file_preview_icon" class="flex flex-col items-center justify-center w-full h-full text-center hidden text-gray-400 p-1"></div>
                        <button type="button" id="remove_chat_image_btn" class="absolute top-1 right-1 w-5 h-5 bg-red-500 text-white rounded-full flex items-center justify-center text-[10px] hover:bg-red-600 transition-colors shadow-sm z-10">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Reply Banner -->
                <div id="replyBanner" class="hidden absolute bottom-full left-4 right-4 bg-[#2b2d31] border border-[#1e1f22] border-b-0 rounded-t-xl px-4 py-2 flex items-center justify-between text-sm text-gray-400 z-0">
                    <div class="flex items-center gap-2 truncate">
                        Membalas <strong id="replyBannerUsername" class="text-white"></strong>
                    </div>
                    <button type="button" id="cancelReplyBtn" class="hover:text-white transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="chatForm" class="flex items-center gap-3 bg-[#383a40] rounded-xl px-4 py-2.5 relative z-10 transition-all shadow-sm">
                    <input type="hidden" id="receiver_id" value="<?php echo $active_user_id; ?>">
                    <input type="hidden" id="reply_to_id" value="">
                    <input type="file" id="chat_image_input" accept="image/*" class="hidden">
                    
                    <!-- Plus Button & Dropdown -->
                    <div class="relative flex items-center" id="chatUploadWrapper">
                        <button type="button" id="chatPlusBtn" class="w-6 h-6 rounded-full bg-[#b5bac1] text-[#383a40] flex items-center justify-center font-bold flex-shrink-0 hover:bg-white transition-colors">
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                        <div id="chatUploadDropdown" class="hidden absolute bottom-full mb-3 left-0 w-44 bg-[#2b2d31] border border-[#1e1f22] rounded-xl shadow-lg z-50 overflow-hidden">
                            <button type="button" id="chatUploadPhotoOption" class="w-full text-left px-3 py-2.5 text-sm font-bold text-gray-200 hover:text-white hover:bg-[#383a40] transition-colors flex items-center gap-2 border-b border-[#1e1f22]">
                                <i class="fas fa-image text-emerald-400 text-lg"></i> Upload Foto
                            </button>
                            <button type="button" id="chatUploadFileOption" class="w-full text-left px-3 py-2.5 text-sm font-bold text-gray-200 hover:text-white hover:bg-[#383a40] transition-colors flex items-center gap-2">
                                <i class="fas fa-file-alt text-blue-400 text-lg"></i> Upload File
                            </button>
                        </div>
                    </div>

                    <!-- Input Field -->
                    <input type="text" id="messageInput" autocomplete="off" placeholder="Kirim pesan ke <?php echo htmlspecialchars($active_user_info['username']); ?>" class="flex-1 bg-transparent border-none text-gray-200 focus:outline-none focus:ring-0 placeholder-gray-500 text-[15px] py-1">
                    
                    <!-- Right Icons -->
                    <div class="flex items-center gap-3 text-[#b5bac1] flex-shrink-0 text-lg relative">
                        <button type="button" id="emojiBtn" class="hover:text-white transition-colors relative" title="Pilih Emoji">
                            <i class="far fa-smile"></i>
                        </button>
                        <div id="emojiPickerContainer" class="hidden absolute bottom-full right-0 mb-4 z-50 shadow-2xl rounded-xl overflow-hidden border border-[#1e1f22] opacity-0 transition-opacity duration-200 bg-[#2b2d31] w-64 p-3">
                            <div class="grid grid-cols-6 gap-2 max-h-48 overflow-y-auto custom-scrollbar">
                                <?php 
                                $emojis = ['😀','😂','🤣','😊','😍','😘','😭','😅','🥺','🙄','🤔','🤐','😴','🤬','🤯','💀','🤡','👻','👽','👾','💖','💔','🔥','🌟','💯','👏','🙏','👍','👎','✌️','🤞','💅','👑','🌈','☀️','🌙','🍔','🍟','🍕','🍺','☕','🚗','✈️','💡','💰','🎁','🎉','🎈'];
                                foreach($emojis as $em) {
                                    echo '<button type="button" class="emoji-btn hover:bg-white/10 rounded p-1 text-xl transition-colors">' . $em . '</button>';
                                }
                                ?>
                            </div>
                        </div>
                        <button type="submit" id="submit_btn" class="hover:text-indigo-400 text-indigo-500 transition-colors"><i class="fas fa-paper-plane"></i></button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- PeerJS Call Overlay Container (Now Agora WebRTC) -->
<div id="callOverlay" class="fixed inset-0 bg-[#0b141a] hidden flex flex-col items-center" style="z-index: 9999; background-image: url('data:image/svg+xml;utf8,<svg width=\'100\' height=\'100\' viewBox=\'0 0 100 100\' xmlns=\'http://www.w3.org/2000/svg\'><g fill=\'%23111b21\' fill-opacity=\'0.4\' fill-rule=\'evenodd\'><path d=\'M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z\'/></g></svg>');">
    <!-- Audio element left without display:none to prevent mobile browsers from suspending it -->
    <audio id="remoteAudio" autoplay playsinline style="width: 0; height: 0; opacity: 0;"></audio>
    
    <!-- Top section: Username -->
    <div class="mt-16 text-center w-full px-6 flex-shrink-0">
        <h2 id="callUsernameDisplay" class="text-3xl font-normal text-white tracking-wide mb-1 flex items-center justify-center gap-2">
            <span id="callOverlayUsername">
                <?php echo $active_user_info ? htmlspecialchars($active_user_info['username']) : 'Pengguna'; ?>
            </span>
        </h2>
        <p id="callStatusText" class="text-[#8696a0] text-lg mt-2">Memanggil...</p>
    </div>

    <!-- Middle section: Profile Picture -->
    <div class="flex-1 flex flex-col justify-center items-center w-full relative">
        <div id="callPulse" class="absolute w-48 h-48 rounded-full bg-white/5 animate-pulse hidden"></div>
        <div id="callPulseInner" class="absolute w-40 h-40 rounded-full bg-white/10 animate-pulse hidden" style="animation-delay: 0.5s;"></div>
        <div class="w-32 h-32 rounded-full overflow-hidden bg-[#1f2c34] text-gray-400 flex items-center justify-center text-6xl shadow-2xl relative z-10 border-4 border-[#0b141a]">
            <?php if ($active_user_info && $active_user_info['avatar']): ?>
                <img src="uploads/avatars/<?php echo htmlspecialchars($active_user_info['avatar']); ?>" class="w-full h-full object-cover">
            <?php else: ?>
                <i class="fas fa-user text-[#8696a0]"></i>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom section: Controls -->
    <div class="w-full pb-16 pt-6 flex justify-center bg-gradient-to-t from-[#0b141a] to-transparent relative z-20 flex-shrink-0">
        <div class="bg-[#1f2c34] rounded-[2rem] px-8 py-3 flex items-center gap-8 shadow-2xl">
            <!-- Loudspeaker -->
            <button type="button" id="speakerBtn" class="w-12 h-12 rounded-full bg-transparent text-[#8696a0] hover:bg-white/10 hover:text-white transition-all flex items-center justify-center" title="Loudspeaker">
                <i class="fas fa-volume-up text-xl"></i>
            </button>
            
            <!-- End Call (Red) -->
            <button type="button" id="endCallBtn" class="w-[72px] h-[72px] rounded-full bg-[#f15c6d] text-white hover:bg-[#d64556] transition-all flex items-center justify-center shadow-lg hover:scale-105 transform -translate-y-2">
                <i class="fas fa-phone-slash text-2xl"></i>
            </button>

            <!-- Mute Mic -->
            <button type="button" id="muteMicBtn" class="w-12 h-12 rounded-full bg-transparent text-[#8696a0] hover:bg-white/10 hover:text-white transition-all flex items-center justify-center" title="Mute Microphone">
                <i class="fas fa-microphone text-xl"></i>
            </button>
        </div>
    </div>
</div>

<!-- Small Delete Menu (Context Menu) -->
<div id="smallDeleteMenu" class="fixed z-50 hidden bg-[#2b2d31] border border-[#1e1f22] rounded-lg shadow-xl py-1 text-sm text-gray-300 w-48 opacity-0 transition-opacity duration-200">
    <button id="smallDeleteSelfBtn" class="w-full text-left px-3 py-2 hover:bg-[#383a40] transition-colors flex items-center gap-2">
        <i class="fas fa-trash-alt w-4 text-center"></i> Hapus (Sendiri)
    </button>
    <button id="smallDeleteAllBtn" class="w-full text-left px-3 py-2 hover:bg-red-500/10 text-red-500 transition-colors flex items-center gap-2">
        <i class="fas fa-ban w-4 text-center"></i> Hapus Semua
    </button>
</div>

<script src="https://download.agora.io/sdk/release/AgoraRTC_N-4.20.2.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const activeUserId = <?php echo $active_user_id ? $active_user_id : 'null'; ?>;
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    
    if (activeUserId) {
        const container = document.getElementById('messagesContainer');
        const form = document.getElementById('chatForm');
        const input = document.getElementById('messageInput');
        let lastId = 0;
        let isFetching = false;
        
        // Scroll to bottom
        function scrollToBottom() {
            container.scrollTop = container.scrollHeight;
        }

        let lastSenderId = null;

        function renderMessage(msg, userAvatar, username) {
            const isMe = (msg.sender_id == currentUserId);
            let isGrouped = (msg.sender_id == lastSenderId);
            
            let replyHtml = '';
            if (msg.reply_to_id && msg.reply_message) {
                isGrouped = false; // Never group a reply
                const replyAvatar = msg.reply_avatar 
                    ? `<img src="uploads/avatars/${msg.reply_avatar}" class="w-4 h-4 rounded-full object-cover inline-block mr-1">`
                    : `<div class="w-4 h-4 rounded-full bg-slate-600 inline-flex items-center justify-center text-[8px] text-white font-bold mr-1 uppercase">${msg.reply_username.charAt(0)}</div>`;
                    
                replyHtml = `
                <div class="flex items-center gap-1 text-gray-400 text-[13px] mb-1 relative whitespace-nowrap">
                    <div class="absolute w-8 h-4 border-l-2 border-t-2 border-[#4e5058] rounded-tl-lg -left-9 top-1/2 -mt-1"></div>
                    ${replyAvatar}
                    <span class="font-bold hover:underline cursor-pointer text-[#b5bac1]">${msg.reply_username}</span>
                    <span class="truncate max-w-[200px] sm:max-w-md ml-1 text-[#b5bac1] opacity-75">${msg.reply_message}</span>
                </div>
                `;
            }

            const avatarHtml = isMe 
                ? `<?php echo $_SESSION['avatar'] ? '<img src="uploads/avatars/'.$_SESSION['avatar'].'" class="w-full h-full object-cover">' : substr($_SESSION['username'],0,1); ?>`
                : (userAvatar ? `<img src="uploads/avatars/${userAvatar}" class="w-full h-full object-cover">` : username.charAt(0));
            
            const senderName = isMe ? '<?php echo htmlspecialchars($_SESSION['username']); ?>' : username;
            const timeOnly = msg.time_formatted.slice(-5);
            
            let msgContentHtml = '';
            let hideExternalTime = false;
            
            if (msg.is_deleted) {
                msgContentHtml = `<div class="text-gray-500 italic text-[15px] leading-[22px] select-none py-0.5">pesan terhapus</div>`;
                hideExternalTime = true;
            } else if (msg.message && msg.message.startsWith('[AGORACALL:')) {
                hideExternalTime = true;
                const peerId = msg.message.replace('[AGORACALL:', '').replace(']', '');
                msgContentHtml = `
                <div class="swipe-target bg-[#2b2d31] border border-[#1e1f22] p-4 rounded-xl mt-1 select-none w-64 max-w-full relative pb-8" data-id="${msg.id}" data-isme="${isMe}">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-emerald-500/10 flex items-center justify-center">
                            <i class="fas fa-phone-alt text-emerald-500 text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-bold text-sm">Panggilan Suara</h4>
                            <p class="text-xs text-emerald-400">WebRTC P2P Langsung</p>
                        </div>
                    </div>
                    ${!isMe ? `<button type="button" class="w-full py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg font-bold transition-colors join-call-btn" data-peer="${peerId}">Gabung Panggilan</button>` : `<div class="w-full py-2 bg-[#1e1f22] text-gray-400 rounded-lg text-center text-sm font-medium border border-slate-800">Menunggu Lawan Bicara</div>`}
                    <span class="absolute bottom-2 right-3 text-[11px] font-medium text-gray-500">${timeOnly}</span>
                </div>`;
            } else if (msg.message === '[CALL_ENDED]') {
                hideExternalTime = true;
                msgContentHtml = `
                <div class="swipe-target group/swipe" data-id="${msg.id}" data-isme="${isMe}">
                    <div class="bg-[#2b2d31] border border-[#1e1f22] rounded-lg px-3 pt-2 pb-1.5 mt-1 inline-flex flex-col min-w-[120px] select-none">
                        <div class="flex items-center gap-2 text-gray-400 text-[14px] font-medium mb-1">
                            <i class="fas fa-phone-alt text-sm"></i> Telepon suara
                        </div>
                        <div class="text-right text-[10px] text-gray-500 font-medium">
                            ${timeOnly}
                        </div>
                    </div>
                </div>`;
            } else {
                let attachmentHtml = '';
                if (msg.attachment) {
                    const ext = msg.attachment.split('.').pop().toLowerCase();
                    const isImg = ['jpg', 'jpeg', 'png', 'gif'].includes(ext);
                    
                    if (isImg) {
                        attachmentHtml = `
                        <div class="mt-2 rounded-lg overflow-hidden max-w-sm md:max-w-md relative bg-[#1e1f22]">
                            <img src="uploads/messages/${msg.attachment}" onerror="this.onerror=null; this.src=''; this.parentElement.innerHTML='<div class=\\'flex items-center gap-2 p-3 text-red-400 text-sm\\'><i class=\\'fas fa-exclamation-triangle\\'></i> Gagal memuat foto dari server.</div>';" class="w-auto max-h-80 object-cover hover:opacity-90 transition-opacity duration-300 cursor-pointer previewable-img rounded-lg">
                        </div>`;
                    } else {
                        attachmentHtml = `
                        <a href="uploads/messages/${msg.attachment}" target="_blank" class="mt-2 inline-flex items-center gap-3 bg-[#2b2d31] p-3 rounded-lg border border-[#1e1f22] hover:bg-[#383a40] transition-colors max-w-full overflow-hidden">
                            <i class="fas fa-file-alt text-2xl text-blue-400 flex-shrink-0"></i>
                            <span class="text-sm text-gray-200 truncate font-medium">${msg.attachment}</span>
                        </a>`;
                    }
                }
                msgContentHtml = `<div class="swipe-target group/swipe" data-id="${msg.id}" data-isme="${isMe}">
                    ${msg.message ? `<div class="text-gray-300 text-[16px] leading-[22px] whitespace-pre-wrap select-text">${msg.message}</div>` : ''}
                    ${attachmentHtml}
                </div>`;
            }
            
            let html = '';
            
            let readReceiptHtml = '';
            if (isMe && !msg.is_deleted && !hideExternalTime) {
                if (msg.is_read == 1 || msg.is_read == true) {
                    readReceiptHtml = `<i class="fas fa-check-double text-blue-400 text-[11px] ml-1.5" title="Dibaca"></i>`;
                } else {
                    readReceiptHtml = `<i class="fas fa-check text-gray-500 text-[11px] ml-1.5" title="Terkirim"></i>`;
                }
            }
            
            const topTimeHtml = hideExternalTime ? '' : `<span class="text-xs text-gray-400 font-medium ml-1 flex items-center">${msg.time_formatted}${readReceiptHtml}</span>`;
            const leftGutterTimeHtml = hideExternalTime ? '' : `<span class="flex items-center justify-center gap-0.5">${timeOnly}${readReceiptHtml}</span>`;

            if (!isGrouped) {
                html = `
                <div class="flex gap-4 hover:bg-[#2b2d31] py-[2px] px-4 -mx-4 rounded transition-colors group mt-[17px] relative" data-id="${msg.id}" data-username="${senderName}">
                    <div class="w-10 h-10 rounded-full bg-slate-700 flex-shrink-0 overflow-hidden flex items-center justify-center text-white font-bold uppercase mt-0.5 cursor-pointer relative z-10">
                        ${avatarHtml}
                    </div>
                    <div class="flex-1 min-w-0">
                        ${replyHtml}
                        <div class="flex items-center gap-2 leading-none mb-1">
                            <span class="font-bold text-white text-[16px] hover:underline cursor-pointer">${senderName}</span>
                            ${topTimeHtml}
                        </div>
                        ${msgContentHtml}
                    </div>
                </div>`;
            } else {
                html = `
                <div class="flex gap-4 hover:bg-[#2b2d31] py-[2px] px-4 -mx-4 rounded transition-colors group mt-0 relative" data-id="${msg.id}" data-username="${senderName}">
                    <div class="w-10 flex-shrink-0 flex items-start justify-center opacity-0 group-hover:opacity-100 transition-opacity text-[#b5bac1] text-[11px] select-none font-medium cursor-default pt-[3px]">
                        ${leftGutterTimeHtml}
                    </div>
                    <div class="flex-1 min-w-0">
                        ${msgContentHtml}
                    </div>
                </div>`;
            }
            
            lastSenderId = msg.sender_id;
            return html;
        }

        function fetchMessages() {
            if (isFetching) return;
            isFetching = true;
            
            fetch(`api_inbox.php?action=fetch&user_id=${activeUserId}&last_id=${lastId}`)
                .then(res => res.json())
                .then(data => {
                    isFetching = false;
                    if (data.status === 'success' && data.messages.length > 0) {
                        const avatar = data.other_user ? data.other_user.avatar : null;
                        const username = data.other_user ? data.other_user.username : 'Unknown';
                        
                        let html = '';
                        data.messages.forEach(msg => {
                            html += renderMessage(msg, avatar, username);
                            lastId = msg.id;
                        });
                        
                        // Check if we are at bottom before inserting
                        const isNearBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 100;
                        
                        container.insertAdjacentHTML('beforeend', html);
                        
                        if (isNearBottom || data.messages.length > 0) {
                            scrollToBottom();
                        }
                    }
                })
                .catch(() => isFetching = false);
        }

        // Send Message
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const text = input.value.trim();
            const fileInput = document.getElementById('chat_image_input');
            const file = fileInput.files[0];
            
            if (!text && !file) return;
            
            const replyToId = document.getElementById('reply_to_id').value;
            
            input.value = ''; // clear immediately for UX
            fileInput.value = '';
            document.getElementById('chat_image_preview_container').classList.add('hidden');
            document.getElementById('chatUploadWrapper').classList.remove('hidden');

            document.getElementById('cancelReplyBtn').click(); // close reply banner
            
            const formData = new FormData();
            formData.append('action', 'send');
            formData.append('receiver_id', activeUserId);
            formData.append('message', text);
            if (replyToId) formData.append('reply_to_id', replyToId);
            if (file) formData.append('attachment', file);

            fetch('api_inbox.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    fetchMessages(); 
                } else {
                    alert(data.message);
                }
            });
        });

        // Swipe to Reply Logic
        let touchStartX = 0;
        let touchCurrentX = 0;
        let swipedElement = null;
        let targetGroup = null;

        container.addEventListener('touchstart', function(e) {
            const swipeTarget = e.target.closest('.swipe-target');
            if (swipeTarget) {
                touchStartX = e.touches[0].clientX;
                touchCurrentX = touchStartX; // Reset current X so simple clicks don't calculate old swipe differences
                swipedElement = swipeTarget;
                targetGroup = swipeTarget.closest('.group');
                swipedElement.style.transition = 'none';
            }
        }, {passive: true});

        container.addEventListener('touchmove', function(e) {
            if (!swipedElement) return;
            touchCurrentX = e.touches[0].clientX;
            const diffX = touchStartX - touchCurrentX; 
            
            // Swipe left (diffX > 0)
            if (diffX > 0 && diffX < 80) { 
                swipedElement.style.transform = `translateX(-${diffX}px)`;
            }
        }, {passive: true});

        container.addEventListener('touchend', function(e) {
            if (!swipedElement) return;
            const diffX = touchStartX - touchCurrentX;
            
            if (diffX > 40 && targetGroup) {
                const msgId = targetGroup.getAttribute('data-id');
                const username = targetGroup.getAttribute('data-username') || 'User';
                
                // Trigger Reply
                document.getElementById('reply_to_id').value = msgId;
                document.getElementById('replyBannerUsername').textContent = username;
                
                const replyBanner = document.getElementById('replyBanner');
                replyBanner.classList.remove('hidden');
                
                const chatForm = document.getElementById('chatForm');
                chatForm.classList.remove('rounded-xl');
                chatForm.classList.add('rounded-b-xl', 'rounded-t-none');
                
                input.focus();
            }
            
            swipedElement.style.transition = 'transform 0.2s ease-out';
            swipedElement.style.transform = 'translateX(0)';
            swipedElement = null;
            targetGroup = null;
        });

        // Delete Options Logic (Long Press)
        let selectedMsgId = null;
        let pressTimer = null;
        let isLongPress = false;
        const smallDeleteMenu = document.getElementById('smallDeleteMenu');

        function startPress(e) {
            const swipeTarget = e.target.closest('.swipe-target');
            if (!swipeTarget) return;
            const isMe = swipeTarget.getAttribute('data-isme') === 'true';
            if (!isMe) return;

            isLongPress = false;
            pressTimer = setTimeout(() => {
                isLongPress = true;
                selectedMsgId = swipeTarget.getAttribute('data-id');
                
                // Show menu
                smallDeleteMenu.classList.remove('hidden');
                
                // Positioning
                const rect = swipeTarget.getBoundingClientRect();
                let top = rect.top - smallDeleteMenu.offsetHeight - 8;
                let left = rect.left;
                
                // Boundary checks
                if (top < 0) top = rect.bottom + 8;
                if (left + smallDeleteMenu.offsetWidth > window.innerWidth) left = window.innerWidth - smallDeleteMenu.offsetWidth - 10;
                
                smallDeleteMenu.style.top = top + 'px';
                smallDeleteMenu.style.left = left + 'px';
                
                setTimeout(() => {
                    smallDeleteMenu.classList.remove('opacity-0');
                }, 10);
                
                // Haptic feedback for mobile
                if (navigator.vibrate) navigator.vibrate(50);
            }, 1000); // 1 second
        }

        function cancelPress() {
            clearTimeout(pressTimer);
        }

        container.addEventListener('mousedown', startPress);
        container.addEventListener('touchstart', startPress, {passive: true});
        
        container.addEventListener('mouseup', cancelPress);
        container.addEventListener('mouseleave', cancelPress);
        container.addEventListener('touchend', cancelPress);
        container.addEventListener('touchmove', cancelPress, {passive: true});

        // Context menu close handling
        document.addEventListener('click', function(e) {
            if (isLongPress) {
                isLongPress = false; // Prevent immediate close on touch/click release
                return;
            }
            if (!smallDeleteMenu.classList.contains('hidden') && !smallDeleteMenu.contains(e.target)) {
                closeDeleteMenu();
            }
        });
        
        // Prevent default context menu on right click for messages
        container.addEventListener('contextmenu', function(e) {
            const swipeTarget = e.target.closest('.swipe-target');
            if (swipeTarget && swipeTarget.getAttribute('data-isme') === 'true') {
                e.preventDefault();
            }
        });

        function closeDeleteMenu() {
            smallDeleteMenu.classList.add('opacity-0');
            setTimeout(() => {
                smallDeleteMenu.classList.add('hidden');
                selectedMsgId = null;
            }, 200);
        }

        document.getElementById('smallDeleteSelfBtn').addEventListener('click', function() {
            if (!selectedMsgId) return;
            deleteMessage(selectedMsgId, 'self');
        });

        document.getElementById('smallDeleteAllBtn').addEventListener('click', function() {
            if (!selectedMsgId) return;
            deleteMessage(selectedMsgId, 'all');
        });

        function deleteMessage(msgId, type) {
            fetch('api_inbox.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'delete',
                    msg_id: msgId,
                    type: type
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    container.innerHTML = '<div class="text-center py-8"><h2 class="text-2xl font-bold text-white mb-2"><?php echo htmlspecialchars($active_user_info['username']); ?></h2></div>';
                    lastId = 0; 
                    fetchMessages();
                    closeDeleteMenu();
                } else {
                    alert(data.message);
                }
            });
        }

        document.getElementById('cancelReplyBtn').addEventListener('click', function() {
            document.getElementById('reply_to_id').value = '';
            document.getElementById('replyBanner').classList.add('hidden');
            
            const chatForm = document.getElementById('chatForm');
            chatForm.classList.remove('rounded-b-xl', 'rounded-t-none');
            chatForm.classList.add('rounded-xl');
        });

        // Upload & Emoji Logic
        const chatPlusBtn = document.getElementById('chatPlusBtn');
        const chatUploadDropdown = document.getElementById('chatUploadDropdown');
        const chatUploadPhotoOption = document.getElementById('chatUploadPhotoOption');
        const chatUploadFileOption = document.getElementById('chatUploadFileOption');
        const chatFileInput = document.getElementById('chat_image_input');
        const chatPreviewContainer = document.getElementById('chat_image_preview_container');
        const chatPreviewImg = document.getElementById('chat_image_preview');
        const removeChatImgBtn = document.getElementById('remove_chat_image_btn');
        const chatUploadWrapper = document.getElementById('chatUploadWrapper');
        
        chatPlusBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            chatUploadDropdown.classList.toggle('hidden');
        });

        document.addEventListener('click', function(e) {
            if (chatUploadWrapper && !chatUploadWrapper.contains(e.target) && chatUploadDropdown) {
                chatUploadDropdown.classList.add('hidden');
            }
        });

        chatUploadPhotoOption.addEventListener('click', function() {
            chatUploadDropdown.classList.add('hidden');
            chatFileInput.accept = 'image/*';
            chatFileInput.click();
        });

        chatUploadFileOption.addEventListener('click', function() {
            chatUploadDropdown.classList.add('hidden');
            chatFileInput.accept = '.pdf,.doc,.docx,.zip,.rar,.txt';
            chatFileInput.click();
        });

        chatFileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        chatPreviewImg.src = e.target.result;
                        chatPreviewImg.classList.remove('hidden');
                        document.getElementById('chat_file_preview_icon').classList.add('hidden');
                        chatPreviewContainer.classList.remove('hidden');
                        chatUploadWrapper.classList.add('hidden'); // Hide plus button when file is selected
                    }
                    reader.readAsDataURL(file);
                } else {
                    chatPreviewImg.classList.add('hidden');
                    const fileIcon = document.getElementById('chat_file_preview_icon');
                    fileIcon.classList.remove('hidden');
                    fileIcon.innerHTML = `<i class="fas fa-file-alt text-3xl mb-1 text-blue-400"></i><span class="text-[9px] leading-tight break-all px-2 text-center w-full max-h-8 overflow-hidden inline-block">${file.name}</span>`;
                    chatPreviewContainer.classList.remove('hidden');
                    chatUploadWrapper.classList.add('hidden');
                }
            }
        });

        removeChatImgBtn.addEventListener('click', function() {
            chatFileInput.value = '';
            chatPreviewImg.src = '';
            chatPreviewContainer.classList.add('hidden');
            chatUploadWrapper.classList.remove('hidden');
        });

        // Emoji Logic
        const emojiBtn = document.getElementById('emojiBtn');
        const emojiPickerContainer = document.getElementById('emojiPickerContainer');
        let isEmojiOpen = false;

        emojiBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (!isEmojiOpen) {
                emojiPickerContainer.classList.remove('hidden');
                setTimeout(() => emojiPickerContainer.classList.remove('opacity-0'), 10);
                isEmojiOpen = true;
            } else {
                closeEmojiPicker();
            }
        });

        document.addEventListener('click', function(e) {
            if (isEmojiOpen && !emojiPickerContainer.contains(e.target) && !emojiBtn.contains(e.target)) {
                closeEmojiPicker();
            }
        });

        function closeEmojiPicker() {
            emojiPickerContainer.classList.add('opacity-0');
            setTimeout(() => {
                emojiPickerContainer.classList.add('hidden');
                isEmojiOpen = false;
            }, 200);
        }

        document.querySelectorAll('.emoji-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const startPos = input.selectionStart;
                input.focus();
                input.selectionStart = startPos + emoji.length;
                input.selectionEnd = startPos + emoji.length;
                
                closeEmojiPicker();
            });
        });

        // Agora Call Logic
        let agoraClient = null;
        let localAudioTrack = null;
        let remoteAudioTrack = null;
        let activeChannelName = null;
        const AGORA_APP_ID = "a147703fefda42268a650b996af32dce";
        
        const callOverlay = document.getElementById('callOverlay');
        const startCallBtn = document.getElementById('startCallBtn');
        const endCallBtn = document.getElementById('endCallBtn');
        const callStatusText = document.getElementById('callStatusText');
        const callStatusSubtext = document.getElementById('callStatusSubtext');
        const callPulse = document.getElementById('callPulse');
        const speakerBtn = document.getElementById('speakerBtn');
        const muteMicBtn = document.getElementById('muteMicBtn');
        
        let isLoudspeaker = false;
        let isMicMuted = false;

        // Speaker Button Logic
        if (speakerBtn) {
            speakerBtn.addEventListener('click', () => {
                isLoudspeaker = !isLoudspeaker;
                if (isLoudspeaker) {
                    speakerBtn.classList.replace('bg-transparent', 'bg-white/20');
                    speakerBtn.classList.replace('text-[#8696a0]', 'text-white');
                } else {
                    speakerBtn.classList.replace('bg-white/20', 'bg-transparent');
                    speakerBtn.classList.replace('text-white', 'text-[#8696a0]');
                }
            });
        }

        // Mute Microphone Logic
        if (muteMicBtn) {
            muteMicBtn.addEventListener('click', async () => {
                if (!localAudioTrack) return;
                isMicMuted = !isMicMuted;
                await localAudioTrack.setMuted(isMicMuted);
                
                if (isMicMuted) {
                    muteMicBtn.classList.replace('bg-transparent', 'bg-white/20');
                    muteMicBtn.classList.replace('text-[#8696a0]', 'text-white');
                    muteMicBtn.innerHTML = '<i class="fas fa-microphone-slash text-xl text-[#f15c6d]"></i>';
                } else {
                    muteMicBtn.classList.replace('bg-white/20', 'bg-transparent');
                    muteMicBtn.classList.replace('text-white', 'text-[#8696a0]');
                    muteMicBtn.innerHTML = '<i class="fas fa-microphone text-xl"></i>';
                }
            });
        }

        async function cleanupCall() {
            if (activeChannelName) {
                const formData = new FormData();
                formData.append('action', 'end_call');
                formData.append('channel_name', activeChannelName);
                fetch('api_inbox.php', { method: 'POST', body: formData });
                activeChannelName = null;
            }

            if (localAudioTrack) {
                localAudioTrack.stop();
                localAudioTrack.close();
                localAudioTrack = null;
            }
            if (agoraClient) {
                await agoraClient.leave();
                agoraClient = null;
            }
            
            isLoudspeaker = false;
            if (speakerBtn) {
                speakerBtn.classList.remove('bg-white/20', 'text-white');
                speakerBtn.classList.add('bg-transparent', 'text-[#8696a0]');
            }
            
            isMicMuted = false;
            if (muteMicBtn) {
                muteMicBtn.classList.remove('bg-white/20', 'text-white');
                muteMicBtn.classList.add('bg-transparent', 'text-[#8696a0]');
                muteMicBtn.innerHTML = '<i class="fas fa-microphone text-xl"></i>';
            }
            
            callOverlay.classList.add('hidden');
            callPulse.classList.add('hidden');
            document.getElementById('callPulseInner').classList.add('hidden');
        }

        if (endCallBtn) endCallBtn.addEventListener('click', cleanupCall);

        async function initializeAgoraCall(channelName) {
            activeChannelName = channelName;
            callOverlay.classList.remove('hidden');
            callStatusText.textContent = "Menyambungkan...";
            if (callStatusSubtext) callStatusSubtext.textContent = "Membuat koneksi ke server Agora";
            if (callStatusSubtext) callStatusSubtext.classList.remove('hidden');
            
            callPulse.classList.remove('hidden');
            document.getElementById('callPulseInner').classList.remove('hidden');
            
            agoraClient = AgoraRTC.createClient({ mode: "rtc", codec: "vp8" });
            
            agoraClient.on("user-published", async (user, mediaType) => {
                await agoraClient.subscribe(user, mediaType);
                if (mediaType === "audio") {
                    callStatusText.textContent = "Tersambung";
                    if (callStatusSubtext) callStatusSubtext.textContent = "Panggilan sedang berlangsung (Lancar via Agora)";
                    
                    callPulse.classList.add('hidden');
                    document.getElementById('callPulseInner').classList.add('hidden');
                    
                    remoteAudioTrack = user.audioTrack;
                    remoteAudioTrack.play();
                }
            });
            
            agoraClient.on("user-unpublished", user => {
                callStatusText.textContent = "Koneksi Terputus";
                if (callStatusSubtext) callStatusSubtext.textContent = "Lawan bicara meninggalkan panggilan.";
                callPulse.classList.add('hidden');
                document.getElementById('callPulseInner').classList.add('hidden');
            });
            
            agoraClient.on("connection-state-change", (curState, revState, reason) => {
                if (curState === "DISCONNECTED") {
                    // Do nothing, just wait for reconnect or drop
                } else if (curState === "RECONNECTING") {
                    callStatusText.textContent = "Menyambung Ulang...";
                    if (callStatusSubtext) callStatusSubtext.textContent = "Koneksi tidak stabil, memulihkan otomatis...";
                    callPulse.classList.remove('hidden');
                    document.getElementById('callPulseInner').classList.remove('hidden');
                }
            });

            try {
                await agoraClient.join(AGORA_APP_ID, channelName, null, null);
                localAudioTrack = await AgoraRTC.createMicrophoneAudioTrack();
                await agoraClient.publish([localAudioTrack]);
                return true;
            } catch (e) {
                console.error("Agora join failed", e);
                callStatusText.textContent = "Koneksi Gagal";
                let errorMsg = e.message ? e.message : "Gagal menyambung ke server Agora";
                if (errorMsg.includes('NotAllowedError') || errorMsg.includes('Permission')) {
                    errorMsg = "Akses Mikrofon Ditolak! Harap izinkan mikrofon di browser.";
                } else if (errorMsg.includes('DYNAMIC_KEY_TIMEOUT') || errorMsg.includes('token') || errorMsg.includes('110')) {
                    errorMsg = "App ID salah konfigurasi (Terpasang Secure Mode). Buat proyek 'Testing Mode' baru.";
                }
                if (callStatusSubtext) callStatusSubtext.textContent = errorMsg;
                callPulse.classList.add('hidden');
                document.getElementById('callPulseInner').classList.add('hidden');
                return false;
            }
        }

        if (startCallBtn) {
            startCallBtn.addEventListener('click', async function() {
                const channelName = "call_" + Math.random().toString(36).substring(2, 10);
                const success = await initializeAgoraCall(channelName);
                if (success) {
                    callStatusText.textContent = "Berdering...";
                    if (callStatusSubtext) callStatusSubtext.textContent = "Menunggu lawan bicara bergabung";
                    
                    const formData = new FormData();
                    formData.append('action', 'send');
                    formData.append('receiver_id', activeUserId);
                    formData.append('message', '[AGORACALL:' + channelName + ']');
                    
                    fetch('api_inbox.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') fetchMessages();
                        });
                }
            });
        }

        function joinAgoraCall(channelName) {
            initializeAgoraCall(channelName).then(success => {
                if (success) {
                    callStatusText.textContent = "Tersambung";
                    if (callStatusSubtext) callStatusSubtext.textContent = "Menunggu suara lawan bicara...";
                }
            });
        }

        // Delegate click for dynamically rendered Join buttons
        container.addEventListener('click', function(e) {
            const btn = e.target.closest('.join-call-btn');
            if (btn) {
                const channelName = btn.getAttribute('data-peer');
                if (channelName) {
                    joinAgoraCall(channelName);
                }
            }
        });

        // Initial fetch
        fetchMessages();
        
        // Poll for new messages every 10 seconds to bypass free hosting limits
        const pollInterval = setInterval(fetchMessages, 10000);
        
        // Stop polling when page is hidden to save resources
        document.addEventListener("visibilitychange", function() {
            if (document.hidden) {
                clearInterval(pollInterval);
            } else {
                fetchMessages();
                setInterval(fetchMessages, 10000);
            }
        });
    }

})();
</script>
<script>
// New Chat Modal Logic - GLOBAL SCOPE
(function() {
    const newChatBtn = document.getElementById('newChatBtn');
    const newChatModal = document.getElementById('newChatModal');
    const closeNewChatBtn = document.getElementById('closeNewChatBtn');
    const searchUserInput = document.getElementById('searchUserInput');
    const userListContainer = document.getElementById('userListContainer');
    const modalContent = newChatModal ? newChatModal.querySelector('div.transform') : null;

    function openNewChatModal() {
        if (!newChatModal) return;
        newChatModal.classList.remove('hidden');
        newChatModal.style.display = 'flex'; // Force flex
        
        // Trigger reflow
        void newChatModal.offsetWidth;
        newChatModal.classList.remove('opacity-0');
        if (modalContent) modalContent.classList.remove('scale-95');
        
        if (userListContainer) {
            userListContainer.innerHTML = `
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-search text-3xl mb-3 text-indigo-500"></i>
                    <p class="text-sm">Ketik username untuk mencari pengguna</p>
                </div>
            `;
        }
        if (searchUserInput) {
            searchUserInput.value = '';
            searchUserInput.focus();
        }
    }

    function closeNewChatModal() {
        if (!newChatModal) return;
        newChatModal.classList.add('opacity-0');
        if (modalContent) modalContent.classList.add('scale-95');
        setTimeout(() => {
            newChatModal.classList.add('hidden');
            newChatModal.style.display = '';
        }, 300);
    }

    if (newChatBtn) {
        newChatBtn.onclick = function(e) {
            e.preventDefault();
            openNewChatModal();
        };
    }
    
    if (closeNewChatBtn) {
        closeNewChatBtn.onclick = function(e) {
            e.preventDefault();
            closeNewChatModal();
        };
    }
    
    if (newChatModal) {
        newChatModal.onclick = function(e) {
            if (e.target === newChatModal) closeNewChatModal();
        };
    }

    let searchUserTimeout = null;
    if (searchUserInput) {
        searchUserInput.addEventListener('input', (e) => {
            clearTimeout(searchUserTimeout);
            const query = e.target.value.trim();
            
            if (query.length === 0) {
                userListContainer.innerHTML = `
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-search text-3xl mb-3 text-indigo-500"></i>
                        <p class="text-sm">Ketik username untuk mencari pengguna</p>
                    </div>
                `;
                return;
            }

            userListContainer.innerHTML = `
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-spinner fa-spin text-3xl mb-3 text-indigo-500"></i>
                    <p class="text-sm">Mencari...</p>
                </div>
            `;
            searchUserTimeout = setTimeout(() => {
                fetchUsers(query);
            }, 500);
        });
    }

    function fetchUsers(searchQuery) {
        if (!userListContainer) return;
        fetch(`api_inbox.php?action=get_users&search=${encodeURIComponent(searchQuery)}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    userListContainer.innerHTML = '';
                    if (data.users.length === 0) {
                        userListContainer.innerHTML = `
                            <div class="text-center text-gray-500 py-8">
                                <div class="w-16 h-16 bg-[#1e1f22] rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-user-slash text-2xl text-gray-600"></i>
                                </div>
                                <p class="text-sm">Tidak ada pengguna ditemukan.</p>
                            </div>
                        `;
                        return;
                    }
                    data.users.forEach(u => {
                        let avatarHtml = u.avatar ? `<img src="uploads/avatars/${u.avatar}" class="w-full h-full object-cover">` : u.username.charAt(0).toUpperCase();
                        userListContainer.innerHTML += `
                            <a href="inbox.php?user_id=${u.id}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-[#383a40] transition-all border border-transparent hover:border-[#1e1f22] group">
                                <div class="w-12 h-12 rounded-full bg-indigo-500/20 text-indigo-400 flex-shrink-0 overflow-hidden flex items-center justify-center font-bold text-lg">
                                    ${avatarHtml}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-bold text-gray-200 truncate group-hover:text-indigo-400 transition-colors">${u.username}</h4>
                                    <p class="text-xs text-gray-400">Ketuk untuk mulai mengobrol</p>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-[#1e1f22] flex items-center justify-center text-gray-500 group-hover:text-indigo-400 transition-colors">
                                    <i class="fas fa-chevron-right text-xs"></i>
                                </div>
                            </a>
                        `;
                    });
                }
            })
            .catch(err => {
                userListContainer.innerHTML = `
                    <div class="text-center text-red-400 py-8">
                        <p class="text-sm">Gagal memuat data.</p>
                    </div>
                `;
            });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeNewChatModal();
        }
    });
})();
</script>

<?php require_once 'footer.php'; ?>

