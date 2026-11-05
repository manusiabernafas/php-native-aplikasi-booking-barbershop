<?php
// Panel antrean live di kiri: tiap kursi kapster, siapa yang sedang dilayani dan 3 antrean berikutnya
$qKapster = q('SELECT * FROM kapster WHERE aktif = 1 ORDER BY id')->fetchAll();
$qHariIni = q("SELECT k.*, l.nama layanan FROM kunjungan k JOIN layanan l ON l.id = k.layanan_id WHERE k.tanggal = CURDATE() AND k.status IN ('booking','menunggu','dilayani') ORDER BY k.mulai")->fetchAll();
$qLibur = fn ($kp) => in_array((int) date('w'), array_map('intval', array_filter(explode(',', (string) $kp['hari_libur']), 'strlen')), true);
$nav = [['antrean', 'Antrean', 'clock'], ['walkin', 'Walk-in', 'plus'], ['jadwal', 'Jadwal', 'calendar'], ['laporan', 'Laporan', 'chart']];
if (user()['role'] === 'admin') $nav[] = ['master', 'Pengaturan', 'settings'];
$current = $_GET['page'] ?? 'antrean';
if (in_array($current, ['kasir', 'nota'], true)) $current = 'antrean';
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Antrean') ?> · <?= e(setting()['nama']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="split">
    <aside class="queue">
        <div class="queue-head">
            <div class="brand"><span class="pole"><?= icon('scissors', 20) ?></span><div><strong><?= e(setting()['nama']) ?></strong><small>Antrean live</small></div></div>
            <div class="clock" id="jam"><?= date('H.i') ?><small><?= tgl(date('Y-m-d')) ?></small></div>
        </div>
        <?php foreach ($qKapster as $kp):
            $mine = array_values(array_filter($qHariIni, fn ($x) => $x['kapster_id'] == $kp['id']));
            $now = array_values(array_filter($mine, fn ($x) => $x['status'] === 'dilayani'))[0] ?? null;
            $next = array_slice(array_values(array_filter($mine, fn ($x) => $x['status'] !== 'dilayani')), 0, 3); ?>
            <div class="chair">
                <div class="chair-top"><b><?= e($kp['nama']) ?></b><?= $qLibur($kp) ? '<span class="badge badge-gray">Libur</span>' : ($now ? '<span class="badge badge-green">Sibuk</span>' : '<span class="badge badge-cream">Kosong</span>') ?></div>
                <?php if ($now): ?><div class="now"><b style="color:var(--cream)"><?= e($now['nama']) ?></b> · <?= e($now['layanan']) ?><br><span class="muted">sampai <?= menit_ke_jam((int) $now['selesai']) ?></span></div>
                <?php else: ?><div class="now idle"><?= $qLibur($kp) ? 'Tidak bertugas hari ini' : 'Kursi siap' ?></div><?php endif; ?>
                <?php if ($next): ?><div class="next">Berikutnya: <?php foreach ($next as $n): ?><span><?= menit_ke_jam((int) $n['mulai']) ?> <?= e(explode(' ', $n['nama'])[0]) ?></span><?php endforeach; ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="queue-foot"><span class="grow muted"><?= e(user()['nama']) ?> · <?= e(user()['role']) ?></span><a href="<?= url('logout') ?>" title="Keluar"><?= icon('logout', 17) ?></a></div>
    </aside>
    <main class="main">
        <nav class="topnav">
            <?php foreach ($nav as [$k, $l, $ic]): ?><a href="<?= url($k) ?>" class="<?= $current === $k ? 'active' : '' ?>"><?= icon($ic, 15) ?> <?= $l ?></a><?php endforeach; ?>
            <span class="grow"></span><a href="<?= url('booking') ?>" target="_blank"><?= icon('external', 15) ?> Halaman booking</a>
        </nav>
        <div class="content">
            <div class="title"><div><h1><?= e($title ?? 'Antrean') ?></h1><?php if (!empty($sub)): ?><div class="sub"><?= $sub ?></div><?php endif; ?></div><div class="title-actions"><?= $actions ?? '' ?></div></div>
            <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
