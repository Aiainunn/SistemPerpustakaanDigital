<?php
session_start();
include 'config.php';

// Pastikan user sudah login sebagai siswa sebelum memproses
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login_siswa") {
    header("Location: index.php?pesan=belum_login");
    exit();
}

if (isset($_GET['id_buku'])) {
    // Ambil data dari parameter URL dan session
    $id_buku    = mysqli_real_escape_string($conn, $_GET['id_buku']);
    $nisn       = $_SESSION['nisn'];
    $tgl_pinjam = date('Y-m-d');
    $status     = "Dipinjam";
    $tgl_kembali = date('Y-m-d', strtotime('+7 days'));

    // 1. Cek stok buku terlebih dahulu dari tabel buku
    $cek_stok_query = mysqli_query($conn, "SELECT stok FROM buku WHERE id_buku = '$id_buku'");
    $buku           = mysqli_fetch_assoc($cek_stok_query);

    if ($buku && $buku['stok'] > 0) {
        // 2. Generate ID Peminjaman baru secara manual
        $cek_id_query = mysqli_query($conn, "SELECT MAX(idPeminjaman) as max_id FROM peminjaman");
        $row_id       = mysqli_fetch_assoc($cek_id_query);
        $new_id       = ($row_id['max_id'] !== null) ? $row_id['max_id'] + 1 : 1;

        // 3. Simpan data peminjaman ke tabel peminjaman
        $query_insert = "INSERT INTO peminjaman 
                            (idPeminjaman, tanggalPinjam, tanggalKembali, status, nisn, id_buku) 
                         VALUES 
                            ('$new_id', '$tgl_pinjam', '$tgl_kembali', '$status', '$nisn', '$id_buku')";

        if (mysqli_query($conn, $query_insert)) {
            // 4. Kurangi stok buku setelah berhasil meminjam
            mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id_buku = '$id_buku'");

            header("Location: dashboard_siswa.php?pesan=pinjam_berhasil");
        } else {
            header("Location: dashboard_siswa.php?pesan=gagal_db");
        }
    } else {
        // Stok habis atau buku tidak ditemukan
        header("Location: dashboard_siswa.php?pesan=stok_habis");
    }
    exit();
} else {
    header("Location: dashboard_siswa.php");
    exit();
}
?>