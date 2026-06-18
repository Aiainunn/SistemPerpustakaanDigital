<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>BUKU DIPINJAM</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gray-100">
<nav class="bg-white border-b px-4 md:px-6 py-3 flex justify-between items-center gap-2">
    <button onclick="toggleSidebar()" class="md:hidden">
        <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <div class="flex-1 max-w-md mx-2">
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </span>
            <input type="text"
                class="w-full pl-10 pr-3 py-2 border rounded-lg bg-gray-50 text-sm focus:ring-1 focus:ring-yellow-400"
                placeholder="Cari buku, Penulis...">
        </div>
    </div>
    <div class="flex items-center gap-2 md:gap-4">
        <i data-lucide="bell" class="w-5 h-5 text-gray-500"></i>
        <div class="hidden sm:block text-right">
            <p class="text-sm font-semibold">KHOLIFATUN NAISA</p>
            <p class="text-xs text-gray-400">Siswa SMKN 1 KAMAL</p>
        </div>
        <div class="w-9 h-9 bg-yellow-400 rounded-full flex items-center justify-center text-white font-bold flex-shrink-0">
            K
        </div>
    </div>
</nav>
<div class="flex h-screen overflow-hidden">
    <aside id="sidebar"
        class="fixed md:static z-40 w-64 bg-white shadow-md h-full transform -translate-x-full md:translate-x-0 transition-transform duration-300">
        <div class="p-4 border-b flex items-center gap-3">
            <img src="images/logo.png" class="h-12">
            <h1 class="font-bold text-sm">SMKN 1 KAMAL LIBRARY</h1>
        </div>
        <nav class="mt-4">
            <a href="dashboard_siswa.html" class="block px-6 py-3">Dashboard</a>
            <a href="pencarian_buku.html" class="block px-6 py-3">Cari Buku</a>
            <a href="buku_dipinjam.html" class="block px-6 py-3 bg-yellow-400 font-semibold rounded-r-full">Buku Dipinjam</a>
            <a href="#" class="block px-6 py-3 font-semibold">Daftar Tunggu</a>
            <a href="#" class="block px-6 py-3 font-semibold">Profil</a>
        </nav>
        <div class="p-6 mt-auto">
            <button class="w-full bg-red-500 text-white py-2 rounded-lg">
                LogOut
            </button>
        </div>
    </aside>
    <main class="flex-1 p-4 md:p-6 overflow-y-auto">
    <div class="mb-6">
        <h3 class="text-lg font-bold text-gray-800">Buku yang sedang anda pinjam (20)</h3>
    </div>
    <div class="space-y-4">  
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row items-start sm:items-center gap-6">  
            <div class="w-24 h-32 flex-shrink-0">
                <img src="images/web-html.jpg" alt="Cover Buku" class="w-full h-full object-cover rounded-lg shadow-md">
            </div>
            <div class="flex-1">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Pemrograman Web HTML &...</h3>              
                <div class="space-y-1">
                    <p class="text-sm text-gray-500">
                        <span class="inline-block w-24">Penulis</span>: Agus Santoso
                    </p>
                    <p class="text-sm text-emerald-500 font-medium">
                        <span class="inline-block w-24 text-gray-500 font-normal">Pinjam</span>: 01 Dec 2026
                    </p>
                    <p class="text-sm text-red-500 font-medium">
                        <span class="inline-block w-24 text-gray-500 font-normal">Jatuh Tempo</span>: 08 Dec 2026
                    </p>
                </div>
            </div>
            <div class="w-full sm:w-auto pt-2 sm:pt-0">
                <span class="inline-block w-full text-center sm:w-auto bg-red-500 text-white text-[10px] font-bold py-2 px-4 rounded-lg shadow-sm">
                    Belum Dikembalikan
                </span>
            </div>
        </div>
    </div>
</div>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.toggle("-translate-x-full");
}
lucide.createIcons();
</script>

</body>
</html>

