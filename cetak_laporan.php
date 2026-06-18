<?php
include 'config.php';

$tgl_mulai   = mysqli_real_escape_string($conn, $_GET['tgl_mulai']   ?? date('Y-m-d'));
$tgl_selesai = mysqli_real_escape_string($conn, $_GET['tgl_selesai'] ?? date('Y-m-d'));
$kategori    = mysqli_real_escape_string($conn, $_GET['kategori']    ?? 'Semua');

$filter_sql = " WHERE p.tanggalPinjam BETWEEN '$tgl_mulai' AND '$tgl_selesai'";
if ($kategori != 'Semua') {
    $filter_sql .= " AND b.kategori = '$kategori'";
}

$query = mysqli_query($conn, "
    SELECT 
        s.nama_siswa,
        s.nisn,
        b.judul_buku,
        p.status,
        p.tanggalKembali,
        k.tanggalPengembalian,
        CASE
            WHEN p.status = 'Dikembalikan' AND k.tanggalPengembalian IS NOT NULL THEN
                GREATEST(0, DATEDIFF(k.tanggalPengembalian, p.tanggalKembali)) * 1000
            WHEN p.status != 'Dikembalikan' THEN
                GREATEST(0, DATEDIFF(CURDATE(), p.tanggalKembali)) * 1000
            ELSE 0
        END AS denda_hitung
    FROM peminjaman p
    JOIN siswa s ON p.nisn    = s.nisn
    JOIN buku b  ON p.id_buku = b.id_buku
    LEFT JOIN pengembalian k ON p.idPeminjaman = k.idPeminjaman
    $filter_sql
    ORDER BY p.tanggalPinjam DESC
");

$hari_ini = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perpustakaan - SMKN 1 Kamal</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; margin: 40px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #d32f2f; margin: 0; text-transform: uppercase; font-size: 24px; }
        .header p { margin: 5px 0; font-size: 14px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #fce4ec; color: #333; padding: 12px; border: 1px solid #ddd; font-size: 11px; text-transform: uppercase; }
        td { padding: 10px; border: 1px solid #ddd; font-size: 11px; vertical-align: middle; text-align: center; }
        tr:nth-child(even) { background-color: #fafafa; }
        .total-section { margin-top: 20px; font-weight: bold; border: 1px solid #ddd; padding: 15px; display: flex; justify-content: space-between; background-color: #fcfcfc; font-size: 13px; }
        .total-value { color: #d32f2f; font-size: 18px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="margin-bottom:20px;">
        <button onclick="window.print()" style="padding:10px 20px; background:#DAA520; color:white; border:none; cursor:pointer; border-radius:5px;">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h1>Laporan Aktivitas Perpustakaan</h1>
        <p>SMKN 1 KAMAL</p>
        <p>Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
        <p>Kategori: <?= htmlspecialchars($kategori) ?> &nbsp;|&nbsp; Dicetak: <?= $hari_ini ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th style="text-align:left; width:220px;">Siswa</th>
                <th style="text-align:left;">Judul Buku</th>
                <th style="width:130px;">Keterangan</th>
                <th style="width:130px;">Jumlah Denda</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no          = 1;
            $total_denda = 0;
            if (mysqli_num_rows($query) > 0) {
                while ($row = mysqli_fetch_assoc($query)) {
                    $denda        = (int)$row['denda_hitung'];
                    $total_denda += $denda;

                    if ($row['status'] == 'Dikembalikan') {
                        $keterangan  = $denda > 0 ? 'Terlambat' : 'Tepat Waktu';
                        $warna_ket   = $denda > 0 ? 'color:#b71c1c;' : 'color:#2e7d32;';
                    } else {
                        $keterangan  = $denda > 0 ? 'Terlambat' : 'Dipinjam';
                        $warna_ket   = $denda > 0 ? 'color:#b71c1c; font-weight:bold;' : '';
                    }
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td style="text-align:left;">
                            <b><?= htmlspecialchars($row['nama_siswa']) ?></b><br>
                            <small style="color:#666;">NISN: <?= $row['nisn'] ?></small>
                        </td>
                        <td style="text-align:left; font-style:italic;">"<?= htmlspecialchars($row['judul_buku']) ?>"</td>
                        <td style="<?= $warna_ket ?>"><?= $keterangan ?></td>
                        <td style="<?= $denda > 0 ? 'color:#b71c1c; font-weight:bold;' : '' ?>">
                            Rp <?= number_format($denda, 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php
                }
            } else {
                echo "<tr><td colspan='5' style='padding:20px; text-align:center;'>Tidak ada data ditemukan untuk periode ini.</td></tr>";
            } ?>
        </tbody>
    </table>

    <div class="total-section">
        <span>TOTAL PENDAPATAN DENDA</span>
        <span class="total-value">Rp <?= number_format($total_denda, 0, ',', '.') ?></span>
    </div>

</body>
</html>