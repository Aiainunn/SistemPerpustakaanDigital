<?php
session_start();
// 1. Validasi Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login_siswa") {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php'; 

// 2. Data User dari Session
$nama_user  = $_SESSION['nama']  ?? 'Siswa';
$nisn_user  = $_SESSION['nisn']  ?? '';
$kelas_user = $_SESSION['kelas'] ?? 'Siswa SMKN 1 KAMAL';
$inisial    = strtoupper(substr($nama_user, 0, 1));
$nama_depan = explode(' ', $nama_user)[0];

// 3. Ambil Data Buku
$query_buku = mysqli_query($conn, "SELECT * FROM buku");
$books_db   = [];

$default_images = [
    "http://localhost/perpussmkn1kamal/images/buku_1776251962.jpg",
    "https://iotvnaw69daj.i.optimole.com/cb:n2y9~6666f/w:716/h:1072/q:mauto/f:avif/https://www.codeinwp.com/wp-content/uploads/2021/04/HTML-CSS-and-JavaScript.jpg",
    "https://press.umsida.ac.id/public/journals/7/article_162_cover_en_US.jpg",
    "https://img.lazcdn.com/g/p/b41dc67157098d2a0138f6885045a05d.jpg_720x720q80.jpg",
    "https://imgv2-2-f.scribdassets.com/img/document/867719040/original/2048b3971d/1?v=1"
];

while ($b = mysqli_fetch_assoc($query_buku)) {
    if (!empty($b['gambar']) && file_exists("images/" . $b['gambar'])) {
        $b['url_gambar'] = "images/" . $b['gambar'];
    } else {
        $b['url_gambar'] = $default_images[array_rand($default_images)];
    }
    $b['stok'] = (int)$b['stok']; 
    $books_db[] = $b;
}

// 4. Hitung jumlah buku sedang dipinjam
$q_count       = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM peminjaman WHERE nisn = '$nisn_user' AND status = 'Dipinjam'");
$res_count     = mysqli_fetch_assoc($q_count);
$jumlah_pinjam = $res_count['total'] ?? 0;

// =====================================================================
// 5. Hitung Total Tagihan Denda (SEMUA denda, lunas maupun belum lunas)
// PERBAIKAN: Hapus filter status = 'Belum Lunas' agar menampilkan
// total keseluruhan denda yang pernah diperoleh siswa.
// =====================================================================
$q_denda           = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(total_denda) AS total 
    FROM denda 
    WHERE nisn = '$nisn_user' AND total_denda > 0
"));
$total_tagihan_denda = $q_denda['total'] ?? 0;

// 6. Default Section
$active_section = 'dashboard';
if (isset($_GET['pesan']) && $_GET['pesan'] == 'pinjam_berhasil') {
    $active_section = 'buku-dipinjam';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - SMKN 1 KAMAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F5F5DC; overflow: hidden; }
        .sidebar-link { display: flex; align-items: center; padding: 12px 20px; margin: 5px 15px; border-radius: 12px; color: #666; transition: 0.3s; cursor: pointer; text-decoration: none; }
        .nav-active { background: #FFD700 !important; color: #000 !important; font-weight: 700; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }
        #sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 40; }
        .section-content { display: none; animation: fadeIn 0.3s ease; }
        .section-active { display: block !important; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="flex h-screen">

    <div id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <aside id="sidebar" class="fixed md:static w-64 bg-white border-r border-amber-200 h-full flex flex-col shadow-xl z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300">
        <div class="p-6 border-b flex items-center gap-3 h-24">
            <img src="images/logo.png" class="h-10" alt="Logo">
            <div>                
                <h1 class="font-bold text-xs text-gray-800 uppercase">SMKN 1 KAMAL</h1>
                <p class="text-[9px] text-amber-600 font-bold tracking-widest uppercase">Library Digital</p>
            </div>
        </div>
        <nav class="mt-6 flex-1">
            <div onclick="showSection('dashboard')" id="link-dashboard" class="sidebar-link nav-active">
                <i class="fas fa-th-large w-6"></i> <span class="ml-3">Dashboard</span>
            </div>
            <div onclick="showSection('cari-buku')" id="link-cari-buku" class="sidebar-link">
                <i class="fas fa-search w-6"></i> <span class="ml-3">Cari Buku</span>
            </div>
            <div onclick="showSection('buku-dipinjam')" id="link-buku-dipinjam" class="sidebar-link">
                <i class="fas fa-bookmark w-6"></i> <span class="ml-3">Pinjaman</span> 
                <span class="ml-auto bg-amber-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold"><?= $jumlah_pinjam ?></span>
            </div>
            <div onclick="showSection('denda')" id="link-denda" class="sidebar-link">
                <i class="fas fa-money-bill-wave w-6"></i> <span class="ml-3">Denda</span>
            </div>
            <div onclick="showSection('profil')" id="link-profil" class="sidebar-link">
                <i class="fas fa-user w-6"></i> <span class="ml-3">Profil Saya</span>
            </div>
        </nav>
        <div class="p-5 border-t">
            <a href="logout.php" class="flex items-center justify-center gap-2 w-full bg-red-500 text-white py-3 rounded-xl font-bold text-xs uppercase hover:bg-red-600 transition-all">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto p-4 md:p-8 bg-[#FDFDF5]">
        <button onclick="toggleSidebar()" class="md:hidden mb-4 p-2 text-gray-600 bg-white rounded-lg border border-amber-100">
            <i class="fas fa-bars text-xl"></i>
        </button>

        <!-- DASHBOARD -->
        <div id="dashboard" class="section-content section-active">
            <div class="bg-white p-6 md:p-10 rounded-3xl border border-amber-100 shadow-sm mb-8 flex flex-col md:flex-row justify-between items-center gap-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold">Halo, <span class="text-amber-600"><?= $nama_user ?></span>! 👋</h1>
                    <p class="text-gray-500 mt-2 font-medium">Selamat datang kembali di perpustakaan digital.</p>
                </div>
            </div>
            <h3 class="font-bold mb-4 text-gray-700 flex items-center gap-2">
                <span class="w-1.5 h-5 bg-amber-400 rounded-full"></span> Koleksi Buku
            </h3>
            <div id="grid-rekomendasi" class="grid grid-cols-2 md:grid-cols-4 gap-6"></div>
        </div>

        <!-- CARI BUKU -->
        <div id="cari-buku" class="section-content">
            <div class="mb-8 relative max-w-xl">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" onkeyup="cariBuku(this.value)" placeholder="Cari judul buku atau penulis..." 
                       class="w-full pl-12 pr-4 py-4 rounded-2xl border-none shadow-md focus:ring-2 focus:ring-amber-400 outline-none text-sm">
            </div>
            <div id="grid-pencarian" class="grid grid-cols-2 md:grid-cols-4 gap-6"></div>
        </div>

        <!-- BUKU DIPINJAM -->
        <div id="buku-dipinjam" class="section-content">
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                <i class="fas fa-bookmark text-amber-500"></i> Buku Yang Kamu Bawa
            </h2>
            <div class="grid grid-cols-1 md:gap-6">
                <?php
                $q_p = mysqli_query($conn, "
                    SELECT p.idPeminjaman, p.tanggalPinjam, p.tanggalKembali, 
                           p.jumlah, p.status,
                           b.judul_buku, b.pengarang
                    FROM peminjaman p 
                    JOIN buku b ON p.id_buku = b.id_buku 
                    WHERE p.nisn = '$nisn_user' AND p.status = 'Dipinjam'
                    ORDER BY p.tanggalPinjam DESC
                ");
                
                if (mysqli_num_rows($q_p) > 0) {
                    while ($row = mysqli_fetch_assoc($q_p)) {
                        $jml_buku      = (int)($row['jumlah'] ?? 1);
                        $tgl_pinjam    = date('d M Y', strtotime($row['tanggalPinjam']));
                        $batas_kembali = date('d M Y', strtotime($row['tanggalKembali']));

                        $hari_terlambat = max(0, (int)floor((time() - strtotime($row['tanggalKembali'])) / 86400));
                        $denda_estimasi = $hari_terlambat * 1000 * $jml_buku;

                        $badge_terlambat = '';
                        $info_denda      = '';
                        if ($hari_terlambat > 0) {
                            $badge_terlambat = "<span class='ml-2 bg-red-500 text-white text-[9px] px-2 py-0.5 rounded-full font-bold uppercase'>Terlambat {$hari_terlambat} Hari</span>";
                            $info_denda      = "
                                <div class='flex items-center gap-2 bg-red-50 px-3 py-2 rounded-xl border border-red-100'>
                                    <i class='fas fa-exclamation-circle text-red-500 text-xs'></i>
                                    <div class='flex flex-col'>
                                        <span class='text-[9px] text-gray-400 font-bold uppercase leading-none'>Estimasi Denda</span>
                                        <span class='text-[11px] text-red-600 font-bold'>Rp " . number_format($denda_estimasi, 0, ',', '.') . "</span>
                                    </div>
                                </div>";
                        }

                        echo "
                        <div class='relative bg-white p-6 rounded-3xl border border-amber-100 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden mb-4'>
                            <div class='absolute top-0 right-0 bg-amber-500 text-white px-4 py-1 rounded-bl-2xl text-[10px] font-bold shadow-sm'>
                                {$jml_buku} BUKU
                            </div>
                            <div class='flex-1'>
                                <div class='mb-3'>
                                    <div class='flex flex-wrap items-center gap-1 mb-1'>
                                        <p class='font-black text-gray-800 text-base leading-tight'>{$row['judul_buku']}</p>
                                        {$badge_terlambat}
                                    </div>
                                    <p class='text-[11px] text-amber-600 font-semibold tracking-wide uppercase'>{$row['pengarang']}</p>
                                </div>
                                <div class='flex flex-wrap gap-2 mt-4'>
                                    <div class='flex items-center gap-2 bg-slate-50 px-3 py-2 rounded-xl border border-slate-100'>
                                        <i class='far fa-calendar-alt text-slate-500 text-xs'></i>
                                        <div class='flex flex-col'>
                                            <span class='text-[9px] text-gray-400 font-bold uppercase leading-none'>Tgl Pinjam</span>
                                            <span class='text-[11px] text-gray-700 font-bold'>{$tgl_pinjam}</span>
                                        </div>
                                    </div>
                                    <div class='flex items-center gap-2 bg-orange-50 px-3 py-2 rounded-xl border border-orange-100'>
                                        <i class='far fa-calendar-times text-orange-500 text-xs'></i>
                                        <div class='flex flex-col'>
                                            <span class='text-[9px] text-gray-400 font-bold uppercase leading-none'>Batas Kembali</span>
                                            <span class='text-[11px] text-red-600 font-bold'>{$batas_kembali}</span>
                                        </div>
                                    </div>
                                    <div class='flex items-center gap-2 bg-emerald-50 px-3 py-2 rounded-xl border border-emerald-100'>
                                        <i class='fas fa-info-circle text-emerald-500 text-xs'></i>
                                        <div class='flex flex-col'>
                                            <span class='text-[9px] text-gray-400 font-bold uppercase leading-none'>Status</span>
                                            <span class='text-[11px] text-emerald-600 font-bold uppercase'>Sedang Dibawa</span>
                                        </div>
                                    </div>
                                    {$info_denda}
                                </div>
                            </div>
                        </div>";
                    }
                } else { 
                    echo "<div class='col-span-full py-20 text-center bg-white rounded-3xl border-2 border-dashed border-amber-100 text-gray-400 italic font-medium'>Tidak ada peminjaman aktif.</div>"; 
                }
                ?>
            </div>
        </div>
        
        <!-- DENDA -->
        <div id="denda" class="section-content">
            <h2 class="text-xl font-bold mb-6 text-red-600 flex items-center gap-2">
                <i class="fas fa-money-bill-wave"></i> Tagihan Denda
            </h2>
            <div class="bg-red-600 text-white p-8 rounded-3xl mb-8 shadow-xl flex justify-between items-center">
                <div>
                    <p class="opacity-80 text-sm font-bold uppercase">Total Keseluruhan Denda:</p>
                    <p class="text-4xl font-black mt-1">Rp <?= number_format($total_tagihan_denda, 0, ',', '.') ?></p>
                </div>
                <i class="fas fa-wallet text-5xl opacity-20"></i>
            </div>

            <!-- Detail denda per transaksi -->
            <?php
            // PERBAIKAN: Ambil SEMUA denda (lunas & belum lunas), tambah kolom status
            $q_detail_denda = mysqli_query($conn, "
                SELECT d.keterangan, d.total_denda, d.tanggal_denda, d.status, b.judul_buku
                FROM denda d
                JOIN buku b ON d.id_buku = b.id_buku
                WHERE d.nisn = '$nisn_user' AND d.total_denda > 0
                ORDER BY d.tanggal_denda DESC
            ");
            if (mysqli_num_rows($q_detail_denda) > 0): ?>
            <div class="space-y-3 mb-6">
                <?php while ($rd = mysqli_fetch_assoc($q_detail_denda)):
                    $isLunas      = $rd['status'] === 'Lunas';
                    $borderClass  = $isLunas ? 'border-green-100' : 'border-red-100';
                    $badgeClass   = $isLunas ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600';
                    $badgeText    = $isLunas ? 'Lunas' : 'Belum Lunas';
                    $nominalClass = $isLunas ? 'text-green-600 line-through' : 'text-red-600';
                ?>
                <div class="bg-white p-4 rounded-2xl border <?= $borderClass ?> flex justify-between items-center shadow-sm">
                    <div>
                        <p class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($rd['judul_buku']) ?></p>
                        <p class="text-[10px] text-red-500 font-semibold mt-0.5"><?= htmlspecialchars($rd['keterangan']) ?></p>
                        <p class="text-[9px] text-gray-400 mt-0.5"><?= date('d M Y', strtotime($rd['tanggal_denda'])) ?></p>
                        <span class="inline-block mt-1 text-[9px] font-bold px-2 py-0.5 rounded-full <?= $badgeClass ?>"><?= $badgeText ?></span>
                    </div>
                    <p class="font-black <?= $nominalClass ?> text-base">Rp <?= number_format($rd['total_denda'], 0, ',', '.') ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>

            <p class="text-xs text-gray-400 italic font-medium">*Silahkan temui petugas perpustakaan untuk membayar denda.</p>
        </div>

        <!-- PROFIL -->
        <div id="profil" class="section-content">
            <h2 class="text-xl font-bold mb-6">Profil Saya</h2>
            <div class="bg-white rounded-2xl border border-amber-100 shadow-sm p-6
                        grid grid-cols-1 md:grid-cols-[auto_1fr_1fr] items-center gap-6 md:gap-8">

                <!-- Avatar + Nama -->
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-amber-100 flex items-center justify-center
                                text-2xl font-bold text-amber-700 border-2 border-amber-300 flex-shrink-0">
                        <?= $inisial ?>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800 text-base leading-tight"><?= htmlspecialchars($nama_user) ?></p>
                        <p class="text-amber-600 text-[10px] font-bold uppercase tracking-wider mt-1">Siswa SMKN 1 Kamal</p>
                    </div>
                </div>

                <!-- NISN -->
                <div class="md:border-l md:border-amber-100 md:pl-8">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nomor NISN</p>
                    <p class="font-mono font-bold text-gray-700 text-base"><?= $nisn_user ?></p>
                </div>

                <!-- Kelas -->
                <div class="md:border-l md:border-amber-100 md:pl-8">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Kelas</p>
                    <p class="font-bold text-gray-700 text-base"><?= $kelas_user ?></p>
                </div>

            </div>
        </div>
    </main>

    <script>
        const dataBuku = <?= json_encode($books_db) ?>;

        function showSection(id) {
            document.querySelectorAll('.section-content').forEach(s => s.classList.remove('section-active'));
            const target = document.getElementById(id);
            if (target) target.classList.add('section-active');

            document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('nav-active'));
            const activeLink = document.getElementById('link-' + id);
            if (activeLink) activeLink.classList.add('nav-active');

            if (window.innerWidth < 768) {
                document.getElementById('sidebar').classList.add('-translate-x-full');
                document.getElementById('sidebar-overlay').style.display = 'none';
            }
        }

        function toggleSidebar() {
            const sidebar  = document.getElementById('sidebar');
            const overlay  = document.getElementById('sidebar-overlay');
            const isHidden = sidebar.classList.contains('-translate-x-full');
            if (isHidden) {
                sidebar.classList.remove('-translate-x-full');
                overlay.style.display = 'block';
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.style.display = 'none';
            }
        }

        function cariBuku(keyword) {
            const hasil = dataBuku.filter(b =>
                b.judul_buku.toLowerCase().includes(keyword.toLowerCase()) ||
                b.pengarang.toLowerCase().includes(keyword.toLowerCase())
            );
            renderBuku(hasil, 'grid-pencarian');
        }

        function renderBuku(data, targetId) {
            const target = document.getElementById(targetId);
            if (!target) return;
            if (data.length === 0) {
                target.innerHTML = "<div class='col-span-full py-10 text-gray-400 italic'>Tidak ditemukan...</div>";
                return;
            }
            target.innerHTML = data.map(b => {
                const isOut    = b.stok <= 0;
                const btnClass = isOut ? "bg-gray-400 cursor-not-allowed" : "bg-amber-400 hover:bg-amber-500 active:scale-95";
                const btnText  = isOut ? "STOK HABIS" : "PINJAM";
                return `
                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-amber-50 flex flex-col h-full hover:shadow-md transition-all">
                        <img src="${b.url_gambar}" class="w-full h-40 object-cover rounded-xl mb-3 shadow-sm" onerror="this.src='https://via.placeholder.com/150x200?text=No+Cover'">
                        <p class="font-bold text-[11px] text-gray-800 line-clamp-2 leading-tight min-h-[28px] mb-1">${b.judul_buku}</p>
                        <p class="text-[9px] text-gray-400 mb-1 italic">Oleh: ${b.pengarang}</p>
                        <p class="text-[9px] font-bold ${isOut ? 'text-red-500' : 'text-green-600'} mb-3 uppercase">Tersedia: ${b.stok}</p>
                        <button onclick="pinjam('${b.id_buku}', ${b.stok})" class="mt-auto w-full py-2 text-white rounded-lg text-[10px] font-bold transition-all ${btnClass}">
                            ${btnText}
                        </button>
                    </div>
                `;
            }).join('');
        }

        function pinjam(id, stok) {
            if (stok <= 0) {
                alert("Maaf, stok buku ini sedang kosong dan tidak dapat dipinjam.");
                return;
            }
            if (confirm("Ajukan permintaan pinjam buku ini?\n\nCatatan: Batas waktu pengembalian adalah 7 hari.")) {
                window.location.href = "proses_pinjam.php?id_buku=" + id;
            }
        }

        window.onload = () => {
            renderBuku(dataBuku, 'grid-rekomendasi');
            renderBuku(dataBuku, 'grid-pencarian');
            showSection('<?= $active_section ?>');
        };
    </script>
</body>
</html>