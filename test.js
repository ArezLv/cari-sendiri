
document.addEventListener('DOMContentLoaded', function() {
    const activeUserId = 1;
    const currentUserId = 1;
    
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
                ? `1`
                : (userAvatar ? `<img src="uploads/avatars/${userAvatar}" class="w-full h-full object-cover">` : username.charAt(0));
            
            const senderName = isMe ? '1' : username;
            const timeOnly = msg.time_formatted.slice(-5);
            
            let msgContentHtml = '';
            if (msg.is_deleted) {
                msgContentHtml = `<div class="text-gray-500 italic text-[15px] leading-[22px] select-none py-0.5">pesan terhapus</div>`;
            } else if (msg.message && msg.message.startsWith('[AGORACALL:')) {
                const peerId = msg.message.replace('[AGORACALL:', '').replace(']', '');
                msgContentHtml = `
                <div class="swipe-target bg-[#2b2d31] border border-[#1e1f22] p-4 rounded-xl mt-1 select-none w-64 max-w-full" data-id="${msg.id}" data-isme="${isMe}">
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
                </div>`;
            } else if (msg.message === '[CALL_ENDED]') {
                msgContentHtml = `
                <div class="swipe-target bg-[#2b2d31] border border-[#1e1f22] p-4 rounded-xl mt-1 select-none w-64 max-w-full opacity-60" data-id="${msg.id}" data-isme="${isMe}">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-red-500/10 flex items-center justify-center">
                            <i class="fas fa-phone-slash text-red-500 text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-white font-bold text-sm">Panggilan Berakhir</h4>
                            <p class="text-xs text-gray-400">Panggilan telah ditutup</p>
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
                        <div class="mt-2 rounded-lg overflow-hidden max-w-sm md:max-w-md">
                            <img src="uploads/chat/${msg.attachment}" class="w-auto max-h-80 object-cover hover:opacity-90 transition-opacity duration-300 cursor-pointer previewable-img rounded-lg">
                        </div>`;
                    } else {
                        attachmentHtml = `
                        <a href="uploads/chat/${msg.attachment}" target="_blank" class="mt-2 inline-flex items-center gap-3 bg-[#2b2d31] p-3 rounded-lg border border-[#1e1f22] hover:bg-[#383a40] transition-colors max-w-full overflow-hidden">
                            <i class="fas fa-file-alt text-2xl text-blue-400 flex-shrink-0"></i>
                            <span class="text-sm text-gray-200 truncate font-medium">${msg.attachment}</span>
                        </a>`;
                    }
                }
                msgContentHtml = `<div class="swipe-target text-gray-300 text-[16px] leading-[22px] whitespace-pre-wrap select-text" data-id="${msg.id}" data-isme="${isMe}">${msg.message}</div>${attachmentHtml}`;
            }
            
            let html = '';
            if (!isGrouped) {
                html = `
                <div class="flex gap-4 hover:bg-[#2b2d31] py-[2px] px-4 -mx-4 rounded transition-colors group mt-[17px] relative" data-id="${msg.id}" data-username="${senderName}">
                    <div class="w-10 h-10 rounded-full bg-slate-700 flex-shrink-0 overflow-hidden flex items-center justify-center text-white font-bold uppercase mt-0.5 cursor-pointer relative z-10">
                        ${avatarHtml}
                    </div>
                    <div class="flex-1 min-w-0">
                        ${replyHtml}
                        <div class="flex items-baseline gap-2 leading-none mb-1">
                            <span class="font-bold text-white text-[16px] hover:underline cursor-pointer">${senderName}</span>
                            <span class="text-xs text-gray-400 font-medium ml-1">${msg.time_formatted}</span>
                        </div>
                        ${msgContentHtml}
                    </div>
                </div>`;
            } else {
                html = `
                <div class="flex gap-4 hover:bg-[#2b2d31] py-[2px] px-4 -mx-4 rounded transition-colors group mt-0 relative" data-id="${msg.id}" data-username="${senderName}">
                    <div class="w-10 flex-shrink-0 flex items-start justify-center opacity-0 group-hover:opacity-100 transition-opacity text-[#b5bac1] text-[11px] select-none font-medium cursor-default pt-[3px]">
                        ${timeOnly}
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
                    container.innerHTML = '<div class="text-center py-8"><h2 class="text-2xl font-bold text-white mb-2">1</h2></div>';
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
                    speakerBtn.classList.replace('bg-[#2b2d31]', 'bg-indigo-500');
                    speakerBtn.classList.replace('text-gray-300', 'text-white');
                } else {
                    speakerBtn.classList.replace('bg-indigo-500', 'bg-[#2b2d31]');
                    speakerBtn.classList.replace('text-white', 'text-gray-300');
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
                    muteMicBtn.classList.replace('bg-[#2b2d31]', 'bg-slate-600');
                    muteMicBtn.innerHTML = '<i class="fas fa-microphone-slash text-xl text-red-400"></i>';
                } else {
                    muteMicBtn.classList.replace('bg-slate-600', 'bg-[#2b2d31]');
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
                speakerBtn.classList.remove('bg-indigo-500', 'text-white');
                speakerBtn.classList.add('bg-[#2b2d31]', 'text-gray-300');
            }
            
            isMicMuted = false;
            if (muteMicBtn) {
                muteMicBtn.classList.remove('bg-slate-600');
                muteMicBtn.classList.add('bg-[#2b2d31]');
                muteMicBtn.innerHTML = '<i class="fas fa-microphone text-xl"></i>';
            }
            
            callOverlay.classList.add('hidden');
            callPulse.classList.add('animate-pulse', 'bg-emerald-500/20', 'text-emerald-500', 'border-emerald-500/30');
            callPulse.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-500');
            callPulse.classList.remove('bg-red-500', 'border-red-500');
            callPulse.classList.remove('bg-amber-500', 'border-amber-500');
        }

        if (endCallBtn) endCallBtn.addEventListener('click', cleanupCall);

        async function initializeAgoraCall(channelName) {
            activeChannelName = channelName;
            callOverlay.classList.remove('hidden');
            callStatusText.textContent = "Menyambungkan...";
            callStatusSubtext.textContent = "Membuat koneksi ke server Agora";
            
            agoraClient = AgoraRTC.createClient({ mode: "rtc", codec: "vp8" });
            
            agoraClient.on("user-published", async (user, mediaType) => {
                await agoraClient.subscribe(user, mediaType);
                if (mediaType === "audio") {
                    callStatusText.textContent = "Tersambung";
                    callStatusSubtext.textContent = "Panggilan sedang berlangsung (Lancar via Agora)";
                    
                    callPulse.classList.remove('animate-pulse', 'bg-emerald-500/20', 'text-emerald-500', 'border-emerald-500/30');
                    callPulse.classList.add('bg-emerald-500', 'text-white', 'border-emerald-500');
                    
                    remoteAudioTrack = user.audioTrack;
                    remoteAudioTrack.play();
                }
            });
            
            agoraClient.on("user-unpublished", user => {
                callStatusText.textContent = "Koneksi Terputus";
                callStatusSubtext.textContent = "Lawan bicara meninggalkan panggilan.";
                callPulse.classList.replace('bg-emerald-500', 'bg-red-500');
                callPulse.classList.replace('border-emerald-500', 'border-red-500');
                callPulse.classList.remove('animate-pulse');
            });
            
            agoraClient.on("connection-state-change", (curState, revState, reason) => {
                if (curState === "DISCONNECTED") {
                    callPulse.classList.replace('bg-emerald-500', 'bg-red-500');
                    callPulse.classList.replace('border-emerald-500', 'border-red-500');
                } else if (curState === "RECONNECTING") {
                    callStatusText.textContent = "Menyambung Ulang...";
                    callStatusSubtext.textContent = "Koneksi tidak stabil, memulihkan otomatis...";
                    callPulse.classList.add('animate-pulse');
                    callPulse.classList.replace('bg-emerald-500', 'bg-amber-500');
                    callPulse.classList.replace('border-emerald-500', 'border-amber-500');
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
                callStatusSubtext.textContent = errorMsg;
                callPulse.classList.replace('bg-emerald-500', 'bg-red-500');
                callPulse.classList.replace('border-emerald-500', 'border-red-500');
                callPulse.classList.remove('animate-pulse');
                return false;
            }
        }

        if (startCallBtn) {
            startCallBtn.addEventListener('click', async function() {
                const channelName = "call_" + Math.random().toString(36).substring(2, 10);
                const success = await initializeAgoraCall(channelName);
                if (success) {
                    callStatusText.textContent = "Berdering...";
                    callStatusSubtext.textContent = "Menunggu lawan bicara bergabung";
                    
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
                    callStatusSubtext.textContent = "Menunggu suara lawan bicara...";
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

    // New Chat Modal Logic
        const newChatBtn = document.getElementById('newChatBtn');
        const newChatModal = document.getElementById('newChatModal');
        const closeNewChatBtn = document.getElementById('closeNewChatBtn');
        const searchUserInput = document.getElementById('searchUserInput');
        const userListContainer = document.getElementById('userListContainer');
        const modalContent = newChatModal ? newChatModal.querySelector('div.transform') : null;

        function openNewChatModal() {
            if (!newChatModal) return;
            newChatModal.classList.remove('hidden');
            // Trigger reflow
            void newChatModal.offsetWidth;
            newChatModal.classList.remove('opacity-0');
            modalContent.classList.remove('scale-95');
            userListContainer.innerHTML = `
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-search text-3xl mb-3 text-indigo-500"></i>
                    <p class="text-sm">Ketik username untuk mencari pengguna</p>
                </div>
            `;
            searchUserInput.value = '';
            searchUserInput.focus();
        }

        function closeNewChatModal() {
            if (!newChatModal) return;
            newChatModal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            setTimeout(() => {
                newChatModal.classList.add('hidden');
            }, 300);
        }

        if (newChatBtn) newChatBtn.addEventListener('click', openNewChatModal);
        if (closeNewChatBtn) closeNewChatBtn.addEventListener('click', closeNewChatModal);
        
        if (newChatModal) {
            newChatModal.addEventListener('click', (e) => {
                if (e.target === newChatModal) closeNewChatModal();
            });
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
})();


