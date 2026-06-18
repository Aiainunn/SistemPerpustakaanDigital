<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// --- 1. SET TIMEZONE ---
date_default_timezone_set('Asia/Jakarta');
$hari_ini = date('Y-m-d');
mysqli_query($conn, "SET time_zone = '+07:00'");

// --- 2. LOGIKA PROSES PENGEMBALIAN ---
if (isset($_POST['proses_kembali'])) {
    $id_pinjam = mysqli_real_escape_string($conn, $_POST['trx_id']);
    $tgl_kembali = $hari_ini;

    $cek_pinjam = mysqli_query($conn, "SELECT * FROM peminjaman WHERE idPeminjaman = '$id_pinjam' AND status = 'Dipinjam'");
    
    if (mysqli_num_rows($cek_pinjam) > 0) {
        $data = mysqli_fetch_assoc($cek_pinjam);
        $id_buku   = $data['id_buku'];
        $tgl_pinjam = $data['tanggalPinjam'];

        // --- 3. HITUNG DENDA (Batas Pinjam 7 Hari) ---
        $denda = 0;
        $tgl1 = new DateTime($tgl_pinjam);
        $tgl2 = new DateTime($tgl_kembali);
        $selisih = $tgl1->diff($tgl2)->days;

        if ($selisih > 7) {
            $hari_terlambat = $selisih - 7;
            $denda = $hari_terlambat * 1000;
            $keterangan = "Terlambat $hari_terlambat Hari";
        } else {
            $keterangan = "Tepat Waktu";
        }

        // --- 4. CARI ID PENGEMBALIAN BARU ---
        $q_id  = mysqli_query($conn, "SELECT MAX(idPengembalian) as max_id FROM pengembalian");
        $d_id  = mysqli_fetch_assoc($q_id);
        $new_id_kembali = ($d_id['max_id'] ?? 0) + 1;

        // --- 5. UPDATE DATABASE ---
        mysqli_query($conn, "UPDATE peminjaman SET status = 'Dikembalikan' WHERE idPeminjaman = '$id_pinjam'");
        
        $query_insert = "INSERT INTO pengembalian (idPengembalian, tanggalPengembalian, prosesPengembalian, idPeminjaman, tanggal_Pinjam, denda) 
                         VALUES ('$new_id_kembali', '$tgl_kembali', '$keterangan', '$id_pinjam', '$tgl_pinjam', '$denda')";
        
        if (mysqli_query($conn, $query_insert)) {
            mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku = '$id_buku'");
            $msg = "Berhasil! Buku Kembali. " . ($denda > 0 ? "Denda: Rp " . number_format($denda, 0, ',', '.') : "Tepat Waktu.");
            header("Location: halaman_pengembalian.php?pesan=" . urlencode($msg));
            exit();
        } else {
            die("Gagal simpan data pengembalian: " . mysqli_error($conn));
        }

    } else {
        header("Location: halaman_pengembalian.php?error=ID TRX #$id_pinjam tidak ditemukan atau sudah dikembalikan.");
        exit();
    }
}

// --- 6. AMBIL DATA AKTIF (dengan nomor urut via variabel PHP) ---
$query_aktif = mysqli_query($conn, "
    SELECT p.idPeminjaman, p.tanggalPinjam, p.tanggalKembali, p.status,
           s.nama_siswa, b.judul_buku,
           DATEDIFF(CURDATE(), p.tanggalKembali) AS hari_terlambat
    FROM peminjaman p 
    JOIN siswa s ON p.nisn = s.nisn 
    JOIN buku b ON p.id_buku = b.id_buku 
    WHERE p.status = 'Dipinjam' 
    ORDER BY p.idPeminjaman ASC
");

$total_belum_kembali = mysqli_num_rows($query_aktif);
$hari_ini_realtime   = date('l, j F Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F5F5DC; color: #333; }
        .sidebar { width: 260px; background: #FFFFFF; min-height: 100vh; border-right: 1px solid #DAA520; display: flex; flex-direction: column; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display: flex; align-items: center; padding: 12px 20px; margin-bottom: 4px; border-radius: 8px; color: #333; text-decoration: none; transition: all .2s; }
        .sidebar a:hover, .nav-active { background: #FFD700; color: #000 !important; font-weight: 600; transform: translateX(3px); }
        .header-gradient { background: linear-gradient(135deg, #FFD700 0%, #DAA520 100%); padding: 25px; border-radius: 15px; color: #333; }
        .fade-in { opacity: 0; transform: translateY(20px); animation: fadeIn 0.6s forwards; }
        @keyframes fadeIn { to { opacity: 1; transform: translateY(0); } }

        /* Baris tabel bisa diklik */
        .row-clickable { cursor: pointer; transition: background 0.15s; }
        .row-clickable:hover { background: #fffbea !important; }
        .row-clickable.selected { background: #fef9c3 !important; outline: 2px solid #DAA520; }

        /* Badge terlambat */
        .badge-terlambat { background: #fee2e2; color: #b91c1c; padding: 2px 8px; border-radius: 99px; font-size: 10px; font-weight: 700; }
        .badge-aman      { background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 99px; font-size: 10px; font-weight: 700; }

        /* Input highlight saat row dipilih */
        input[name="trx_id"]:focus { border-color: #DAA520; box-shadow: 0 0 0 2px #fde68a; }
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
                    <p class="text-[10px] text-amber-600 font-semibold uppercase tracking-widest">Library Digital</p>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-amber-600 p-2 text-xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="space-y-1 mt-4 flex-1 overflow-y-auto">
            <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt w-6"></i> Dashboard</a>
            <a href="kelolasiswa.php"><i class="fas fa-users w-6"></i> Kelola Siswa</a>
            <a href="kelolabuku.php"><i class="fas fa-book w-6"></i> Kelola Buku</a>
            <a href="peminjaman.php"><i class="fas fa-handshake w-6"></i> Peminjaman</a>
            <a href="halaman_pengembalian.php" class="nav-active"><i class="fas fa-undo-alt w-6"></i> Pengembalian</a>
            <a href="halaman_denda.php"><i class="fas fa-money-bill-wave w-6"></i> Laporan Denda</a>
            <a href="halaman_laporan.php"><i class="fas fa-chart-line w-6"></i> Laporan</a>
        </nav>
        <div class="pt-4 border-t mt-auto">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold hover:bg-red-600 flex items-center justify-center gap-2">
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
            <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm uppercase shrink-0 text-sm">
                AP
            </div>
        </div>

        <div class="header-gradient mb-6 fade-in shadow-md flex items-center justify-between flex-wrap gap-4 p-4 md:p-6">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-gray-800">Manajemen Pengembalian Buku</h1>
                <p class="mt-1 opacity-90 text-xs md:text-sm">Validasi pengembalian dan hitung denda secara otomatis.</p>
            </div>
            <div class="bg-white/80 rounded-xl px-4 py-2 md:px-5 md:py-3 shadow-inner text-center min-w-[120px] md:min-w-[150px] w-full sm:w-auto">
                <p class="text-[10px] md:text-xs text-gray-500 uppercase tracking-widest font-semibold">Belum dikembalikan</p>
                <p class="text-xl md:text-2xl font-bold text-red-700"><?= $total_belum_kembali ?></p>
            </div>
        </div>

        <?php if (isset($_GET['pesan'])): ?>
            <div class="mb-6 p-4 bg-green-500 text-white rounded-lg shadow-md font-bold text-sm fade-in flex items-center justify-between">
                <span><i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_GET['pesan']) ?></span>
                <button onclick="this.parentElement.remove()" class="text-white opacity-70 hover:opacity-100 ml-2"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="mb-6 p-4 bg-red-500 text-white rounded-lg shadow-md font-bold text-sm fade-in flex items-center justify-between">
                <span><i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($_GET['error']) ?></span>
                <button onclick="this.parentElement.remove()" class="text-white opacity-70 hover:opacity-100 ml-2"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="space-y-6 md:space-y-8">

            <div class="fade-in">
                <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-amber-100">
                    <h3 class="font-bold mb-1 text-gray-700 text-sm md:text-base flex items-center">
                        <i class="fas fa-file-import mr-2 text-amber-500"></i> Proses Pengembalian
                    </h3>
                    <p class="text-[11px] md:text-xs text-gray-400 mb-4">Klik baris di tabel bawah untuk mengisi ID otomatis, atau ketik manual secara langsung.</p>
                    
                    <form action="" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end" id="form-kembali">
                        <div class="md:col-span-1">
                            <label class="text-[10px] md:text-xs font-bold text-gray-500 block mb-1 uppercase">ID Peminjaman</label>
                            <input type="number" name="trx_id" id="input-trx" required
                                   placeholder="Klik tabel di bawah atau isi manual..."
                                   class="w-full border p-3 rounded-lg focus:ring-2 focus:ring-amber-400 outline-none text-xs md:text-sm transition-all">
                        </div>
                        
                        <div class="md:col-span-1">
                            <div id="preview-info" class="hidden bg-amber-50 border border-amber-200 rounded-lg p-2.5 text-[11px] md:text-xs space-y-0.5 h-[50px] flex-col justify-center">
                                <p class="font-bold text-amber-700 truncate" id="prev-nama">-</p>
                                <p class="text-gray-600 truncate" id="prev-buku">-</p>
                                <div class="flex justify-between items-center gap-2">
                                    <p class="text-gray-500 text-[10px]" id="prev-tgl">-</p>
                                    <p id="prev-status-badge"></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="md:col-span-1">
                            <button type="submit" name="proses_kembali"
                                    class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold h-[50px] rounded-lg shadow-lg active:scale-95 transition-all text-xs md:text-sm flex items-center justify-center">
                                <i class="fas fa-check-circle mr-2"></i> Konfirmasi Kembali Buku
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="fade-in">
                <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-4 gap-2">
                        <h3 class="font-bold text-gray-700 uppercase text-[11px] md:text-xs tracking-widest">
                            Daftar Buku Belum Kembali
                        </h3>
                        <span class="text-[10px] md:text-xs text-gray-400 italic shrink-0">
                            <i class="fas fa-hand-pointer mr-1"></i> Klik baris untuk memilih data
                        </span>
                    </div>
                    
                    <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                        <table class="w-full min-w-[750px] text-left border-collapse text-xs" id="tabel-pinjam">
                            <thead>
                                <tr class="bg-amber-50 text-amber-900 border-b font-bold">
                                    <th class="p-3 text-center w-12">No.</th>
                                    <th class="p-3">Siswa</th>
                                    <th class="p-3">Judul Buku</th>
                                    <th class="p-3 text-center">Tgl Pinjam</th>
                                    <th class="p-3 text-center">Batas Kembali</th>
                                    <th class="p-3 text-center">Status Sisa Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if ($total_belum_kembali > 0):
                                    $no = 1;
                                    mysqli_data_seek($query_aktif, 0);
                                    while ($row = mysqli_fetch_assoc($query_aktif)):
                                        $terlambat   = (int)$row['hari_terlambat'];
                                        $is_terlambat = $terlambat > 0;
                                ?>
                                <tr class="row-clickable"
                                    data-id="<?= $row['idPeminjaman'] ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_siswa']) ?>"
                                    data-buku="<?= htmlspecialchars($row['judul_buku']) ?>"
                                    data-pinjam="<?= $row['tanggalPinjam'] ?>"
                                    data-batas="<?= $row['tanggalKembali'] ?>"
                                    data-terlambat="<?= $terlambat ?>">
                                    <td class="p-3 text-center font-bold text-gray-400"><?= $no++ ?></td>
                                    <td class="p-3 font-bold text-gray-700"><?= htmlspecialchars($row['nama_siswa']) ?></td>
                                    <td class="p-3 italic text-gray-600">"<?= htmlspecialchars($row['judul_buku']) ?>"</td>
                                    <td class="p-3 text-center whitespace-nowrap"><?= $row['tanggalPinjam'] ?></td>
                                    <td class="p-3 text-center whitespace-nowrap"><?= $row['tanggalKembali'] ?></td>
                                    <td class="p-3 text-center whitespace-nowrap">
                                        <?php if ($is_terlambat): ?>
                                            <span class="badge-terlambat">Terlambat <?= $terlambat ?> hr</span>
                                        <?php else: ?>
                                            <span class="badge-aman">Aman</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="6" class="p-10 text-center text-gray-400 italic">
                                        <i class="fas fa-check-circle text-green-400 mr-2 text-xl"></i>
                                        Semua buku sudah dikembalikan.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div></main>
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

    // ===== REALTIME CLOCK =====
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('realtime-clock').innerText = now.toLocaleDateString('id-ID', options);
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ===== KLIK BARIS TABEL → ISI INPUT + PREVIEW =====
    const rows        = document.querySelectorAll('.row-clickable');
    const inputTrx    = document.getElementById('input-trx');
    const previewBox  = document.getElementById('preview-info');
    const placeholder = document.getElementById('preview-placeholder');
    const prevNama    = document.getElementById('prev-nama');
    const prevBuku    = document.getElementById('prev-buku');
    const prevTgl     = document.getElementById('prev-tgl');
    const prevStatus  = document.getElementById('prev-status-badge');

    rows.forEach(row => {
        row.addEventListener('click', function () {
            rows.forEach(r => r.classList.remove('selected'));
            this.classList.add('selected');

            const id        = this.dataset.id;
            const nama      = this.dataset.nama;
            const buku      = this.dataset.buku;
            const pinjam    = this.dataset.pinjam;
            const batas     = this.dataset.batas;
            const terlambat = parseInt(this.dataset.terlambat);

            inputTrx.value = id;
            inputTrx.focus();

            prevNama.textContent  = nama;
            prevBuku.textContent  = '📖 ' + buku;
            prevTgl.textContent   = `Limit: ${batas}`;

            if (terlambat > 0) {
                const denda = terlambat * 1000;
                prevStatus.innerHTML = `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">⚠️ Rp ${denda.toLocaleString('id-ID')}</span>`;
            } else {
                prevStatus.innerHTML = `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700">✅ Aman</span>`;
            }

            placeholder.classList.add('hidden');
            previewBox.classList.remove('hidden');
            
            // Pada mobile layar kecil, auto-scroll ke form atas sewaktu baris diklik
            if(window.innerWidth < 768) {
                document.getElementById('form-kembali').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    // Menghilangkan parameter URL pesan agar rapi jika di-refresh
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('pesan') || urlParams.has('error')) {
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 1200);
    }

    // ===== LOGOUT =====
    function confirmLogout() {
        if (confirm("Yakin ingin keluar?")) window.location.href = "logout.php";
    }
</script>

</body>
</html>