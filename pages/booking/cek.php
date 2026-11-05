<?php
$set = setting();
$b = null;
$msg = null;
$kode = strtoupper(trim($_REQUEST['kode'] ?? ''));
$telp = trim($_REQUEST['telepon'] ?? '');
if ($kode !== '') {
    $b = q('SELECT k.*, l.nama layanan, p.nama kapster FROM kunjungan k JOIN layanan l ON l.id = k.layanan_id JOIN kapster p ON p.id = k.kapster_id WHERE k.kode = ? AND k.telepon = ?', [$kode, $telp])->fetch();
    if (!$b) $msg = ['error', 'Booking tidak ditemukan. Periksa kode dan nomor WhatsApp.'];
}
if ($b && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'batal') {
    // Pembatalan maksimal 1 jam sebelum jadwal
    $mulaiTs = strtotime($b['tanggal']) + $b['mulai'] * 60;
    if ($b['status'] !== 'booking') $msg = ['error', 'Booking ini sudah tidak bisa dibatalkan.'];
    elseif ($mulaiTs - time() < 3600) $msg = ['error', 'Pembatalan online maksimal 1 jam sebelum jadwal. Hubungi ' . $set['telepon'] . '.'];
    else { q("UPDATE kunjungan SET status = 'batal' WHERE id = ? AND status = 'booking'", [$b['id']]); $b['status'] = 'batal'; $msg = ['success', 'Booking dibatalkan. Slot dibuka kembali untuk pelanggan lain.']; }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Cek Booking · <?= e($set['nama']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="public" style="max-width:620px">
    <div class="public-head"><div class="brand" style="margin:0"><span class="pole"><?= icon('scissors', 20) ?></span><div><strong><?= e($set['nama']) ?></strong><small>Cek booking</small></div></div><a class="btn" href="<?= url('booking') ?>">Booking baru</a></div>
    <?php if ($msg): ?><div class="alert alert-<?= $msg[0] ?>"><?= e($msg[1]) ?></div><?php endif; ?>
    <form method="get" class="card card-body"><input type="hidden" name="page" value="booking.cek"><div class="form-grid">
        <div><label>Kode booking</label><input type="text" name="kode" value="<?= e($kode) ?>" required></div><div><label>No. WhatsApp</label><input type="text" name="telepon" value="<?= e($telp) ?>" required></div>
    </div><button class="btn btn-copper mt">Cek</button></form>
    <?php if ($b): ?>
        <div class="card mt"><div class="card-head"><h2><?= e($b['kode']) ?></h2><?= badge($b['status']) ?></div><div class="card-body">
            <p style="margin:0 0 6px"><b><?= e($b['layanan']) ?></b> bersama <?= e($b['kapster']) ?></p>
            <p class="muted" style="margin:0"><?= tgl($b['tanggal']) ?> pukul <?= menit_ke_jam((int) $b['mulai']) ?></p>
            <?php if ($b['status'] === 'booking'): ?><form method="post" class="mt" data-confirm="Batalkan booking ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="kode" value="<?= e($kode) ?>"><input type="hidden" name="telepon" value="<?= e($telp) ?>"><button class="btn">Batalkan booking</button></form><?php endif; ?>
        </div></div>
    <?php endif; ?>
</div><script src="assets/js/app.js"></script></body></html>
