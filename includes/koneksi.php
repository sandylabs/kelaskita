<?php
// koneksi.php

$host = 'localhost';
$user = 'root'; // ganti jika bukan root
$password = ''; // sesuaikan jika ada password
$database = 'kelaskita'; // gunakan database kelaskita

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
