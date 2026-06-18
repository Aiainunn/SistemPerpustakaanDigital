<?php
session_start();
include 'config.php';

// Redirect jika sudah login (BEDA ROLE)
if (isset($_SESSION['status']) && $_SESSION['status'] == "login") {

    if (isset($_SESSION['role'])) {

        if ($_SESSION['role'] == "admin") {
            header("location: dashboard_admin.php");
        } elseif ($_SESSION['role'] == "siswa") {
            header("location: dashboard_siswa.php");
        }

        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Akses Masuk - Perpustakaan Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body class="bg-[#f0f4f8] min-h-screen flex items-center justify-center p-4 font-sans">

        <div class="bg-white w-full max-w-[450px] rounded-[40px] shadow-2xl p-10 md:p-14 text-center">  
            <div class="p-4 flex items-center justify-center">
                <img src="images/logo.png" class="h-24" alt="Logo">
            </div>

            <h1 class="text-2xl font-bold text-gray-800 mb-2">Perpustakaan Digital</h1>
            <p class="text-gray-500 text-sm mb-10 text-pretty">Selamat datang di SMKN 1 Kamal. Silakan pilih akses masuk Anda.</p>
            
            <div class="space-y-4">
                <button onclick="window.location.href='login_siswa.php'" 
                        class="w-full bg-yellow-400 hover:bg-yellow-500 text-white font-bold px-5 py-4 rounded-2xl transition-all transform hover:scale-[1.02] active:scale-95 shadow-lg shadow-yellow-100">
                    Masuk sebagai Siswa
                </button>
                
                <button onclick="window.location.href='loginadmin.php'" 
                        class="w-full bg-white border-2 border-gray-100 hover:border-yellow-400 hover:text-yellow-600 text-gray-600 font-bold px-5 py-4 rounded-2xl transition-all transform hover:scale-[1.02] active:scale-95 shadow-sm">
                    Masuk sebagai Admin
                </button>
            </div>

            <div class="mt-12">
                <p class="text-[10px] text-gray-400 uppercase tracking-widest font-semibold">
                    &copy; 2026 Perpustakaan Digital SMKN 1 Kamal
                </p>
            </div>
        </div>
    </div>

</body>
</html>