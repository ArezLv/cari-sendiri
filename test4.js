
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
})();

