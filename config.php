<?php
$servername = 'localhost';
$username = 'root';
$password = 'aiainun@1256';
$database = 'db_perpustakaansmkn1kamal';

$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die ('koneksi gagal' . mysqli_connect_error());
}
?>
