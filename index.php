<?php
require __DIR__ . '/includes/bootstrap.php';

$routes = [
    // Publik
    'booking'     => 'pages/booking/index.php',
    'booking.cek' => 'pages/booking/cek.php',
    // Panel barbershop
    'login'       => 'pages/admin/login.php',
    'logout'      => 'pages/admin/logout.php',
    'antrean'     => 'pages/admin/antrean.php',
    'aksi'        => 'pages/admin/aksi.php',
    'walkin'      => 'pages/admin/walkin.php',
    'kasir'       => 'pages/admin/kasir.php',
    'nota'        => 'pages/admin/nota.php',
    'jadwal'      => 'pages/admin/jadwal.php',
    'laporan'     => 'pages/admin/laporan.php',
    'master'      => 'pages/admin/master.php',
];
$publik = ['booking', 'booking.cek', 'login'];

$page = $_GET['page'] ?? (user() ? 'antrean' : 'booking');
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'booking';
}
if (!in_array($page, $publik, true)) require_login();
verify_csrf();

require __DIR__ . '/' . $routes[$page];
