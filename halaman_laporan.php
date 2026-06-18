<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// 1. Logika Statistik Utama
$bulan_ini = date('m');
$tahun_ini = date('Y');

$data_peminjaman = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE MONTH(tanggalPinjam) = '$bulan_ini' AND YEAR(tanggalPinjam) = '$tahun_ini'"));
$total_kembali = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengembalian"))['total'];
$tepat_waktu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengembalian WHERE denda = 0"))['total'];
$persentase_tepat = ($total_kembali > 0) ? round(($tepat_waktu / $total_kembali) * 100) : 0;
$siswa_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT nisn) as total FROM peminjaman"))['total'];
$total_denda = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(denda) as total FROM pengembalian"))['total'] ?? 0;

// --- LOGIKA FILTER TABEL ---
$show_table = false;
$query_hasil = null;

if (isset($_GET['aksi']) && $_GET['aksi'] == 'cari') {
    $show_table = true;
    $tgl_mulai   = mysqli_real_escape_string($conn, $_GET['tgl_mulai']);
    $tgl_selesai = mysqli_real_escape_string($conn, $_GET['tgl_selesai']);
    $kategori    = mysqli_real_escape_string($conn, $_GET['kategori']);

    $filter_sql = " WHERE p.tanggalPinjam BETWEEN '$tgl_mulai' AND '$tgl_selesai'";
    if ($kategori != 'Semua') {
        $filter_sql .= " AND b.kategori = '$kategori'";
    }

    $query_hasil = mysqli_query($conn, "
        SELECT 
            p.idPeminjaman,
            p.tanggalPinjam,
            p.tanggalKembali,
            p.status,
            p.nisn,
            p.id_buku,
            s.nama_siswa,
            b.judul_buku,
            b.kategori,
            k.tanggalPengembalian,
            CASE
                WHEN p.status = 'Dikembalikan' AND k.tanggalPengembalian IS NOT NULL THEN
                    GREATEST(0, DATEDIFF(k.tanggalPengembalian, p.tanggalKembali)) * 1000
                WHEN p.status != 'Dikembalikan' THEN
                    GREATEST(0, DATEDIFF(CURDATE(), p.tanggalKembali)) * 1000
                ELSE 0
            END AS denda_hitung
        FROM peminjaman p 
        JOIN siswa s ON p.nisn = s.nisn 
        JOIN buku b ON p.id_buku = b.id_buku 
        LEFT JOIN pengembalian k ON p.idPeminjaman = k.idPeminjaman
        $filter_sql 
        ORDER BY p.tanggalPinjam DESC
    ");
}

// Format Tanggal Indonesia untuk Header
setlocale(LC_TIME, 'id_ID.utf8');
$hari_ini_realtime = date('l, j F Y'); 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Perpustakaan - SMKN 1 Kamal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; display:flex; flex-direction:column; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; text-decoration:none; transition:all .2s; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .icon-menu { width:24px; margin-right:12px; text-align: center; }
        .card { background:#FFFFFF; border-radius:12px; padding:20px; border: 1px solid rgba(218, 165, 32, 0.2); }
        .header-gradient { background: linear-gradient(135deg, #FFD700 0%, #DAA520 100%); padding:25px; border-radius:15px; color:#333; }
        .fade-in { opacity:0; transform:translateY(20px); animation:fadeIn 0.6s forwards; }
        @keyframes fadeIn { to { opacity:1; transform:translateY(0); } }
    </style>
</head>
<body class="overflow-x-hidden">

<div class="flex flex-col lg:flex-row min-h-screen">
    
    <div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden"></div>

    <aside id="sidebarMenu" class="sidebar p-4 -translate-x-full lg:translate-x-0">
        <div class="p-5 border-b flex items-center justify-between lg:justify-start gap-3 h-24">
            <div class="flex items-center gap-3">
                <img src="images/logo.png" class="h-12 w-auto object-contain" alt="Logo">
                <div class="leading-tight">
                    <h1 class="font-bold text-sm text-gray-800">SMKN 1 KAMAL</h1>
                    <p class="text-[10px] text-amber-600 font-semibold tracking-widest uppercase">Library Digital</p>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-amber-600 p-2 text-xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <nav class="space-y-1 mt-4 flex-1 overflow-y-auto">
            <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt icon-menu"></i> Dashboard</a>
            <a href="kelolasiswa.php"><i class="fas fa-users icon-menu"></i> Kelola Siswa</a>
            <a href="kelolabuku.php"><i class="fas fa-book icon-menu"></i> Kelola Buku</a>
            <a href="peminjaman.php"><i class="fas fa-handshake icon-menu"></i> Peminjaman</a>
            <a href="halaman_pengembalian.php"><i class="fas fa-undo-alt icon-menu"></i> Pengembalian</a>
            <a href="halaman_denda.php"><i class="fas fa-money-bill-wave icon-menu"></i> Laporan Denda</a>
            <a href="halaman_laporan.php" class="nav-active"><i class="fas fa-chart-line icon-menu"></i> Laporan</a>
        </nav>
        
        <div class="pt-4 border-t mt-auto">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold hover:bg-red-600 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </aside>

    <main class="flex-1 lg:ml-[260px] p-4 md:p-8 w-full max-w-full overflow-x-hidden">
        
        <div class="bg-white rounded-xl shadow-sm mb-6 md:mb-8 flex flex-col sm:flex-row justify-between items-stretch sm:items-center p-4 gap-4 border-b border-amber-200">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden bg-amber-500 text-white p-2.5 rounded-lg text-sm shadow-md hover:bg-amber-600 transition-all active:scale-95">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="text-left">
                    <h2 class="font-bold text-amber-800 text-sm md:text-lg" id="realtime-clock"><?= $hari_ini_realtime ?></h2>
                    <p class="text-[9px] md:text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em]">ADMINISTRATOR</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 shrink-0">
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm">
                    AP
                </div>
            </div>
        </div>

        <div class="header-gradient mb-6 md:mb-8 shadow-md p-4 md:p-6 rounded-xl">
            <div class="flex justify-between items-center gap-4">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-800">Laporan Aktivitas Perpustakaan 📊</h1>
                    <p class="mt-1 opacity-90 text-xs md:text-sm text-gray-700">Preview data transaksi dan unduh laporan resmi dalam format PDF.</p>
                </div>
                <i class="fas fa-file-contract text-4xl md:text-6xl opacity-20 hidden sm:block"></i>
            </div>
        </div>

        <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-amber-100 mb-6 md:mb-8">
            <div class="flex items-center gap-2 mb-4 text-amber-800">
                <i class="fas fa-filter"></i>
                <h3 class="font-bold text-xs md:text-sm uppercase tracking-wider">Filter Data</h3>
            </div>
            
            <form action="" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Dari Tanggal</label>
                    <input type="date" name="tgl_mulai" class="w-full border p-2.5 rounded-lg text-xs md:text-sm outline-none focus:border-amber-500" required value="<?= $_GET['tgl_mulai'] ?? date('Y-m-d') ?>">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Sampai Tanggal</label>
                    <input type="date" name="tgl_selesai" class="w-full border p-2.5 rounded-lg text-xs md:text-sm outline-none focus:border-amber-500" required value="<?= $_GET['tgl_selesai'] ?? date('Y-m-d') ?>">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Kategori</label>
                    <select name="kategori" class="w-full border p-2.5 rounded-lg text-xs md:text-sm bg-white outline-none focus:border-amber-500">
                        <option value="Semua">Semua Kategori</option>
                        <?php 
                        $kat_query = mysqli_query($conn, "SELECT DISTINCT kategori FROM buku");
                        while($k = mysqli_fetch_assoc($kat_query)) {
                            $selected = (isset($_GET['kategori']) && $_GET['kategori'] == $k['kategori']) ? 'selected' : '';
                            echo "<option value='".$k['kategori']."' $selected>".$k['kategori']."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="flex gap-2 w-full">
                    <button type="submit" name="aksi" value="cari" class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-2.5 rounded-lg text-xs md:text-sm transition-all active:scale-95 shadow-md flex items-center justify-center gap-1">
                        <i class="fas fa-search"></i> Cari
                    </button>
                    <button type="button" onclick="unduhPDF()" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-lg text-xs md:text-sm transition-all active:scale-95 shadow-md flex items-center justify-center gap-1">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
            </form>
        </div>

        <?php if ($show_table): ?>
        <div class="bg-white p-4 md:p-6 rounded-xl shadow-lg border border-gray-100 mb-6 md:mb-8 fade-in">
            <h3 class="font-bold text-gray-700 mb-4 text-xs uppercase tracking-widest border-b pb-2">Hasil Preview Pencarian</h3>
            
            <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[800px] text-left text-xs md:text-sm">
                    <thead>
                        <tr class="bg-amber-50 text-amber-900 border-b font-bold uppercase text-[10px]">
                            <th class="p-3 w-12 text-center">No</th>
                            <th class="p-3">Nama Siswa</th>
                            <th class="p-3">Judul Buku</th>
                            <th class="p-3 text-center">Tgl Pinjam</th>
                            <th class="p-3 text-center">Batas Kembali</th>
                            <th class="p-3 text-center">Status</th>
                            <th class="p-3 text-right">Denda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php 
                        $no = 1;
                        if (mysqli_num_rows($query_hasil) > 0) {
                            while ($row = mysqli_fetch_assoc($query_hasil)) {
                                $denda = (int)$row['denda_hitung'];
                                ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="p-3 text-center text-gray-400 font-medium"><?= $no++ ?></td>
                                    <td class="p-3 font-bold text-gray-700"><?= htmlspecialchars($row['nama_siswa']) ?></td>
                                    <td class="p-3 italic text-gray-600">"<?= htmlspecialchars($row['judul_buku']) ?>"</td>
                                    <td class="p-3 text-center whitespace-nowrap"><?= date('d/m/Y', strtotime($row['tanggalPinjam'])) ?></td>
                                    <td class="p-3 text-center whitespace-nowrap"><?= date('d/m/Y', strtotime($row['tanggalKembali'])) ?></td>
                                    <td class="p-3 text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase <?= ($row['status'] == 'Dikembalikan') ? 'bg-green-100 text-green-600' : (($denda > 0) ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600') ?>">
                                            <?= ($row['status'] != 'Dikembalikan' && $denda > 0) ? 'Terlambat' : $row['status'] ?>
                                        </span>
                                    </td>
                                    <td class="p-3 text-right font-bold whitespace-nowrap <?= $denda > 0 ? 'text-red-600' : 'text-gray-400' ?>">
                                        Rp <?= number_format($denda, 0, ',', '.') ?>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='p-10 text-center text-gray-400 italic'>Tidak ada data untuk filter ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:gap-6 mb-8">
            <div class="card bg-white border-l-4 border-l-amber-500 shadow-sm">
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Peminjaman Bulan Ini</p>
                <h3 class="text-xl md:text-2xl font-bold text-gray-800 mt-1"><?= $data_peminjaman['total'] ?></h3>
            </div>
            <div class="card bg-white border-l-4 border-l-green-500 shadow-sm">
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Tepat Waktu</p>
                <h3 class="text-xl md:text-2xl font-bold text-green-600 mt-1"><?= $persentase_tepat ?>%</h3>
            </div>
        </div>
    </main>
</div>

<script>
    // ===== TOGGLE SIDEBAR MOBILE =====
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebarMenu');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        }
    }

    // ===== CONFIRM LOGOUT =====
    function confirmLogout() {
        if(confirm("Yakin ingin keluar?")) window.location.href = "logout.php";
    }

    // ===== DOWNLOAD REPORT REDIRECT =====
    function unduhPDF() {
        const start = document.getElementsByName('tgl_mulai')[0].value;
        const end   = document.getElementsByName('tgl_selesai')[0].value;
        const cat   = document.getElementsByName('kategori')[0].value;
        const url   = `cetak_laporan.php?tgl_mulai=${start}&tgl_selesai=${end}&kategori=${cat}`;
        window.open(url, '_blank');
    }

    // ===== REALTIME CLOCK =====
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('realtime-clock').innerText = now.toLocaleDateString('id-ID', options).replace('pukul', ' pukul ');
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>

</body>
</html>