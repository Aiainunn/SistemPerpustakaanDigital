<?php
session_start();
// Pastikan login sebagai admin
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// 1. Ambil Total Jenis Buku
$query_buku  = mysqli_query($conn, "SELECT COUNT(*) as total FROM buku");
$data_buku   = mysqli_fetch_assoc($query_buku);
$total_buku  = $data_buku['total'] ?? 0;

// 2. Ambil Total Siswa yang sedang meminjam
$query_pinjam  = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'Dipinjam'");
$data_pinjam   = mysqli_fetch_assoc($query_pinjam);
$total_pinjam  = $data_pinjam['total'] ?? 0;

// 3. Ambil Total Anggota
$query_siswa  = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa");
$data_siswa   = mysqli_fetch_assoc($query_siswa);
$total_siswa  = $data_siswa['total'] ?? 0;

// =====================================================================
// 4. AMBIL TOTAL PIUTANG DENDA
// =====================================================================
$q_piutang          = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(total_denda) AS total 
    FROM denda 
    WHERE status = 'Belum Lunas' AND total_denda > 0
"));
$total_piutang_denda = $q_piutang['total'] ?? 0;

// 5. Ambil Koleksi Terpopuler
$query_populer = mysqli_query($conn, "
    SELECT b.judul_buku, b.kategori, b.stok, COUNT(p.id_buku) AS jumlah_pinjam 
    FROM buku b 
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku 
    GROUP BY b.id_buku 
    ORDER BY jumlah_pinjam DESC LIMIT 5
");

// 6. Ambil Aktivitas Terkini
$query_aktivitas = mysqli_query($conn, "
    SELECT s.nama_siswa, b.judul_buku, p.tanggalPinjam, p.status 
    FROM peminjaman p 
    JOIN siswa s ON p.nisn = s.nisn 
    JOIN buku b  ON p.id_buku = b.id_buku 
    ORDER BY p.idPeminjaman DESC LIMIT 3
");

$nama_admin = $_SESSION['username'] ?? 'Admin';
$inisial    = strtoupper(substr($nama_admin, 0, 2));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; display:flex; flex-direction:column; position: fixed; z-index: 50; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; text-decoration:none; transition:all .2s; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .icon-menu { width:24px; margin-right:12px; text-align: center; }
        .card { background:#FFFFFF; border-radius:12px; padding:20px; border: 1px solid rgba(218, 165, 32, 0.2); transition: all 0.3s ease; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(218, 165, 32, 0.1); }
        .header-gradient { background: linear-gradient(135deg, #FFD700 0%, #DAA520 100%); padding:25px; border-radius:15px; color:#333; }
        #sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 40; }
        .fade-in { opacity:0; transform:translateY(20px); animation:fadeIn 0.6s forwards; }
        @keyframes fadeIn { to { opacity:1; transform:translateY(0); } }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <div id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <aside id="sidebar" class="sidebar p-4 fixed md:static h-full transform -translate-x-full md:translate-x-0 transition-transform duration-300">
        <div>
            <div class="p-5 border-b flex items-center gap-3 h-24">
                <img src="images/logo.png" class="h-12 w-auto object-contain" alt="Logo">
                <div class="leading-tight">
                    <h1 class="font-bold text-sm text-gray-800">SMKN 1 KAMAL</h1>
                    <p class="text-[10px] text-amber-600 font-semibold tracking-widest uppercase">Library Digital</p>
                </div>
            </div>
            
            <nav class="space-y-1 mt-4">
                <a href="dashboard_admin.php" class="nav-active"><i class="fas fa-tachometer-alt icon-menu"></i> Dashboard</a>
                <a href="kelolasiswa.php"><i class="fas fa-users icon-menu"></i> Kelola Siswa</a>
                <a href="kelolabuku.php"><i class="fas fa-book icon-menu"></i> Kelola Buku</a>
                <a href="peminjaman.php"><i class="fas fa-handshake icon-menu"></i> Peminjaman</a>
                <a href="halaman_pengembalian.php"><i class="fas fa-undo-alt icon-menu"></i> Pengembalian</a>
                <a href="halaman_denda.php"><i class="fas fa-money-bill-wave icon-menu"></i> Laporan Denda</a>
                <a href="halaman_laporan.php"><i class="fas fa-chart-line icon-menu"></i> Laporan</a>
            </nav>
        </div>
        
        <div class="mt-auto">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold hover:bg-red-600 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </aside>

    <main class="flex-1 h-full overflow-y-auto p-4 md:p-8 bg-[#F5F5DC]">
        
        <div class="bg-white rounded-xl shadow-sm mb-6 flex justify-between items-center p-4 border-b border-amber-200">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 text-gray-600 bg-amber-50 rounded-lg border border-amber-200">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="text-left ml-2">
                    <h2 class="font-bold text-amber-800 text-sm md:text-lg" id="live-clock">Loading...</h2>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em]">ADMINISTRATOR</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="relative w-40 md:w-64 hidden sm:block">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="dashboard-search" placeholder="Cari nama buku..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-100 focus:outline-none focus:border-amber-500 transition-all text-xs">
                </div>
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm uppercase shrink-0 text-sm">
                    AP
                </div>
            </div>
        </div>

        <div class="relative mb-4 sm:hidden">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input type="text" id="dashboard-search-mobile" placeholder="Cari nama buku..." class="w-full pl-10 pr-4 py-3 rounded-xl border bg-white focus:outline-none focus:border-amber-500 transition-all text-xs shadow-sm">
        </div>
        
        <div class="header-gradient mb-6 fade-in flex justify-between items-center p-6 md:p-8">
            <div>
                <h1 class="text-xl md:text-2xl font-bold">Selamat Datang Kembali, <?= htmlspecialchars($nama_admin) ?>! 👋</h1>
                <p class="mt-1 opacity-90 text-xs md:text-sm">Pantau aktivitas perpustakaan hari ini secara real-time.</p>
            </div>
            <i class="fas fa-calendar-check text-4xl md:text-6xl opacity-20 hidden sm:block"></i>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-6 fade-in" style="animation-delay: 0.1s;">
            <div class="card border-l-4 border-l-amber-500 p-4 md:p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] md:text-xs font-bold text-gray-400 uppercase">Total Judul</p> 
                        <h3 class="text-lg md:text-2xl font-bold mt-1"><?= number_format($total_buku) ?></h3>
                    </div>
                    <div class="p-2 bg-amber-50 rounded-lg text-amber-600 text-xs md:text-base"><i class="fas fa-book"></i></div>
                </div>
            </div>
            <div class="card border-l-4 border-l-blue-500 p-4 md:p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] md:text-xs font-bold text-gray-400 uppercase">Dipinjam</p>
                        <h3 class="text-lg md:text-2xl font-bold mt-1"><?= $total_pinjam ?></h3>
                    </div>
                    <div class="p-2 bg-blue-50 rounded-lg text-blue-600 text-xs md:text-base"><i class="fas fa-exchange-alt"></i></div>
                </div>
            </div>
            <div class="card border-l-4 border-l-purple-500 p-4 md:p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] md:text-xs font-bold text-gray-400 uppercase">Anggota</p>
                        <h3 class="text-lg md:text-2xl font-bold mt-1"><?= $total_siswa ?></h3>
                    </div>
                    <div class="p-2 bg-purple-50 rounded-lg text-purple-600 text-xs md:text-base"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="card border-l-4 border-l-red-500 p-4 md:p-5 ">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] md:text-xs font-bold text-gray-400 uppercase">Piutang Denda</p>
                        <h3 class="text-lg md:text-xl font-bold mt-1 text-red-600">Rp <?= number_format($total_piutang_denda, 0, ',', '.') ?></h3>
                    </div>
                    <div class="p-2 bg-red-50 rounded-lg text-red-600 text-xs md:text-base"><i class="fas fa-exclamation-circle"></i></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-in" style="animation-delay: 0.2s;">
            
            <div class="lg:col-span-2 bg-white p-4 md:p-6 rounded-xl border border-amber-100 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-gray-700 text-sm md:text-base flex items-center">
                        <i class="fas fa-fire mr-2 text-orange-500"></i> Koleksi Terpopuler
                    </h3>
                    <a href="kelolabuku.php" class="text-xs font-bold text-amber-600 hover:underline">Lihat Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[500px]" id="table-populer">
                        <thead class="text-[10px] uppercase text-gray-400 border-b">
                            <tr>
                                <th class="pb-3">Judul Buku</th>
                                <th class="pb-3">Kategori</th>
                                <th class="pb-3 text-center">Stok</th>
                                <th class="pb-3 text-right">Dipinjam</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php while ($row = mysqli_fetch_assoc($query_populer)): ?>
                            <tr class="border-b last:border-none searchable-row hover:bg-amber-50/30">
                                <td class="py-3 font-bold text-gray-700 text-xs md:text-sm"><?= htmlspecialchars($row['judul_buku']) ?></td>
                                <td class="py-3 text-gray-500 text-xs md:text-sm"><?= htmlspecialchars($row['kategori']) ?></td>
                                <td class="py-3 text-center text-xs md:text-sm"><?= $row['stok'] ?></td>
                                <td class="py-3 text-right">
                                    <span class="bg-amber-100 text-amber-700 px-2 py-1 rounded-full text-[10px] font-bold"><?= $row['jumlah_pinjam'] ?>x</span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white p-4 md:p-6 rounded-xl border border-amber-100 shadow-sm">
                <h3 class="font-bold text-gray-700 text-sm md:text-base mb-4 flex items-center">
                    <i class="fas fa-history mr-2 text-blue-500"></i> Aktivitas Terkini
                </h3>
                <div class="space-y-4" id="list-aktivitas">
                    <?php if (mysqli_num_rows($query_aktivitas) > 0): ?>
                        <?php while ($row_akt = mysqli_fetch_assoc($query_aktivitas)): ?>
                        <div class="flex gap-3 items-start item-aktivitas border-b border-gray-50 pb-3 last:border-none last:pb-0">
                            <div class="w-2 h-2 mt-2 rounded-full <?= $row_akt['status'] == 'Dipinjam' ? 'bg-blue-500 ring-blue-100' : 'bg-green-500 ring-green-100' ?> ring-4 flex-shrink-0"></div>
                            <div class="flex-1">
                                <p class="text-xs font-bold text-gray-800"><?= htmlspecialchars($row_akt['nama_siswa']) ?></p>
                                <p class="text-[10px] text-gray-500 leading-tight mt-0.5"><?= $row_akt['status'] ?> "<?= htmlspecialchars($row_akt['judul_buku']) ?>"</p>
                                <p class="text-[9px] text-amber-600 mt-1 italic font-medium"><?= date('d M Y H:i', strtotime($row_akt['tanggalPinjam'])) ?></p>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center text-gray-400 text-xs italic py-10">Belum ada aktivitas.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // Fungsi sinkronisasi toggle sidebar mobile
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full');
            overlay.style.display = 'block';
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.style.display = 'none';
        }
    }

    $(document).ready(function(){
        // Fitur Live Search untuk desktop dan mobile
        $("#dashboard-search, #dashboard-search-mobile").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".item-aktivitas").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
            $(".searchable-row").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });

    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('live-clock').innerText = now.toLocaleDateString('id-ID', options);
    }
    setInterval(updateClock, 1000);
    updateClock();

    function confirmLogout() {
        if (confirm("Apakah Anda yakin ingin keluar?")) {
            window.location.href = "logout.php";
        }
    }
</script>

</body>
</html>