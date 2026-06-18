<?php
session_start(); // Mulai sesi
session_unset(); // Kosongkan semua variabel sesi
session_destroy(); // Hancurkan sesi

// Arahkan kembali ke halaman login utama atau role selection
header("Location: role_login.php"); 
exit();
?>