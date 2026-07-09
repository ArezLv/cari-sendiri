        </div> <!-- End max-w-6xl -->
    </main> <!-- End Main -->

    <script>
        // Toggle Mobile Menu
        const mobileBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        if (mobileBtn && mobileMenu) {
            mobileBtn.addEventListener('click', () => {
                // Toggle visibility
                mobileMenu.classList.toggle('hidden');
                
                // Toggle Icon
                const icon = mobileBtn.querySelector('i');
                if (mobileMenu.classList.contains('hidden')) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                } else {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                }
            });
        }

        // Global ESC key navigation (Discord-like behavior)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                const globalModal = document.getElementById('globalImageModal');
                if (globalModal && !globalModal.classList.contains('hidden')) {
                    return; // Let the modal's own ESC listener handle it
                }
                
                const activeEl = document.activeElement;
                // If typing, first ESC just removes focus. Second ESC goes back.
                if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA')) {
                    activeEl.blur();
                } else {
                    // Navigate back to the previous page
                    window.history.back();
                }
            }
        });
    </script>

    <!-- Global Image Preview Modal -->
    <div id="globalImageModal" class="fixed inset-0 z-[99999] bg-black/95 hidden flex-col items-center justify-center p-4 opacity-0 transition-opacity duration-300">
        <div class="absolute top-4 right-4 md:top-6 md:right-8 z-[100000] flex gap-2 md:gap-4">
            <button id="globalZoomInBtn" class="text-gray-400 hover:text-white transition-colors bg-gray-800/50 p-2 rounded-full w-10 h-10 flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-search-plus text-xl"></i>
            </button>
            <button id="globalZoomOutBtn" class="text-gray-400 hover:text-white transition-colors bg-gray-800/50 p-2 rounded-full w-10 h-10 flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-search-minus text-xl"></i>
            </button>
            <a id="globalDownloadBtn" href="#" download class="text-gray-400 hover:text-white transition-colors bg-gray-800/50 p-2 rounded-full w-10 h-10 flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-download"></i>
            </a>
            <button id="globalCloseModalBtn" class="text-gray-400 hover:text-white transition-colors bg-gray-800/50 p-2 rounded-full w-10 h-10 flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="w-full h-full flex items-center justify-center overflow-auto cursor-grab active:cursor-grabbing" id="globalImageContainer">
            <img id="globalImage" src="" class="max-w-full max-h-[90vh] object-contain transition-transform duration-200 shadow-2xl" alt="Full Screen Preview" style="transform: scale(0.95);">
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const globalModal = document.getElementById('globalImageModal');
        const globalImage = document.getElementById('globalImage');
        const globalContainer = document.getElementById('globalImageContainer');
        const globalCloseBtn = document.getElementById('globalCloseModalBtn');
        const globalDownloadBtn = document.getElementById('globalDownloadBtn');
        const globalZoomIn = document.getElementById('globalZoomInBtn');
        const globalZoomOut = document.getElementById('globalZoomOutBtn');
        
        let currentScale = 1;
        let isDragging = false;
        let startX, startY, translateX = 0, translateY = 0;

        function applyTransform() {
            if(globalImage) globalImage.style.transform = `translate(${translateX}px, ${translateY}px) scale(${currentScale})`;
        }

        function openGlobalModal(src) {
            if(!globalModal || !globalImage) return;
            globalImage.src = src;
            if(globalDownloadBtn) globalDownloadBtn.href = src; 
            
            globalModal.classList.remove('hidden');
            globalModal.style.display = 'flex';
            void globalModal.offsetWidth; // trigger reflow
            globalModal.classList.remove('opacity-0');
            
            currentScale = 1;
            translateX = 0;
            translateY = 0;
            applyTransform();
            
            document.body.style.overflow = 'hidden'; 
        }

        function closeGlobalModal() {
            if(!globalModal) return;
            globalModal.classList.add('opacity-0');
            currentScale = 0.95;
            applyTransform();
            document.body.style.overflow = '';
            setTimeout(() => {
                globalModal.classList.add('hidden');
                globalModal.style.display = '';
                if(globalImage) globalImage.src = '';
            }, 300);
        }

        if (globalZoomIn) {
            globalZoomIn.addEventListener('click', function(e) {
                e.stopPropagation();
                currentScale += 0.25;
                if (currentScale > 5) currentScale = 5;
                applyTransform();
            });
        }

        if (globalZoomOut) {
            globalZoomOut.addEventListener('click', function(e) {
                e.stopPropagation();
                currentScale -= 0.25;
                if (currentScale < 0.25) currentScale = 0.25;
                applyTransform();
            });
        }
        
        // Wheel zoom
        if (globalModal) {
            globalModal.addEventListener('wheel', function(e) {
                if (!globalModal.classList.contains('hidden')) {
                    e.preventDefault();
                    if (e.deltaY < 0) {
                        currentScale += 0.1;
                        if (currentScale > 5) currentScale = 5;
                    } else {
                        currentScale -= 0.1;
                        if (currentScale < 0.25) currentScale = 0.25;
                    }
                    applyTransform();
                }
            }, { passive: false });
        }

        if (globalContainer) {
            globalContainer.addEventListener('mousedown', function(e) {
                if (e.target === globalImage) {
                    isDragging = true;
                    startX = e.clientX - translateX;
                    startY = e.clientY - translateY;
                    globalImage.style.transition = 'none'; 
                }
            });

            window.addEventListener('mousemove', function(e) {
                if (!isDragging) return;
                translateX = e.clientX - startX;
                translateY = e.clientY - startY;
                applyTransform();
            });

            window.addEventListener('mouseup', function() {
                if (isDragging) {
                    isDragging = false;
                    globalImage.style.transition = 'transform 0.2s'; 
                }
            });
        }

        document.addEventListener('click', function(e) {
            if (!e.target) return;
            
            // Allow any element with previewable-img to open the modal globally
            const imgTarget = e.target.closest ? e.target.closest('.previewable-img') : null;
            
            if (imgTarget && imgTarget.tagName === 'IMG') {
                e.preventDefault();
                e.stopPropagation();
                openGlobalModal(imgTarget.src);
            } else if (globalModal && !globalModal.classList.contains('hidden')) {
                if (e.target === globalModal || e.target === globalCloseBtn || (globalCloseBtn && globalCloseBtn.contains(e.target)) || e.target === globalContainer) {
                    closeGlobalModal();
                }
            }
        });

        document.addEventListener('keydown', function(e) {
            if ((e.key === 'Escape' || e.keyCode === 27) && globalModal && !globalModal.classList.contains('hidden')) {
                e.stopPropagation();
                closeGlobalModal();
            }
        });
    });
    </script>
</body>
</html>
