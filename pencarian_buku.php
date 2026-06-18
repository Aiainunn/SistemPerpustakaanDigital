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
    <title>PENCARIAN BUKU</title>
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
            <a href="dashboard_siswa.html" class="block px-6 py-3 ">Dashboard</a>
            <a href="pencarian_buku.html" class="block px-6 py-3 bg-yellow-400 font-semibold rounded-r-full">Cari Buku</a>
            <a href="buku_dipinjam.html" class="block px-6 py-3 font-semibold">Buku Dipinjam</a>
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
    <h3 class="text-lg font-bold text-gray-800">Hasil Pencarian: Semua Buku (20)</h3>
    </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-6">
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden flex flex-col">
                <div class="relative">
                    <img src="images/5cm.jpg" alt="Cover Buku" class="w-full h-48 object-cover">
                    <span class="absolute top-2 right-2 bg-red-500 text-white text-[10px] px-2 py-1 rounded">Habis</span>
                </div>
                <div class="p-3 flex-1 flex flex-col">
                    <h4 class="font-bold text-sm line-clamp-2 mb-1">5 cm</h4>
                    <p class="text-[10px] text-gray-500">Penulis: Donny Dhirgantoro</p>
                    <p class="text-[10px] text-gray-400 mb-3">Tahun: 2005</p>
                    <button class="mt-auto w-full bg-gray-300 text-gray-600 text-xs py-2 rounded-lg cursor-not-allowed" disabled>
                        Habis
                    </button>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden flex flex-col">
                <div class="relative">
                    <div class="w-full h-48 bg-gray-100 flex items-center justify-center">
                        <span class="text-gray-400 font-bold text-xl">Cover Buku</span>
                    </div>
                    <span class="absolute top-2 right-2 bg-green-500 text-white text-[10px] px-2 py-1 rounded">11 Stok</span>
                </div>
                <div class="p-3 flex-1 flex flex-col">
                    <h4 class="font-bold text-sm line-clamp-2 mb-1">Administrasi Perkantoran</h4>
                    <p class="text-[10px] text-gray-500">Penulis: Dedi Rahman</p>
                    <p class="text-[10px] text-gray-400 mb-3">Tahun: 2020</p>
                    <button class="mt-auto w-full bg-yellow-400 hover:bg-yellow-500 text-white text-xs py-2 rounded-lg transition">
                        Pinjam Buku
                    </button>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden flex flex-col">
                <div class="relative">
                    <div class="w-full h-48 bg-gray-100 flex items-center justify-center">
                        <span class="text-gray-400 font-bold text-xl">Cover Buku</span>
                    </div>
                    <span class="absolute top-2 right-2 bg-green-500 text-white text-[10px] px-2 py-1 rounded">12 Stok</span>
                </div>
                <div class="p-3 flex-1 flex flex-col">
                    <h4 class="font-bold text-sm line-clamp-2 mb-1">Akuntansi Dasar</h4>
                    <p class="text-[10px] text-gray-500">Penulis: Siti Aminah</p>
                    <p class="text-[10px] text-gray-400 mb-3">Tahun: 2019</p>
                    <button class="mt-auto w-full bg-yellow-400 hover:bg-yellow-500 text-white text-xs py-2 rounded-lg transition">
                        Pinjam Buku
                    </button>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden flex flex-col">
                <div class="relative">
                    <div class="w-full h-48 bg-gray-100 flex items-center justify-center">
                        <span class="text-gray-400 font-bold text-xl">Cover Buku</span>
                    </div>
                    <span class="absolute top-2 right-2 bg-green-500 text-white text-[10px] px-2 py-1 rounded">15 Stok</span>
                </div>
                <div class="p-3 flex-1 flex flex-col">
                    <h4 class="font-bold text-sm line-clamp-2 mb-1">Bahasa Inggris Komunikasi</h4>
                    <p class="text-[10px] text-gray-500">Penulis: Mario Kusumo</p>
                    <p class="text-[10px] text-gray-400 mb-3">Tahun: 2021</p>
                    <button class="mt-auto w-full bg-yellow-400 hover:bg-yellow-500 text-white text-xs py-2 rounded-lg transition">
                        Pinjam Buku
                    </button>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden flex flex-col">
                <div class="relative">
                    <img src="images/ui-design.jpg" alt="Cover Buku" class="w-full h-48 object-cover">
                    <span class="absolute top-2 right-2 bg-green-500 text-white text-[10px] px-2 py-1 rounded">8 Stok</span>
                </div>
                <div class="p-3 flex-1 flex flex-col">
                    <h4 class="font-bold text-sm line-clamp-2 mb-1">UI/UX Design for Beginner</h4>
                    <p class="text-[10px] text-gray-500">Penulis: Rizky Pratama</p>
                    <p class="text-[10px] text-gray-400 mb-3">Tahun: 2023</p>
                    <button class="mt-auto w-full bg-yellow-400 hover:bg-yellow-500 text-white text-xs py-2 rounded-lg transition">
                        Pinjam Buku
                    </button>
                </div>
            </div>
        </div>
    </main> 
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