<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

date_default_timezone_set('Asia/Jakarta'); 
$hari_ini = date('Y-m-d');
mysqli_query($conn, "SET time_zone = '+07:00'");

// --- 2. LOGIKA PROSES SIMPAN TRANSAKSI (DENGAN VALIDASI STOK) ---
if (isset($_POST['simpan_transaksi'])) {
    $nisn = mysqli_real_escape_string($conn, $_POST['nisn']);
    $id_buku = mysqli_real_escape_string($conn, $_POST['id_buku']);
    $qty = (int)$_POST['qty'];
    $status = "Dipinjam";
    
    $cek_stok = mysqli_query($conn, "SELECT stok, judul_buku FROM buku WHERE id_buku = '$id_buku'");
    $data_buku = mysqli_fetch_assoc($cek_stok);

    if ($data_buku['stok'] < $qty) {
        header("Location: peminjaman.php?pesan=stok_kurang&judul=".urlencode($data_buku['judul_buku']));
        exit();
    } else {
        $id_pustakawan = $_SESSION['id_pustakawan'] ?? 1;
        $cek_id = mysqli_query($conn, "SELECT MAX(idPeminjaman) as max_id FROM peminjaman");
        $data_id = mysqli_fetch_assoc($cek_id);
        $new_id = $data_id['max_id'] + 1;

        $query_simpan = "INSERT INTO peminjaman (idPeminjaman, tanggalPinjam, tanggalKembali, status, nisn, id_buku, jumlah) 
                         VALUES ('$new_id', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), '$status', '$nisn', '$id_buku', '$qty')";
        
        if (mysqli_query($conn, $query_simpan)) {
            mysqli_query($conn, "UPDATE buku SET stok = stok - $qty WHERE id_buku = '$id_buku'");
            header("Location: peminjaman.php?pesan=berhasil");
            exit();
        } else {
            die("Gagal simpan ke database: " . mysqli_error($conn));
        }
    }
}

// --- 3. LOGIKA PENGEMBALIAN CEPAT ---
if (isset($_GET['kembali'])) {
    $id_pinjam = mysqli_real_escape_string($conn, $_GET['kembali']);
    $id_buku = mysqli_real_escape_string($conn, $_GET['buku']);
    
    $res_qty = mysqli_query($conn, "SELECT jumlah FROM peminjaman WHERE idPeminjaman = '$id_pinjam'");
    $data_qty = mysqli_fetch_assoc($res_qty);
    $qty_balik = $data_qty['jumlah'];

    mysqli_query($conn, "UPDATE peminjaman SET status = 'Dikembalikan', tanggalKembali = NOW() WHERE idPeminjaman = '$id_pinjam'");
    mysqli_query($conn, "UPDATE buku SET stok = stok + $qty_balik WHERE id_buku = '$id_buku'");
    
    header("Location: peminjaman.php?pesan=kembali");
    exit();
}

// --- 4. AMBIL DATA ---
$res_pinjam = mysqli_query($conn, "SELECT p.*, s.nama_siswa, b.judul_buku 
                                    FROM peminjaman p 
                                    JOIN siswa s ON p.nisn = s.nisn 
                                    JOIN buku b ON p.id_buku = b.id_buku 
                                    WHERE DATE(p.tanggalPinjam) = '$hari_ini'
                                    ORDER BY p.idPeminjaman DESC");

$stat_stok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok) as total FROM buku"));
$stat_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'Dipinjam' AND DATE(tanggalPinjam) = '$hari_ini'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; transition:all .2s; text-decoration:none; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .icon-menu { width:24px; margin-right:12px; text-align: center; }
        .card { background:#FFFFFF; border-radius:12px; padding:20px; border: 1px solid rgba(218, 165, 32, 0.2); }
        .fade-in { opacity:0; transform:translateY(20px); animation:fadeIn 0.6s forwards; }
        @keyframes fadeIn { to { opacity:1; transform:translateY(0); } }
        #toast { position: fixed; bottom: 20px; right: 20px; z-index: 110; transition: all 0.5s; transform: translateY(100px); opacity: 0; }
        #toast.show { transform: translateY(0); opacity: 1; }
        .select2-container--default .select2-selection--single { height: 44px !important; padding: 8px !important; border-radius: 8px !important; border-color: #e5e7eb !important; }
        .select2-container { width: 100% !important; }
    </style>
</head>
<body class="overflow-x-hidden">

<div class="flex flex-col lg:flex-row min-h-screen">
    
    <div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden"></div>

    <aside id="sidebarMenu" class="sidebar p-4 flex flex-col -translate-x-full lg:translate-x-0">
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
            <a href="peminjaman.php" class="nav-active"><i class="fas fa-handshake icon-menu"></i> Peminjaman</a>
            <a href="halaman_pengembalian.php"><i class="fas fa-undo-alt icon-menu"></i> Pengembalian</a>
            <a href="halaman_denda.php"><i class="fas fa-money-bill-wave icon-menu"></i> Laporan Denda</a>
            <a href="halaman_laporan.php"><i class="fas fa-chart-line icon-menu"></i> Laporan</a>
        </nav>

        <div class="pt-4 border-t border-amber-100 mt-auto">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold hover:bg-red-600 transition-all flex items-center justify-center gap-2 shadow-sm">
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
                    <h2 class="font-bold text-amber-800 text-sm md:text-lg" id="live-clock"></h2>
                    <p class="text-[9px] md:text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em]">ADMINISTRATOR</p>
                </div>
            </div>
            
            <div class="flex items-center justify-between sm:justify-end gap-3 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchTrx" placeholder="Cari nama Siswa atau Buku..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-100 focus:outline-none focus:border-amber-500 transition-all text-xs">
                </div>
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm shrink-0">
                    AP
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-6 md:mb-8 fade-in">
            <div class="card border-l-4 border-l-green-500">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Stok Buku</p>
                        <h2 class="text-xl md:text-2xl font-bold"><?= $stat_stok['total'] ?></h2>
                    </div>
                    <i class="fas fa-check-circle text-green-500 opacity-30 text-2xl"></i>
                </div>
            </div>
            <div class="card border-l-4 border-l-amber-500">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Pinjam Hari Ini</p>
                        <h2 class="text-xl md:text-2xl font-bold"><?= $stat_aktif['total'] ?></h2>
                    </div>
                    <i class="fas fa-bookmark text-amber-500 opacity-30 text-2xl"></i>
                </div>
            </div>
            <div class="card border-l-4 border-l-blue-500 sm:col-span-2">
                <div class="flex justify-between items-center text-blue-700">
                    <div>
                        <p class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Informasi</p>
                        <h2 class="text-sm md:text-base font-bold">Data Hari Ini: <?= date('d F Y', strtotime($hari_ini)) ?></h2>
                    </div>
                    <i class="fas fa-info-circle opacity-30 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white p-4 md:p-8 rounded-xl shadow-sm mb-6 md:mb-8 border border-amber-100 fade-in">
            <h2 class="text-lg md:text-xl font-bold mb-6 text-gray-800 flex items-center">
                <i class="fas fa-plus-circle mr-3 text-amber-500"></i> Entry Peminjaman Baru
            </h2>
            <form action="" method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Pilih Siswa</label>
                        <select name="nisn" id="select-siswa" required class="w-full">
                            <option value="">-- Cari Nama Siswa --</option>
                            <?php 
                            $siswa_list = mysqli_query($conn, "SELECT nisn, nama_siswa FROM siswa ORDER BY nama_siswa ASC");
                            while($s = mysqli_fetch_assoc($siswa_list)) {
                                echo "<option value='".$s['nisn']."'>".$s['nama_siswa']." (".$s['nisn'].")</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Pilih Buku</label>
                        <select name="id_buku" id="select-buku" required class="w-full">
                            <option value="">-- Cari Judul Buku --</option>
                            <?php 
                            $buku_list = mysqli_query($conn, "SELECT id_buku, judul_buku, stok FROM buku WHERE stok > 0 ORDER BY judul_buku ASC");
                            while($b = mysqli_fetch_assoc($buku_list)) {
                                echo "<option value='".$b['id_buku']."'>".$b['judul_buku']." (Stok: ".$b['stok'].")</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Jumlah Pinjam</label>
                        <input type="number" name="qty" min="1" value="1" required class="w-full p-[10px] rounded-lg border border-gray-300 focus:outline-none focus:border-amber-500 h-[44px] text-sm">
                    </div>
                    <div>
                        <button type="submit" name="simpan_transaksi" class="w-full bg-amber-500 text-white p-3 rounded-lg font-bold shadow-lg hover:bg-amber-600 transition-all h-[44px] text-sm flex items-center justify-center">
                            <i class="fas fa-save mr-2"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-amber-100 fade-in">
            <h2 class="text-base md:text-lg font-bold text-gray-800 mb-6">Daftar Peminjaman Hari Ini</h2>
            
            <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[750px] text-left border-collapse" id="tablePinjam">
                    <thead>
                        <tr class="bg-amber-50 text-amber-900 text-[11px] uppercase font-bold border-b border-amber-100">
                            <th class="p-4">ID TRX</th>
                            <th class="p-4">Nama Siswa</th>
                            <th class="p-4">Judul Buku</th>
                            <th class="p-4 text-center">Jumlah</th>
                            <th class="p-4 text-center">Tgl. Pinjam</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-gray-50">
                        <?php if(mysqli_num_rows($res_pinjam) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($res_pinjam)): ?>
                            <tr class="hover:bg-amber-50/50 transition trx-row">
                                <td class="p-4 font-mono text-[11px] text-gray-400">#TRX-<?= $row['idPeminjaman'] ?></td>
                                <td class="p-4 font-bold text-gray-800"><?= $row['nama_siswa'] ?></td>
                                <td class="p-4 text-gray-600 italic">"<?= $row['judul_buku'] ?>"</td>
                                <td class="p-4 text-center font-bold text-amber-600"><?= $row['jumlah'] ?></td>
                                <td class="p-4 text-center text-xs"><?= $row['tanggalPinjam'] ?></td>
                                <td class="p-4 text-center">
                                    <span class="<?= ($row['status'] == 'Dipinjam') ? 'bg-blue-100 text-blue-600' : 'bg-green-100 text-green-600' ?> px-3 py-1 rounded-full font-bold text-[10px] uppercase">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <?php if($row['status'] == 'Dipinjam'): ?>
                                        <a href="peminjaman.php?kembali=<?= $row['idPeminjaman'] ?>&buku=<?= $row['id_buku'] ?>" 
                                           onclick="return confirm('Kembalikan <?= $row['jumlah'] ?> buku ini?')" 
                                           class="text-emerald-500 hover:bg-emerald-50 p-2 rounded-lg transition-all text-xs inline-block font-semibold"><i class="fas fa-undo-alt mr-1"></i> Kembali</a>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs italic"><i class="fas fa-check-double mr-1"></i> Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="p-10 text-center text-gray-400 italic">Belum ada transaksi hari ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="toast" class="bg-gray-900 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 w-[calc(100%-40px)] sm:w-auto max-w-md">
    <i id="toastIcon" class="fas fa-check-circle text-green-400"></i>
    <span id="toastMsg" class="text-sm">Transaksi Berhasil!</span>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#select-siswa').select2({ placeholder: "-- Ketik Nama Siswa --", allowClear: true });
        $('#select-buku').select2({ placeholder: "-- Ketik Judul Buku --", allowClear: true });
        
        $("#searchTrx").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".trx-row").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });

    // --- TOGGLE SIDEBAR MOBILE ---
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

    // --- LIVE CLOCK ---
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('live-clock').innerText = now.toLocaleDateString('id-ID', options);
    }
    setInterval(updateClock, 1000);
    updateClock();

    function confirmLogout() {
        if(confirm("Keluar dari sistem?")) window.location.href = "logout.php";
    }

    // --- TOAST CONTROL ---
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('pesan')) {
        const toast = document.getElementById('toast');
        const msg = urlParams.get('pesan');
        const toastMsg = document.getElementById('toastMsg');
        const toastIcon = document.getElementById('toastIcon');

        if(msg == 'berhasil') {
            toastMsg.innerText = "Peminjaman Berhasil Disimpan!";
        } else if(msg == 'kembali') {
            toastMsg.innerText = "Buku Berhasil Dikembalikan!";
        } else if(msg == 'stok_kurang') {
            toastMsg.innerText = "Gagal! Stok buku tidak mencukupi.";
            toast.classList.replace('bg-gray-900', 'bg-red-600');
            toastIcon.classList.replace('fa-check-circle', 'fa-exclamation-triangle');
            toastIcon.classList.replace('text-green-400', 'text-white');
        }
        
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 4000);
        // Bersihkan parameter tanpa refresh halaman
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
</body>
</html>