<?php
include 'config.php';

$query = mysqli_query($conn, "
    SELECT 
        s.nama_siswa,
        s.nisn,
        b.judul_buku,
        d.keterangan  AS alasan,
        d.total_denda AS nominal
    FROM denda d
    JOIN siswa s ON d.nisn    = s.nisn
    JOIN buku b  ON d.id_buku = b.id_buku
    WHERE d.status = 'Belum Lunas' AND d.total_denda > 0
    ORDER BY d.tanggal_denda DESC
");

$q_total       = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(total_denda) AS total 
    FROM denda 
    WHERE status = 'Belum Lunas' AND total_denda > 0
"));
$total_seluruh = $q_total['total'] ?? 0;
$hari_ini      = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Denda - SMKN 1 Kamal</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; margin: 30px; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #b71c1c; font-size: 22px; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
        th { background-color: #f8f9fa; padding: 10px; border: 1px solid #999; text-transform: uppercase; font-size: 11px; }
        td { padding: 8px 10px; border: 1px solid #999; vertical-align: middle; text-align: center; }
        tr:nth-child(even) { background-color: #fafafa; }
        .total-box { margin-top: 20px; padding: 15px; border: 1px solid #999; background: #fffde7; display: flex; justify-content: space-between; font-weight: bold; font-size: 13px; }
        .total-amount { color: #b71c1c; font-size: 16px; }
        .footer { margin-top: 50px; text-align: right; font-size: 13px; }
        .signature { margin-top: 60px; font-weight: bold; text-decoration: underline; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="margin-bottom:20px; text-align:right;">
        <button onclick="window.print()" style="padding:8px 15px; background:#2e7d32; color:white; border:none; cursor:pointer; border-radius:4px;">Print Document</button>
        <button onclick="window.close()" style="padding:8px 15px; background:#555; color:white; border:none; cursor:pointer; border-radius:4px;">Tutup</button>
    </div>

    <div class="header">
        <h1>Laporan Tunggakan Denda Siswa</h1>
        <p>Perpustakaan Digital SMKN 1 KAMAL</p>
        <p>Jl. Raya Telang No.1, Kamal, Bangkalan, Jawa Timur</p>
        <p>Tanggal Cetak: <?= $hari_ini ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th style="text-align:left; width:220px;">Siswa</th>
                <th style="text-align:left;">Judul Buku</th>
                <th style="width:180px;">Keterangan</th>
                <th style="width:130px;">Jumlah Denda</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            if (mysqli_num_rows($query) > 0) {
                while ($row = mysqli_fetch_assoc($query)) { ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="text-align:left;">
                        <b><?= htmlspecialchars($row['nama_siswa']) ?></b><br>
                        <small style="color:#666;">NISN: <?= $row['nisn'] ?></small>
                    </td>
                    <td style="text-align:left; font-style:italic;">"<?= htmlspecialchars($row['judul_buku']) ?>"</td>
                    <td style="color:#b71c1c;"><?= htmlspecialchars($row['alasan']) ?></td>
                    <td><b>Rp <?= number_format($row['nominal'], 0, ',', '.') ?></b></td>
                </tr>
                <?php }
            } else {
                echo "<tr><td colspan='5' style='padding:20px; text-align:center;'>Tidak ada tunggakan denda saat ini.</td></tr>";
            } ?>
        </tbody>
    </table>

    <div class="total-box">
        <span>TOTAL PIUTANG DENDA (BELUM LUNAS)</span>
        <span class="total-amount">Rp <?= number_format($total_seluruh, 0, ',', '.') ?></span>
    </div>

    <div class="footer">
        <p>Kamal, <?= $hari_ini ?></p>
        <p>Kepala Perpustakaan,</p>
        <div class="signature">__________________________</div>
        <p>NIP. ....................................</p>
    </div>

</body>
</html>