<?php
require_once 'auth.php';
require_once 'config.php';
require_once 'header.php';
$selectedType = $_GET['type'] ?? 'lost'; // Default ke lost jika kosong
?>

<div class="max-w-2xl mx-auto bg-slate-800 rounded-3xl shadow-xl border border-slate-700 overflow-hidden mt-6 mb-12 relative">
    <!-- Header Form -->
    <div class="<?php echo $selectedType === 'lost' ? 'bg-red-600' : 'bg-emerald-600'; ?> px-6 py-8 md:px-10 text-white transition-colors relative">
        <div class="relative z-10">
            <h1 class="text-2xl md:text-3xl font-extrabold mb-2 flex items-center gap-3">
                <i class="<?php echo $selectedType === 'lost' ? 'fas fa-search' : 'fas fa-hand-holding-heart'; ?>"></i>
                <?php echo $selectedType === 'lost' ? 'Lapor Kehilangan' : 'Lapor Penemuan'; ?>
            </h1>
            <p class="text-white/80 text-sm md:text-base font-medium leading-relaxed">
                <?php echo $selectedType === 'lost' ? 'Mohon isi detail barang yang hilang seakurat mungkin agar mudah dikenali.' : 'Mohon isi detail barang yang Anda temukan seakurat mungkin agar pemilik dapat menemukannya.'; ?>
            </p>
        </div>
    </div>

    <!-- Form Body -->
    <form action="process_add.php" method="POST" enctype="multipart/form-data" class="p-6 md:p-8">
        
        <!-- Mock User ID -->
        <input type="hidden" name="user_id" value="1">
        
        <!-- Hidden Type -->
        <input type="hidden" name="type" value="<?php echo htmlspecialchars($selectedType); ?>">

        <div class="space-y-5">

            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-bold text-gray-300 mb-2">Nama Barang <span class="text-red-500">*</span></label>
                <input type="text" id="title" name="title" required placeholder="Contoh: Dompet Kulit Warna Coklat" 
                       class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all font-medium placeholder-slate-500 shadow-inner">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Category -->
                <div>
                    <label for="category_id" class="block text-sm font-bold text-gray-300 mb-2">Kategori <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select id="category_id" name="category_id" required 
                                class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 appearance-none focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all font-medium cursor-pointer shadow-inner">
                            <option value="" disabled selected>Pilih Kategori</option>
                            <option value="1">Elektronik & Gadget</option>
                            <option value="2">Dompet, Tas & Koper</option>
                            <option value="3">Dokumen Penting (KTP, SIM)</option>
                            <option value="4">Kunci & Kendaraan</option>
                            <option value="5">Pakaian & Aksesoris</option>
                            <option value="6">Lainnya</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                            <i class="fas fa-chevron-down text-sm"></i>
                        </div>
                    </div>
                </div>

                <!-- Location -->
                <div>
                    <label for="location" class="block text-sm font-bold text-gray-300 mb-2">Lokasi Kejadian <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <input type="text" id="location" name="location" required placeholder="Tulis lokasi spesifik" 
                               class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all font-medium placeholder-slate-500 shadow-inner">
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-bold text-gray-300 mb-2">Deskripsi Tambahan <span class="text-red-500">*</span></label>
                <textarea id="description" name="description" rows="4" required placeholder="Sebutkan ciri-ciri khusus (merek, warna, dsb)..." 
                          class="w-full bg-slate-900 border border-slate-700 text-white rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all resize-none font-medium leading-relaxed placeholder-slate-500 shadow-inner"></textarea>
            </div>

            <!-- Image Upload -->
            <div>
                <label class="block text-sm font-bold text-gray-300 mb-2">Foto Barang</label>
                
                <div class="flex flex-wrap gap-4 items-start mt-1">
                    <!-- The Trigger Button (Logo Plus) -->
                    <div class="relative inline-block" id="uploadWrapper">
                        <button type="button" id="plusBtn" class="w-24 h-24 bg-slate-900 border-2 border-dashed border-slate-600 rounded-xl flex items-center justify-center text-slate-500 hover:text-white hover:border-gray-400 hover:bg-slate-800 transition-all duration-300 focus:outline-none group shadow-inner">
                            <i class="fas fa-plus text-2xl group-hover:scale-110 transition-transform"></i>
                        </button>
                        
                        <!-- The Dropdown Option -->
                        <div id="uploadDropdown" class="hidden absolute top-full mt-2 left-0 w-44 bg-slate-800 border border-slate-600 rounded-xl shadow-xl z-10 overflow-hidden">
                            <button type="button" id="uploadFileOption" class="w-full text-left px-4 py-3 text-sm font-bold text-gray-300 hover:bg-slate-700 hover:text-white transition-colors flex items-center gap-2">
                                <i class="fas fa-image text-primary"></i> Upload Foto
                            </button>
                        </div>
                    </div>

                    <!-- Hidden Input File -->
                    <input type="file" id="imageInput" name="image" accept="image/*" class="hidden">
                    
                    <!-- Image Preview Area -->
                    <div id="imagePreview" class="hidden relative w-32 h-32 rounded-xl overflow-hidden border border-slate-600 shadow-md group">
                        <img id="previewImg" src="" alt="Preview" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center backdrop-blur-[1px]">
                            <button type="button" id="removeImgBtn" class="w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center text-sm hover:bg-red-600 transition-transform hover:scale-110 shadow-lg">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Action Buttons -->
        <div class="mt-10 border-t border-slate-700/50 pt-6 flex flex-col md:flex-row items-center justify-end gap-3">
            <a href="index.php" class="w-full md:w-auto px-6 py-3 rounded-xl font-bold text-gray-400 hover:bg-slate-700 hover:text-white transition-colors text-center">Batal</a>
            <button type="submit" class="w-full md:w-auto bg-primary hover:bg-emerald-600 text-white px-8 py-3 rounded-xl font-bold shadow-lg shadow-primary/20 hover:shadow-primary/40 hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-paper-plane"></i> Kirim Laporan
            </button>
        </div>

    </form>
</div>

<?php require_once 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const plusBtn = document.getElementById('plusBtn');
    const uploadDropdown = document.getElementById('uploadDropdown');
    const uploadFileOption = document.getElementById('uploadFileOption');
    const imageInput = document.getElementById('imageInput');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    const removeImgBtn = document.getElementById('removeImgBtn');
    const uploadWrapper = document.getElementById('uploadWrapper');

    // Toggle dropdown when plus is clicked
    if(plusBtn) {
        plusBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            uploadDropdown.classList.toggle('hidden');
        });
    }

    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (uploadWrapper && !uploadWrapper.contains(e.target) && uploadDropdown) {
            uploadDropdown.classList.add('hidden');
        }
    });

    // Open file manager when "Upload File" is clicked
    if(uploadFileOption) {
        uploadFileOption.addEventListener('click', function() {
            uploadDropdown.classList.add('hidden');
            imageInput.click();
        });
    }

    // Handle file selection and show preview
    if(imageInput) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.classList.remove('hidden');
                    plusBtn.classList.add('hidden'); // Hide the plus button when image is selected
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // Remove image
    if(removeImgBtn) {
        removeImgBtn.addEventListener('click', function() {
            imageInput.value = '';
            previewImg.src = '';
            imagePreview.classList.add('hidden');
            plusBtn.classList.remove('hidden'); // Show the plus button again
        });
    }
});
</script>
