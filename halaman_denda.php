<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// --- LOGIKA PROSES BAYAR DENDA ---
if (isset($_GET['bayar_id'])) {
    $id_tampil = mysqli_real_escape_string($conn, $_GET['bayar_id']);
    $update = mysqli_query($conn, "UPDATE denda SET status = 'Lunas', total_denda = 0 WHERE id_denda = '$id_tampil'");
    if ($update) {
        header("Location: halaman_denda.php?pesan=pembayaran_sukses");
    } else {
        header("Location: halaman_denda.php?pesan=gagal");
    }
    exit();
}

$query_denda = mysqli_query($conn, "
    SELECT 
        d.id_denda AS id_tampil,
        s.nama_siswa,
        s.nisn,
        b.judul_buku,
        d.keterangan  AS alasan,
        d.total_denda AS nominal,
        d.tanggal_denda
    FROM denda d
    JOIN siswa s ON d.nisn = s.nisn
    JOIN buku b  ON d.id_buku = b.id_buku
    WHERE d.status = 'Belum Lunas' AND d.total_denda > 0
    ORDER BY d.id_denda DESC
");

// --- HITUNG TOTAL PIUTANG & JUMLAH PENUNGGAK ---
$q_total = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(total_denda) AS total, COUNT(*) AS jumlah
    FROM denda 
    WHERE status = 'Belum Lunas' AND total_denda > 0
"));
$total_piutang   = $q_total['total']  ?? 0;

$hari_ini_realtime = date('l, j F Y'); 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Denda - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; display:flex; flex-direction:column; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; text-decoration:none; transition:all .2s; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .icon-menu { width:24px; margin-right:12px; text-align: center; }
        .header-gradient { background: linear-gradient(135deg, #FFD700 0%, #DAA520 100%); padding:25px; border-radius:15px; color:#333; box-shadow: 0 4px 15px rgba(218, 165, 32, 0.2); }
        .fade-in { opacity:0; transform:translateY(20px); animation:fadeIn 0.6s forwards; }
        @keyframes fadeIn { to { opacity:1; transform:translateY(0); } }
        .denda-table th { background-color: #fdf2f2; color: #991b1b; }

        /* Baris bisa diklik */
        .row-clickable { cursor: pointer; transition: background 0.15s; }
        .row-clickable:hover { background: #fffbea !important; }
        .row-clickable.selected { background: #fef9c3 !important; outline: 2px solid #DAA520; }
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
            <a href="halaman_denda.php" class="nav-active"><i class="fas fa-money-bill-wave icon-menu"></i> Laporan Denda</a>
            <a href="halaman_laporan.php"><i class="fas fa-chart-line icon-menu"></i> Laporan</a>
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
            
            <div class="flex items-center justify-between sm:justify-end gap-3">
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Cari NIS atau Nama Siswa..."
                           class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 focus:outline-none focus:border-amber-500 transition-all text-xs">
                </div>
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm uppercase shrink-0 text-sm">
                    AP
                </div>
            </div>
        </div>

        <div class="header-gradient mb-6 md:mb-8 p-4 md:p-6 fade-in">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-800">Data Tunggakan Denda 💸</h1>
                    <p class="mt-1 opacity-90 text-xs md:text-sm text-gray-700 font-medium">Semua denda keterlambatan yang belum dilunasi.</p>
                </div>
                <div class="bg-white/80 rounded-xl px-4 py-2 md:px-5 md:py-3 shadow-inner text-center min-w-[130px] md:min-w-[150px] w-full sm:w-auto">
                    <p class="text-[10px] md:text-xs text-gray-500 uppercase tracking-widest font-semibold">Total Denda</p>
                    <p class="text-xl md:text-2xl font-black text-red-700">Rp <?= number_format($total_piutang, 0, ',', '.') ?></p>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'pembayaran_sukses'): ?>
            <div class="mb-4 p-4 bg-green-500 text-white rounded-lg font-bold shadow-md text-sm fade-in flex items-center justify-between">
                <span><i class="fas fa-check-circle mr-2 text-base"></i> Pembayaran denda berhasil dilunaskan!</span>
                <button onclick="this.parentElement.remove()" class="text-white opacity-75 hover:opacity-100"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal'): ?>
            <div class="mb-4 p-4 bg-red-500 text-white rounded-lg font-bold shadow-md text-sm fade-in flex items-center justify-between">
                <span><i class="fas fa-times-circle mr-2 text-base"></i> Gagal memproses pembayaran. Silakan coba lagi.</span>
                <button onclick="this.parentElement.remove()" class="text-white opacity-75 hover:opacity-100"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100 fade-in" style="animation-delay: 0.2s;">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3">
                <h3 class="font-bold text-gray-700 text-sm md:text-base flex items-center gap-2">
                    <i class="fas fa-list-ul text-amber-500"></i> Daftar Tagihan Denda
                </h3>
                <button onclick="window.open('cetak_denda.php', '_blank')"
                        class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white px-4 py-2.5 rounded-lg text-xs md:text-sm font-bold transition-all shadow-md flex items-center justify-center gap-2">
                    <i class="fas fa-print"></i> Cetak Laporan
                </button>
            </div>

            <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[800px] text-left denda-table" id="dendaTable">
                    <thead>
                        <tr class="border-b">
                            <th class="p-3.5 font-semibold text-xs uppercase tracking-widest text-center w-12">No.</th>
                            <th class="p-3.5 font-semibold text-xs uppercase">Siswa / NIS</th>
                            <th class="p-3.5 font-semibold text-xs uppercase">Buku</th>
                            <th class="p-3.5 font-semibold text-xs uppercase text-center">Keterangan</th>
                            <th class="p-3.5 font-semibold text-xs uppercase text-center">Tgl Denda</th>
                            <th class="p-3.5 font-semibold text-xs uppercase">Total Denda</th>
                            <th class="p-3.5 font-semibold text-xs uppercase text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-xs md:text-sm">
                        <?php if (mysqli_num_rows($query_denda) > 0):
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($query_denda)): ?>
                        <tr class="row-clickable hover:bg-amber-50/50 transition-colors">
                            <td class="p-3.5 text-center font-bold text-gray-400"><?= $no++ ?></td>
                            <td class="p-3.5">
                                <div class="font-bold text-gray-800"><?= htmlspecialchars($row['nama_siswa']) ?></div>
                                <div class="text-[10px] text-amber-600 font-bold tracking-tight">NISN: <?= $row['nisn'] ?></div>
                            </td>
                            <td class="p-3.5">
                                <div class="italic text-gray-600 text-xs font-medium">"<?= htmlspecialchars($row['judul_buku']) ?>"</div>
                            </td>
                            <td class="p-3.5 text-center">
                                <span class="px-2.5 py-0.5 bg-red-100 text-red-700 rounded-full text-[9px] md:text-[10px] font-bold uppercase whitespace-nowrap">
                                    <?= htmlspecialchars($row['alasan']) ?>
                                </span>
                            </td>
                            <td class="p-3.5 text-center text-xs text-gray-500 whitespace-nowrap">
                                <?= date('d/m/Y', strtotime($row['tanggal_denda'])) ?>
                            </td>
                            <td class="p-3.5 font-bold text-red-600 whitespace-nowrap">Rp <?= number_format($row['nominal'], 0, ',', '.') ?></td>
                            <td class="p-3.5 text-center">
                                <button onclick="prosesBayar('<?= $row['id_tampil'] ?>', '<?= addslashes($row['nama_siswa']) ?>', '<?= $row['nominal'] ?>')"
                                        class="bg-amber-500 text-white px-3 py-2 rounded-lg text-xs font-bold hover:bg-amber-600 shadow-sm transition-all active:scale-95 flex items-center gap-1 mx-auto whitespace-nowrap">
                                    <i class="fas fa-coins"></i> Lunaskan
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="flex flex-col items-center justify-center opacity-40">
                                    <i class="fas fa-check-circle text-5xl mb-3 text-green-500"></i>
                                    <p class="italic font-medium text-gray-500 text-base md:text-lg">Semua tagihan lunas!</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
    // ===== TOGGLE MOBILE SIDEBAR =====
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

    // ===== SEARCH FILTER =====
    function filterTable() {
        let input = document.getElementById("searchInput").value.toUpperCase();
        let rows  = document.querySelectorAll("#dendaTable tbody tr");
        rows.forEach(row => {
            // Abaikan jika baris kosong/pesan lunas
            if(row.cells.length > 1) {
                row.style.display = row.innerText.toUpperCase().indexOf(input) > -1 ? "" : "none";
            }
        });
    }

    // ===== PROSES PEMBAYARAN =====
    function prosesBayar(id, nama, jumlah) {
        const formattedAmount = new Intl.NumberFormat('id-ID').format(jumlah);
        if (confirm("Apakah Anda yakin ingin melunaskan denda " + nama + " sebesar Rp " + formattedAmount + "?")) {
            window.location.href = "halaman_denda.php?bayar_id=" + id;
        }
    }

    // ===== LOGOUT =====
    function confirmLogout() {
        if (confirm("Yakin ingin keluar?")) window.location.href = "logout.php";
    }

    // ===== REALTIME CLOCK =====
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
        document.getElementById('realtime-clock').innerText = now.toLocaleDateString('id-ID', options).replace(/,/g, '');
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Membersihkan parameter URL setelah aksi agar halaman bersih waktu di-refresh
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('pesan')) {
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 1500);
    }
</script>

</body>
</html>