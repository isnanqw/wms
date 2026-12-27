<?php
// Taruh include file ini di BARIS PERTAMA setiap halaman yang harus login.
// Contoh: <?php include 'cek_login.php'; include 'koneksi.php';
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
