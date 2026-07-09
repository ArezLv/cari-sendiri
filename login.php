<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Semua kolom harus diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'blocked') {
                $error = "Akun Anda telah diblokir. Hubungi administrator.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['avatar'] = $user['avatar'];
                header("Location: index.php");
                exit;
            }
        } else {
            $error = "Username atau kata sandi salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Lost & Found</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { colors: { bgMain: '#0f172a', bgCard: '#1e293b', accent: '#6366f1' } } } }
    </script>
    <style>
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px #131316 inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="bg-bgMain text-gray-200 min-h-screen flex items-center justify-center p-4">
    <div class="bg-bgCard w-full max-w-md p-8 rounded-3xl shadow-xl border border-slate-700 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-accent/10 rounded-full blur-2xl"></div>
        <div class="absolute -left-10 -bottom-10 w-32 h-32 bg-emerald-500/10 rounded-full blur-2xl"></div>

        <div class="text-center mb-8 relative z-10">
            <div class="w-16 h-16 bg-accent/20 text-accent rounded-full flex items-center justify-center text-3xl mx-auto mb-4 shadow-inner border border-accent/20">
                <i class="fas fa-search-location"></i>
            </div>
            <h1 class="text-3xl font-black text-white">Selamat Datang</h1>
            <p class="text-slate-400 mt-2">Masuk untuk mengelola laporan barang</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-3 rounded-xl mb-6 text-sm text-center font-medium relative z-10">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5 relative z-10">
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-2">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" name="username" required class="w-full bg-[#131316] border border-slate-700 rounded-xl py-3 pl-10 pr-4 focus:outline-none focus:border-accent text-white placeholder-slate-600 transition-colors" placeholder="Masukkan username">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-2">Kata Sandi</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" name="password" required class="w-full bg-[#131316] border border-slate-700 rounded-xl py-3 pl-10 pr-4 focus:outline-none focus:border-accent text-white placeholder-slate-600 transition-colors" placeholder="Masukkan kata sandi">
                </div>
            </div>

            <button type="submit" class="w-full bg-accent hover:bg-indigo-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-accent/20 transition-all active:scale-95 mt-4">
                Masuk
            </button>
        </form>

        <p class="text-center text-slate-400 text-sm mt-8 relative z-10">
            Belum punya akun? <a href="register.php" class="text-accent font-bold hover:underline">Daftar sekarang</a>
        </p>
    </div>
</body>
</html>
