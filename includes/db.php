<?php
$conn = new mysqli('localhost', 'root', '', 'kasir2');

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8");
?>
