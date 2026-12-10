<?php
$host ="localhost";
$user ="root";
$pass ="";
$db ="dbbank_sampah_2559201115";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("koneksi gagal: " . mysqli_connect_error());
}
