<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// --- LOGIKA PROSES DATA (TAMBAH, EDIT, HAPUS) ---
if (isset($_GET['hapus'])) {
    $nisn = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM siswa WHERE nisn = '$nisn'");
    header("Location: kelolasiswa.php");
    exit();
}

if (isset($_POST['simpan_siswa'])) {
    $nisn       = mysqli_real_escape_string($conn, $_POST['nisn']);
    $nama       = mysqli_real_escape_string($conn, $_POST['nama_siswa']);
    $kelas      = mysqli_real_escape_string($conn, $_POST['kelas']);
    $jurusan    = mysqli_real_escape_string($conn, $_POST['jurusan']);
    $no_hp      = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat     = mysqli_real_escape_string($conn, $_POST['alamat']);
    $is_edit    = $_POST['is_edit'];

    // --- VALIDASI NISN DUPLIKAT (Hanya berlaku untuk TAMBAH data baru) ---
    if ($is_edit == "false") {
        $cek_nisn = mysqli_query($conn, "SELECT nisn FROM siswa WHERE nisn = '$nisn'");
        if (mysqli_num_rows($cek_nisn) > 0) {
            // Jika NISN sudah ada, kembalikan ke halaman dengan notifikasi error
            header("Location: kelolasiswa.php?pesan=nisn_terdaftar");
            exit();
        }
    }

    if ($is_edit == "true") {
        mysqli_query($conn, "UPDATE siswa SET nama_siswa='$nama', kelas='$kelas', jurusan='$jurusan', no_hp='$no_hp', alamat='$alamat' WHERE nisn='$nisn'");
    } else {
        mysqli_query($conn, "INSERT INTO siswa (nisn, nama_siswa, kelas, jurusan, no_hp, alamat) VALUES ('$nisn', '$nama', '$kelas', '$jurusan', '$no_hp', '$alamat')");
    }
    header("Location: kelolasiswa.php");
    exit();
}

$query_siswa = mysqli_query($conn, "SELECT * FROM siswa ORDER BY nama_siswa ASC");

// Format Tanggal Indonesia Awal
setlocale(LC_TIME, 'id_ID.utf8');
$hari_ini_statis = date('l, j F Y'); 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Siswa - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; display:flex; flex-direction:column; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; text-decoration:none; transition:all .2s; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .icon-menu { width:24px; margin-right:12px; text-align: center; }
        .modal { display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); overflow-y: auto; padding: 16px; }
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
            <a href="kelolasiswa.php" class="nav-active"><i class="fas fa-users icon-menu"></i> Kelola Siswa</a>
            <a href="kelolabuku.php"><i class="fas fa-book icon-menu"></i> Kelola Buku</a>
            <a href="peminjaman.php"><i class="fas fa-handshake icon-menu"></i> Peminjaman</a>
            <a href="halaman_pengembalian.php"><i class="fas fa-undo-alt icon-menu"></i> Pengembalian</a>
            <a href="halaman_denda.php"><i class="fas fa-money-bill-wave icon-menu"></i> Laporan Denda</a>
            <a href="halaman_laporan.php"><i class="fas fa-chart-line icon-menu"></i> Laporan</a>
        </nav>
        
        <div class="mt-auto pt-4">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold hover:bg-red-600 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </aside>

    <main class="flex-1 lg:ml-[260px] p-4 md:p-8 w-full max-w-full overflow-x-hidden">
        
        <div class="bg-white rounded-xl shadow-sm mb-6 md:mb-8 flex flex-col md:flex-row justify-between items-stretch md:items-center p-4 gap-4 border-b border-amber-200">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden bg-amber-500 text-white p-2.5 rounded-lg text-sm shadow-md hover:bg-amber-600 transition-all active:scale-95">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="text-left">
                    <h2 class="font-bold text-amber-800 text-sm md:text-lg" id="live-clock"><?= $hari_ini_statis ?></h2>
                    <p class="text-[9px] md:text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em]">ADMINISTRATOR</p>
                </div>
            </div>
            
            <div class="flex items-center justify-between md:justify-end gap-3 w-full md:w-auto">
                <div class="relative flex-1 md:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchSiswa" oninput="searchSiswaFunc()" placeholder="Cari nama atau NISN..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 focus:outline-none focus:border-amber-500 transition-all text-xs">
                </div>
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm shrink-0">
                    AP
                </div>
            </div>
        </div>

        <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-amber-100 fade-in">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <h2 class="text-lg md:text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-user-graduate mr-3 text-amber-500"></i> Data Anggota Siswa
                </h2>
                <button onclick="openModal()" class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-white px-5 py-2.5 rounded-lg font-bold text-sm shadow-lg flex items-center justify-center transition-all active:scale-95">
                    <i class="fas fa-user-plus mr-2"></i> Tambah Siswa
                </button>
            </div>
            
            <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[600px] text-left border-collapse" id="siswaTable">
                    <thead>
                        <tr class="bg-amber-50 text-amber-900 border-b border-amber-200 text-xs uppercase font-bold">
                            <th class="p-4">NISN</th>
                            <th class="p-4">Nama Lengkap</th>
                            <th class="p-4 text-center">Kelas/Jurusan</th>
                            <th class="p-4">No. HP</th>
                            <th class="p-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 divide-y divide-gray-100 text-sm">
                        <?php while($row = mysqli_fetch_assoc($query_siswa)): ?>
                        <tr class="hover:bg-amber-50/50 transition">
                            <td class="p-4 font-mono font-bold text-amber-700"><?= $row['nisn'] ?></td>
                            <td class="p-4"><?= $row['nama_siswa'] ?></td>
                            <td class="p-4 text-center">
                                <span class="bg-gray-100 px-2 py-1 rounded text-[10px] font-bold inline-block"><?= $row['kelas'] ?> - <?= $row['jurusan'] ?></span>
                            </td>
                            <td class="p-4"><?= $row['no_hp'] ?></td>
                            <td class="p-4">
                                <div class="flex justify-center gap-1 md:gap-2">
                                    <button onclick="editSiswa('<?= $row['nisn'] ?>', '<?= addslashes($row['nama_siswa']) ?>', '<?= $row['kelas'] ?>', '<?= $row['jurusan'] ?>', '<?= $row['no_hp'] ?>', '<?= addslashes($row['alamat']) ?>')" class="text-blue-500 hover:bg-blue-50 p-2 rounded-lg transition"><i class="fas fa-edit"></i></button>
                                    <button onclick="deleteSiswa('<?= $row['nisn'] ?>')" class="text-red-500 hover:bg-red-50 p-2 rounded-lg transition"><i class="fas fa-trash-alt"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="siswaModal" class="modal items-center justify-center">
    <div class="bg-white rounded-2xl w-full max-w-lg p-5 md:p-8 shadow-2xl my-auto">
        <div class="flex justify-between items-center mb-6">
            <h2 id="modalTitle" class="text-xl md:text-2xl font-bold text-amber-800">Tambah Siswa</h2>
            <button onclick="closeModal()" class="text-gray-400 hover:text-red-500 p-1"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="" method="POST" class="space-y-4">
            <input type="hidden" name="is_edit" id="is_edit" value="false">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">NISN</label>
                    <input type="text" name="nisn" id="nisn" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">No. HP</label>
                    <input type="text" name="no_hp" id="no_hp" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="nama_siswa" id="nama_siswa" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kelas</label>
                    <input type="text" name="kelas" id="kelas" required placeholder="X RPL 1" class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Jurusan</label>
                    <input type="text" name="jurusan" id="jurusan" required placeholder="RPL" class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Alamat</label>
                <textarea name="alamat" id="alamat" rows="2" class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm"></textarea>
            </div>
            <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6">
                <button type="button" onclick="closeModal()" class="w-full sm:w-auto px-6 py-3 rounded-lg bg-gray-100 font-bold transition-all hover:bg-gray-200 text-sm">Batal</button>
                <button type="submit" name="simpan_siswa" class="w-full sm:w-auto px-6 py-3 rounded-lg bg-amber-500 text-white font-bold hover:bg-amber-600 shadow-lg transition-all text-sm">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    // --- CEK URL PARAMETER UNTUK NOTIFIKASI ERROR NISN DUPLIKAT ---
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('pesan') === 'nisn_terdaftar') {
        alert('Gagal Menambahkan: NISN Siswa sudah terdaftar di database! Silakan periksa kembali data Anda.');
        // Membersihkan parameter URL tanpa memicu reload halaman
        window.history.replaceState({}, document.title, window.location.pathname);
    }

    // --- FUNGSI TOGGLE SIDEBAR MOBILE ---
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

    // --- FUNGSI JAM REAL-TIME DENGAN DETIK ---
    function updateClock() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit' 
        };
        const timeString = now.toLocaleDateString('id-ID', options);
        document.getElementById('live-clock').innerText = timeString.replace(' pukul', ' pukul ');
    }
    setInterval(updateClock, 1000);
    updateClock();

    function openModal() {
        const modal = document.getElementById('siswaModal');
        modal.style.display = 'flex';
        document.getElementById('modalTitle').innerText = 'Tambah Siswa Baru';
        document.getElementById('is_edit').value = 'false';
        document.getElementById('nisn').readOnly = false;
        document.querySelector('form').reset();
    }

    function closeModal() {
        document.getElementById('siswaModal').style.display = 'none';
    }

    function editSiswa(nisn, nama, kelas, jurusan, hp, alamat) {
        document.getElementById('siswaModal').style.display = 'flex';
        document.getElementById('modalTitle').innerText = 'Edit Data Siswa';
        document.getElementById('is_edit').value = 'true';
        document.getElementById('nisn').value = nisn;
        document.getElementById('nisn').readOnly = true;
        document.getElementById('nama_siswa').value = nama;
        document.getElementById('kelas').value = kelas;
        document.getElementById('jurusan').value = jurusan;
        document.getElementById('no_hp').value = hp;
        document.getElementById('alamat').value = alamat;
    }

    function deleteSiswa(nisn) {
        if(confirm('Yakin ingin menghapus siswa dengan NISN ' + nisn + '?')) {
            window.location.href = 'kelolasiswa.php?hapus=' + nisn;
        }
    }

    function searchSiswaFunc() {
        let input = document.getElementById("searchSiswa").value.toLowerCase();
        let tr = document.querySelectorAll("#siswaTable tbody tr");
        tr.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.indexOf(input) > -1 ? "" : "none";
        });
    }

    function confirmLogout() {
        if(confirm("Keluar dari dashboard admin?")) window.location.href = "logout.php";
    }
</script>
</body>
</html>