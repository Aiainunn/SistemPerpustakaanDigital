<?php
include 'config.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selamat Datang - Perpustakaan Digital SMKN 1 KAMAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        /* Background foto perpustakaan blur */
        .bg-image {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-image: url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?q=80&w=2000&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            filter: blur(6px) brightness(0.5);
            transform: scale(1.08);
            z-index: -2;
        }

        /* Overlay amber tipis selaras tema sistem */
        .bg-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: linear-gradient(160deg,
                rgba(255, 248, 210, 0.55) 0%,
                rgba(218, 165, 32, 0.45) 100%);
            z-index: -1;
        }

        /* Tombol kuning — identik dengan role_login.php */
        .btn-yellow {
            background-color: #facc15;
            transition: all 0.2s ease;
        }
        .btn-yellow:hover {
            background-color: #eab308;
            transform: scale(1.02);
        }
        .btn-yellow:active {
            transform: scale(0.97);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .card-anim { animation: fadeUp 0.55s ease forwards; }
        .header-anim { animation: fadeUp 0.4s ease forwards; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 gap-6">

    <div class="bg-image"></div>
    <div class="bg-overlay"></div>

    <!-- Header selamat datang di atas card -->
    <div class="header-anim text-center z-10">
        <h1 class="text-3xl md:text-4xl font-bold text-white drop-shadow-lg leading-tight">
            Selamat Datang di<br>Perpustakaan Digital
        </h1>
        <p class="text-white/80 text-sm mt-2 font-medium drop-shadow">
            SMKN 1 KAMAL — Jelajahi ilmu lewat koleksi buku terbaik kami
        </p>
    </div>

    <!-- Card putih — identik dengan role_login.php dan login_siswa.php -->
    <div class="card-anim bg-white w-full max-w-[420px] rounded-[40px] shadow-2xl px-10 py-12 text-center z-10">

        <!-- Logo sama persis dengan semua halaman login -->
        <div class="flex items-center justify-center mb-4">
            <img src="images/logo.png" class="h-24" alt="Logo SMKN 1 Kamal">
        </div>

        <h2 class="text-xl font-bold text-gray-800 mb-1">Perpustakaan Digital</h2>
        <p class="text-gray-500 text-sm mb-8 leading-relaxed">
            Silakan masuk untuk mengakses<br>koleksi buku perpustakaan.
        </p>

        <!-- Tombol — sama gaya dengan role_login.php -->
        <button onclick="window.location.href='role_login.php'"
                class="btn-yellow w-full text-white font-bold px-5 py-4 rounded-2xl shadow-lg shadow-yellow-100">
            Masuk Sekarang
        </button>

        <p class="mt-10 text-[10px] text-gray-400 uppercase tracking-widest font-semibold">
            &copy; 2026 Perpustakaan Digital SMKN 1 Kamal
        </p>
    </div>

</body>
</html>