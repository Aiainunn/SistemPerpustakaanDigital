<?php
session_start();
if (!isset($_SESSION['status'])) {
    header("Location: index.php?pesan=belum_login");
    exit();
}
include 'config.php';

// --- LOGIKA PROSES DATA (TAMBAH, EDIT, HAPUS) ---

// 1. Proses Hapus
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Hapus file fisik jika ada
    $get_buku = mysqli_query($conn, "SELECT gambar FROM buku WHERE id_buku = '$id'");
    $data_buku = mysqli_fetch_assoc($get_buku);
    if(!empty($data_buku['gambar']) && file_exists("images/".$data_buku['gambar'])) {
        unlink("images/".$data_buku['gambar']);
    }

    mysqli_query($conn, "DELETE FROM buku WHERE id_buku = '$id'");
    header("Location: kelolabuku.php");
    exit();
}

// 2. Proses Tambah / Edit
if (isset($_POST['simpan_buku'])) {
    $id_buku = mysqli_real_escape_string($conn, $_POST['id_buku']);
    $judul   = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $stok    = mysqli_real_escape_string($conn, $_POST['stok']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $is_edit = $_POST['is_edit'];

    // --- VALIDASI ID DUPLIKAT (Hanya berlaku untuk TAMBAH data baru) ---
    if ($is_edit == "false") {
        $cek_id = mysqli_query($conn, "SELECT id_buku FROM buku WHERE id_buku = '$id_buku'");
        if (mysqli_num_rows($cek_id) > 0) {
            header("Location: kelolabuku.php?pesan=id_terdaftar");
            exit();
        }
    }

    // Logika Upload
    $nama_gambar = $_FILES['gambar']['name'];
    $tmp_name = $_FILES['gambar']['tmp_name'];
    $query_gambar = "";

    if ($nama_gambar != "") {
        $ekstensi = pathinfo($nama_gambar, PATHINFO_EXTENSION);
        $nama_baru = "buku_" . time() . "." . $ekstensi;
        if(move_uploaded_file($tmp_name, "images/" . $nama_baru)) {
            $query_gambar = ", gambar='$nama_baru'";
        }
    }

    if ($is_edit == "true") {
        mysqli_query($conn, "UPDATE buku SET judul_buku='$judul', pengarang='$penulis', stok='$stok', kategori='$kategori' $query_gambar WHERE id_buku='$id_buku'");
    } else {
        $final_gambar = ($nama_baru ?? "");
        mysqli_query($conn, "INSERT INTO buku (id_buku, judul_buku, pengarang, stok, kategori, gambar) VALUES ('$id_buku', '$judul', '$penulis', '$stok', '$kategori', '$final_gambar')");
    }
    header("Location: kelolabuku.php");
    exit();
}

// --- DATA STATISTIK ---
$data_stat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, SUM(stok) as total_stok FROM buku"));
$data_kritis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as kritis FROM buku WHERE stok < 3"));
$query_buku = mysqli_query($conn, "SELECT * FROM buku ORDER BY id_buku DESC");

setlocale(LC_TIME, 'id_ID.utf8');
$hari_ini_realtime = date('l, j F Y'); 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku - SMKN 1 Kamal Library</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#F5F5DC; color: #333; }
        .sidebar { width: 260px; background:#FFFFFF; min-height:100vh; border-right:1px solid #DAA520; display:flex; flex-direction:column; position: fixed; z-index: 50; transition: transform 0.3s ease; }
        .sidebar a { display:flex; align-items:center; padding:12px 20px; margin-bottom:4px; border-radius:8px; color:#333; text-decoration:none; transition:all .2s; }
        .sidebar a:hover, .nav-active { background:#FFD700; color:#000 !important; font-weight:600; transform: translateX(3px); }
        .card { background:#FFFFFF; border-radius:12px; padding:16px; border: 1px solid rgba(218, 165, 32, 0.2); }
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
            <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt mr-3"></i> Dashboard</a>
            <a href="kelolasiswa.php"><i class="fas fa-users mr-3"></i> Kelola Siswa</a>
            <a href="kelolabuku.php" class="nav-active"><i class="fas fa-book mr-3"></i> Kelola Buku</a>
            <a href="peminjaman.php"><i class="fas fa-handshake mr-3"></i> Peminjaman</a>
            <a href="halaman_pengembalian.php"><i class="fas fa-undo-alt mr-3"></i> Pengembalian</a>
            <a href="halaman_denda.php"><i class="fas fa-money-bill-wave mr-3"></i> Laporan Denda</a>
            <a href="halaman_laporan.php"><i class="fas fa-chart-line mr-3"></i> Laporan</a>
        </nav>
        <div class="mt-auto pt-4">
            <button onclick="confirmLogout()" class="w-full bg-red-500 text-white px-4 py-3 rounded-xl font-semibold flex items-center justify-center gap-2">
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
                    <h2 class="font-bold text-amber-800 text-sm md:text-lg" id="realtime-clock"><?= $hari_ini_realtime ?></h2>
                    <p class="text-[9px] md:text-[10px] text-gray-400 font-bold uppercase tracking-[0.2em]">ADMINISTRATOR</p>
                </div>
            </div>
            <div class="flex items-center justify-between md:justify-end gap-3 w-full md:w-auto">
                <div class="relative flex-1 md:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchSiswa" oninput="searchSiswaFunc()" placeholder="Cari id buku, buku, penulis....." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 focus:outline-none focus:border-amber-500 transition-all text-xs">
                </div>
                <div class="w-9 h-9 md:w-10 md:h-10 rounded-full bg-amber-500 flex items-center justify-center text-white font-bold border-2 border-white shadow-sm shrink-0">
                    AP
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-6 md:mb-8 fade-in">
            <div class="card flex justify-between items-center border-l-4 border-l-amber-500">
                <div>
                    <p class="text-gray-400 text-[9px] md:text-[10px] font-bold uppercase">Total Judul</p>
                    <h2 class="text-xl md:text-3xl font-bold text-amber-700"><?= $data_stat['total'] ?></h2>
                </div>
                <div class="bg-amber-100 p-2 md:p-3 rounded-full text-amber-600 text-xs md:text-base"><i class="fas fa-book-open"></i></div>
            </div>
            <div class="card flex justify-between items-center border-l-4 border-l-blue-500">
                <div>
                    <p class="text-gray-400 text-[9px] md:text-[10px] font-bold uppercase">Total Stok</p>
                    <h2 class="text-xl md:text-3xl font-bold text-blue-700"><?= $data_stat['total_stok'] ?? 0 ?></h2>
                </div>
                <div class="bg-blue-100 p-2 md:p-3 rounded-full text-blue-600 text-xs md:text-base"><i class="fas fa-layer-group"></i></div>
            </div>
            <div class="card flex justify-between items-center border-l-4 border-l-red-500">
                <div>
                    <p class="text-red-500 text-[9px] md:text-[10px] font-bold uppercase">Stok Kritis</p>
                    <h2 class="text-xl md:text-3xl font-bold text-red-600"><?= $data_kritis['kritis'] ?></h2>
                </div>
                <div class="bg-red-100 p-2 md:p-3 rounded-full text-red-600 text-xs md:text-base"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
            <div class="card flex items-center justify-center bg-amber-50 border-amber-100 col-span-2 lg:col-span-1 p-3">
                <button onclick="openModal()" class="w-full h-full bg-amber-500 hover:bg-amber-600 text-white py-3 rounded-xl font-bold shadow-lg transition-all active:scale-95 flex items-center justify-center text-xs md:text-sm">
                    <i class="fas fa-plus mr-2"></i> Tambah Buku Baru
                </button>
            </div>
        </div>

        <div class="bg-white p-4 md:p-6 rounded-xl shadow-sm border border-amber-100 fade-in">
            <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[650px] text-left border-collapse" id="bookTable">
                    <thead>
                        <tr class="bg-amber-50 text-amber-900 border-b border-amber-200 text-xs font-bold uppercase">
                            <th class="p-4 w-20">Cover</th>
                            <th class="p-4">Informasi Buku</th>
                            <th class="p-4">Penulis</th>
                            <th class="p-4 text-center">Stok</th>
                            <th class="p-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 divide-y divide-gray-100 text-sm">
                        <?php while($row = mysqli_fetch_assoc($query_buku)): 
                            $img_src = (!empty($row['gambar'])) ? "images/".$row['gambar'] : "https://via.placeholder.com/100x140?text=No+Image";
                        ?>
                        <tr class="hover:bg-amber-50/50 transition">
                            <td class="p-4"><img src="<?= $img_src ?>" class="h-14 w-10 md:h-16 md:w-12 object-cover rounded shadow-sm border"></td>
                            <td class="p-4">
                                <div class="font-bold text-gray-800 text-sm md:text-base"><?= $row['judul_buku'] ?></div>
                                <div class="text-[10px] text-amber-600 font-semibold uppercase mt-0.5">ID: #<?= $row['id_buku'] ?> | <?= $row['kategori'] ?></div>
                            </td>
                            <td class="p-4 text-xs md:text-sm"><?= $row['pengarang'] ?></td>
                            <td class="p-4 text-center">
                                <span class="<?= $row['stok'] < 3 ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-600' ?> px-2.5 py-1 rounded-full font-bold text-[11px] md:text-xs inline-block">
                                    <?= $row['stok'] ?> Pcs
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex justify-center gap-1 md:gap-2">
                                    <button onclick="editBook('<?= $row['id_buku'] ?>', '<?= addslashes($row['judul_buku']) ?>', '<?= addslashes($row['pengarang']) ?>', '<?= $row['stok'] ?>', '<?= $row['kategori'] ?>')" class="text-blue-500 hover:bg-blue-100 h-8 w-8 md:h-9 md:w-9 rounded-lg transition-all flex items-center justify-center"><i class="fas fa-edit text-xs md:text-sm"></i></button>
                                    <button onclick="deleteBook('<?= $row['id_buku'] ?>')" class="text-red-500 hover:bg-red-100 h-8 w-8 md:h-9 md:w-9 rounded-lg transition-all flex items-center justify-center"><i class="fas fa-trash-alt text-xs md:text-sm"></i></button>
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

<div id="bookModal" class="modal items-center justify-center">
    <div class="bg-white rounded-2xl w-full max-w-md p-5 md:p-8 shadow-2xl my-auto">
        <div class="flex justify-between items-center mb-6">
            <h2 id="modalTitle" class="text-xl md:text-2xl font-bold text-amber-800">Tambah Buku Baru</h2>
            <button onclick="closeModal()" class="text-gray-400 hover:text-red-500 p-1"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="is_edit" id="is_edit" value="false">
            
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">KODE BUKU (ID)</label>
                <input type="text" name="id_buku" id="id_buku" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm" placeholder="Contoh: B001">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">JUDUL BUKU</label>
                <input type="text" name="judul" id="judul" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">PENULIS</label>
                    <input type="text" name="penulis" id="penulis" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">KATEGORI</label>
                    <input type="text" name="kategori" id="kategori" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">STOK</label>
                <input type="number" name="stok" id="stok" required class="w-full border border-gray-200 rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-400 text-sm">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">UPLOAD COVER</label>
                <input type="file" name="gambar" class="w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
            </div>

            <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6">
                <button type="button" onclick="closeModal()" class="w-full sm:w-auto px-6 py-3 rounded-lg bg-gray-100 font-bold transition-all hover:bg-gray-200 text-sm">Batal</button>
                <button type="submit" name="simpan_buku" class="w-full sm:w-auto px-6 py-3 rounded-lg bg-amber-500 text-white font-bold hover:bg-amber-600 shadow-lg text-sm transition-all">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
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

    // --- CEK URL PARAMETER UNTUK PESAN ERROR ---
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('pesan') === 'id_terdaftar') {
        alert('Gagal Menambahkan: Kode Buku (ID) sudah terdaftar di database! Silakan gunakan ID lain.');
        window.history.replaceState({}, document.title, window.location.pathname);
    }

    function openModal() {
        const modal = document.getElementById('bookModal');
        modal.style.display = 'flex';
        document.getElementById('modalTitle').innerText = 'Tambah Buku Baru';
        document.getElementById('is_edit').value = 'false';
        document.getElementById('id_buku').readOnly = false;
        document.querySelector('form').reset();
    }

    function closeModal() { document.getElementById('bookModal').style.display = 'none'; }

    function editBook(id, judul, penulis, stok, kategori) {
        document.getElementById('bookModal').style.display = 'flex';
        document.getElementById('modalTitle').innerText = 'Edit Data Buku';
        document.getElementById('is_edit').value = 'true';
        document.getElementById('id_buku').value = id;
        document.getElementById('id_buku').readOnly = true;
        document.getElementById('judul').value = judul;
        document.getElementById('penulis').value = penulis;
        document.getElementById('stok').value = stok;
        document.getElementById('kategori').value = kategori;
    }

    function deleteBook(id) { if(confirm('Hapus buku ID #' + id + '?')) window.location.href = 'kelolabuku.php?hapus=' + id; }
   
    function searchSiswaFunc() {
        let input = document.getElementById("searchSiswa").value.toLowerCase();
        let tr = document.querySelectorAll("#bookTable tbody tr");
        tr.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.indexOf(input) > -1 ? "" : "none";
        });
    }

    function confirmLogout() {
        if(confirm("Keluar dari dashboard admin?")) window.location.href = "logout.php";
    }

    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('realtime-clock').innerText = now.toLocaleDateString('id-ID', options).replace(' pukul', ' pukul ');
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>
</body>
</html>