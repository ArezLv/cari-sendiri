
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

