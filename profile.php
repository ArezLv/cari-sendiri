<?php
require_once 'auth.php';
require_once 'config.php';

$user_id = $_SESSION['user_id'];
$message = '';

// Ambil data user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['cropped_image'])) {
        $base64_string = $_POST['cropped_image'];
        $uploadFileDir = './uploads/avatars/';
        
        // Memisahkan data base64
        list($type, $data) = explode(';', $base64_string);
        list(, $data)      = explode(',', $data);
        $data = base64_decode($data);
        
        $fileExt = 'jpg'; // Memaksa format JPG dari canvas
        $newFileName = md5(time() . $user['username']) . '.' . $fileExt;
        $dest_path = $uploadFileDir . $newFileName;
        
        if (file_put_contents($dest_path, $data)) {
            // Hapus foto lama jika ada
            if ($user['avatar'] && file_exists($uploadFileDir . $user['avatar'])) {
                unlink($uploadFileDir . $user['avatar']);
            }
            
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->execute([$newFileName, $user_id]);
            
            // Update array $user untuk tampilan
            $user['avatar'] = $newFileName;
            $message = '<div class="bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 p-3 rounded-xl mb-4 text-sm text-center">Foto profil berhasil diperbarui!</div>';
        } else {
            $message = '<div class="bg-red-500/10 text-red-500 border border-red-500/20 p-3 rounded-xl mb-4 text-sm text-center">Terjadi kesalahan saat menyimpan foto.</div>';
        }
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['avatar']['tmp_name'];
        $fileName = $_FILES['avatar']['name'];
        $fileSize = $_FILES['avatar']['size'];
        
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (in_array($fileExt, $allowedExts) && $fileSize < 2000000) { // Max 2MB
            $newFileName = md5(time() . $fileName) . '.' . $fileExt;
            $uploadFileDir = './uploads/avatars/';
            $dest_path = $uploadFileDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                // Hapus foto lama jika ada
                if ($user['avatar'] && file_exists($uploadFileDir . $user['avatar'])) {
                    unlink($uploadFileDir . $user['avatar']);
                }
                
                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$newFileName, $user_id]);
                
                // Update array $user untuk tampilan
                $user['avatar'] = $newFileName;
                $message = '<div class="bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 p-3 rounded-xl mb-4 text-sm text-center">Foto profil berhasil diperbarui!</div>';
            } else {
                $message = '<div class="bg-red-500/10 text-red-500 border border-red-500/20 p-3 rounded-xl mb-4 text-sm text-center">Terjadi kesalahan saat memindahkan file.</div>';
            }
        } else {
            $message = '<div class="bg-red-500/10 text-red-500 border border-red-500/20 p-3 rounded-xl mb-4 text-sm text-center">Format file tidak valid atau ukuran terlalu besar (Maks 2MB).</div>';
        }
    }
}

require_once 'header.php';
?>

<!-- Cropper.js CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
<style>
    /* Styling agar kotak cropping berbentuk bulat (seperti Discord) */
    .cropper-view-box,
    .cropper-face {
        border-radius: 50%;
    }
    /* Mematikan garis luar kotak */
    .cropper-view-box {
        outline: 0;
        box-shadow: 0 0 0 1px #6366f1; /* Warna aksen border */
    }
</style>

<div class="max-w-xl mx-auto bg-bgCard p-6 md:p-8 rounded-2xl border border-slate-800 shadow-xl mt-4">
    <h1 class="text-2xl font-bold text-white mb-6 flex items-center gap-2">
        <i class="fas fa-user-circle text-accent"></i> Profil Pengguna
    </h1>

    <?php echo $message; ?>

    <form method="POST" enctype="multipart/form-data" class="flex flex-col items-center">
        <!-- Display Avatar -->
        <div class="relative mb-6 group cursor-pointer w-32 h-32 rounded-full shadow-lg">
            <div id="avatarContainer" class="w-full h-full rounded-full overflow-hidden border-4 border-slate-700 bg-slate-800 flex items-center justify-center relative">
                <?php if ($user['avatar']): ?>
                    <img id="avatarImage" src="uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" class="w-full h-full object-cover rounded-full" alt="Profile Picture">
                <?php else: ?>
                    <span id="avatarPlaceholder" class="text-4xl font-bold text-white uppercase"><?php echo substr($user['username'], 0, 1); ?></span>
                <?php endif; ?>
                
                <!-- Overlay Hover (Inside the circle so it clips to the border) -->
                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-xs font-bold pointer-events-none">
                    <i class="fas fa-camera text-xl mb-1"></i>
                    Ubah
                </div>
            </div>
            
            <!-- Hidden File Input & Base64 Data Input -->
            <input type="file" name="avatar" id="avatarInput" accept="image/png, image/jpeg, image/jpg, image/gif" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer rounded-full">
            <input type="hidden" name="cropped_image" id="cropped_image">
        </div>

        <h2 class="text-xl font-bold text-white mb-1"><?php echo htmlspecialchars($user['username']); ?></h2>
        <p class="text-slate-400 text-sm mb-8 text-center">Ketuk foto di atas untuk memilih gambar baru, lalu tekan Simpan.</p>

        <div class="flex flex-col sm:flex-row gap-3 w-full">
            <button type="button" id="discardChangesBtn" class="hidden flex-1 bg-red-500/10 hover:bg-red-500/20 text-red-500 font-bold py-3 px-4 rounded-xl transition-colors border border-red-500/20 shadow-sm order-2 sm:order-1">
                <i class="fas fa-trash-alt mr-2"></i> Buang Perubahan
            </button>
            <button type="submit" class="flex-1 bg-accent hover:bg-indigo-600 text-white font-bold py-3 px-4 rounded-xl transition-colors shadow-lg shadow-accent/20 order-1 sm:order-2">
                <i class="fas fa-save mr-2"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<!-- Cropper Modal -->
<div id="cropperModal" class="fixed inset-0 z-[100] bg-black/90 hidden flex-col items-center justify-center p-4">
    <div class="bg-slate-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl relative border border-slate-700">
        <h3 class="text-white font-bold text-lg mb-4 flex items-center gap-2">
            <i class="fas fa-crop-alt text-accent"></i> Sesuaikan Foto
        </h3>
        <button type="button" id="closeCropperBtn" class="absolute top-4 right-4 text-slate-400 hover:text-white transition-colors w-8 h-8 bg-slate-700 rounded-full flex items-center justify-center">
            <i class="fas fa-times"></i>
        </button>
        
        <!-- Cropper Image Container -->
        <div class="w-full h-80 bg-slate-900 rounded-xl overflow-hidden mb-6 relative border border-slate-700 flex justify-center items-center">
            <img id="cropperImage" src="" class="max-w-full hidden">
        </div>
        
        <!-- Control Actions -->
        <div class="flex justify-between items-center">
            <div class="flex gap-2">
                <button type="button" id="zoomInBtn" class="w-10 h-10 rounded-full bg-slate-700 text-slate-300 hover:text-white hover:bg-slate-600 transition-colors flex items-center justify-center">
                    <i class="fas fa-search-plus"></i>
                </button>
                <button type="button" id="zoomOutBtn" class="w-10 h-10 rounded-full bg-slate-700 text-slate-300 hover:text-white hover:bg-slate-600 transition-colors flex items-center justify-center">
                    <i class="fas fa-search-minus"></i>
                </button>
            </div>
            <div class="flex gap-3">
                <button type="button" id="cancelCropBtn" class="px-5 py-2.5 text-sm font-bold text-slate-300 hover:text-white transition-colors">Batal</button>
                <button type="button" id="applyCropBtn" class="px-6 py-2.5 bg-accent hover:bg-indigo-600 text-white font-bold rounded-xl shadow-lg shadow-accent/20 transition-all flex items-center gap-2">
                    <i class="fas fa-check"></i> Terapkan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cropper.js JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let cropper;
    const imageInput = document.getElementById('avatarInput');
    const cropperModal = document.getElementById('cropperModal');
    const cropperImage = document.getElementById('cropperImage');
    const cancelCropBtn = document.getElementById('cancelCropBtn');
    const closeCropperBtn = document.getElementById('closeCropperBtn');
    const applyCropBtn = document.getElementById('applyCropBtn');
    const zoomInBtn = document.getElementById('zoomInBtn');
    const zoomOutBtn = document.getElementById('zoomOutBtn');
    const croppedImageInput = document.getElementById('cropped_image');
    const avatarContainer = document.getElementById('avatarContainer');
    const discardChangesBtn = document.getElementById('discardChangesBtn');
    
    // Simpan tampilan asli avatar container
    const originalAvatarHtml = avatarContainer.innerHTML;

    imageInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                cropperImage.src = event.target.result;
                cropperImage.classList.remove('hidden');
                cropperModal.classList.remove('hidden');
                cropperModal.classList.add('flex');
                
                // Initialize Cropper
                if (cropper) {
                    cropper.destroy();
                }
                cropper = new Cropper(cropperImage, {
                    aspectRatio: 1, // Memaksa rasio 1:1 (Bulat)
                    viewMode: 1, // Membatasi crop box agar tidak melebihi canvas
                    dragMode: 'move', // Mengizinkan pengguna menggeser gambar
                    autoCropArea: 0.9,
                    restore: false,
                    guides: false, // Menyembunyikan grid
                    center: false,
                    highlight: false,
                    cropBoxMovable: false, // Kotak crop diam
                    cropBoxResizable: false, // Ukuran kotak crop tetap
                    toggleDragModeOnDblclick: false,
                    minContainerWidth: 200,
                    minContainerHeight: 200,
                });
            };
            reader.readAsDataURL(file);
        }
    });

    function closeCropper() {
        cropperModal.classList.add('hidden');
        cropperModal.classList.remove('flex');
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        imageInput.value = ''; // Reset input agar bisa pilih gambar yang sama lagi
    }

    cancelCropBtn.addEventListener('click', closeCropper);
    closeCropperBtn.addEventListener('click', closeCropper);

    zoomInBtn.addEventListener('click', () => {
        if (cropper) cropper.zoom(0.1);
    });

    zoomOutBtn.addEventListener('click', () => {
        if (cropper) cropper.zoom(-0.1);
    });

    applyCropBtn.addEventListener('click', function() {
        if (cropper) {
            const canvas = cropper.getCroppedCanvas({
                width: 400,
                height: 400,
                fillColor: '#fff', // Latar belakang putih jika ada bagian kosong
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });
            
            // Konversi ke base64 Data URL (Kualitas 90%)
            const base64Data = canvas.toDataURL('image/jpeg', 0.9);
            croppedImageInput.value = base64Data;
            
            // Perbarui Preview Utama di Form
            avatarContainer.innerHTML = `
                <img id="avatarImage" src="${base64Data}" class="w-full h-full object-cover rounded-full" alt="Preview">
                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-xs font-bold pointer-events-none">
                    <i class="fas fa-camera text-xl mb-1"></i>
                    Ubah
                </div>
            `;
            
            discardChangesBtn.classList.remove('hidden');
            
            closeCropper();
        }
    });

    discardChangesBtn.addEventListener('click', function() {
        avatarContainer.innerHTML = originalAvatarHtml;
        croppedImageInput.value = '';
        imageInput.value = '';
        discardChangesBtn.classList.add('hidden');
    });
});
</script>

<?php require_once 'footer.php'; ?>
