<?php 
session_start();
session_destroy(); // Menghapus semua session
header("location:index.php?pesan=logout");
exit;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Logout - Perpustakaan</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;
}

body{
background:#f6f1dc;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}

/* BOX */

.logout-box{
background:#fff;
padding:35px;
border-radius:15px;
width:380px;
text-align:center;
box-shadow:0 5px 20px rgba(0,0,0,0.1);
}

.icon{
font-size:45px;
color:#ffc107;
margin-bottom:15px;
}

h2{
margin-bottom:10px;
}

p{
color:#666;
margin-bottom:25px;
}

/* BUTTON */

.btn{
padding:10px 18px;
border:none;
border-radius:6px;
cursor:pointer;
font-size:14px;
}

.logout-btn{
background:#ff4d4f;
color:white;
}

.logout-btn:hover{
background:#e43d3f;
}

.cancel-btn{
background:#ffc107;
color:#333;
margin-left:10px;
}

.cancel-btn:hover{
background:#ffb300;
}

</style>
</head>

<body>

<div class="logout-box">

<div class="icon">📚</div>

<h2>Logout Sistem</h2>

<p>Apakah kamu yakin ingin keluar dari sistem perpustakaan?</p>

<button class="btn logout-btn" onclick="logout()">Logout</button>

<button class="btn cancel-btn" onclick="kembali()">Batal</button>

</div>

<script>
function logout(){
    // Memberi tahu user
    alert("Berhasil logout! Sesi Anda telah berakhir.");
    // Arahkan ke file PHP untuk menghapus session
    window.location.href = "proses_logout.php"; 
}

function kembali(){
    // Kembali ke halaman sebelumnya (Dashboard)
    history.back();
}
</script>

</body>
</html>