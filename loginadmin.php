<?php
session_start();
$error = ""; 

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // PENGKONDISIAN ADMIN
    if ($username == "admin1" && $password == "admin123") {
        $_SESSION['status'] = "login";
        header("Location: dashboard_admin.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Perpus Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-[#f0f4f8] min-h-screen flex items-center justify-center p-4 font-sans">
    
    <div class="absolute top-4 left-4 sm:top-8 sm:left-8">
        <a href="role_login.php" 
        class="flex items-center gap-2 bg-white border border-gray-100 px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl text-xs sm:text-sm text-gray-500 shadow-sm hover:bg-gray-50 transition-all duration-200 group">
            <i data-lucide="arrow-left" class="w-4 h-4 transition-transform group-hover:-translate-x-1"></i>
            <span>Kembali</span>
        </a>
    </div>

    <div class="bg-white w-full max-w-[450px] rounded-[40px] shadow-2xl p-10 md:p-14 text-center">  
        <div class="p-4 flex items-center justify-center">
            <img src="images/logo.png" class="h-24" alt="Logo">
        </div>
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Login Admin</h1>

        <?php if ($error != ""): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 text-sm flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div class="relative">
                <input type="text" 
                    name="username"
                    placeholder="Masukkan username" 
                    required
                    class="w-full bg-white border border-gray-200 rounded-xl px-5 py-4 outline-none focus:border-yellow-400 focus:ring-1 focus:ring-yellow-400 transition text-gray-600 placeholder:text-gray-300">
                <i data-lucide="user" class="absolute right-5 top-1/2 -translate-y-1/2 text-gray-300 w-5 h-5"></i>
            </div>
            <div class="relative">
                <input type="password" 
                    name="password"
                    placeholder="Masukkan password" 
                    required
                    class="w-full bg-white border border-gray-200 rounded-xl px-5 py-4 outline-none focus:border-yellow-400 focus:ring-1 focus:ring-yellow-400 transition text-gray-600 placeholder:text-gray-300">
                <i data-lucide="lock" class="absolute right-5 top-1/2 -translate-y-1/2 text-gray-300 w-5 h-5"></i>
            </div>
            
            <button type="submit" 
                name="login"
                class="w-full bg-[#eab308] hover:bg-[#d4a017] text-white font-bold py-4 rounded-xl shadow-lg shadow-yellow-200 transition-all duration-300 mt-4">
                Masuk
            </button>
        </form>

        <p class="mt-12 text-[10px] text-gray-400 uppercase tracking-widest">
            © 2026 Perpustakaan Digital SMKN 1 Kamal
        </p>
    </div>

<script>
    lucide.createIcons();
</script>
</body>
</html>