<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "inventory_lab";

$koneksi = mysqli_connect($host, $username, $password, $database);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>