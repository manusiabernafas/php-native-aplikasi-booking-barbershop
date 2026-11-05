<?php
$tgl = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
$kapster = q('SELECT * FROM kapster WHERE aktif = 1 ORDER BY id')->fetchAll();
$rows = q("SELECT k.*, l.nama layanan FROM kunjungan k JOIN layanan l ON l.id = k.layanan_id WHERE k.tanggal = ? AND k.status NOT IN ('batal','tidak_datang')", [$tgl])->fetchAll();
$buka = min(array_map(fn ($k) => jam_ke_menit($k['jam_mulai']), $kapster));
$tutup = max(array_map(fn ($k) => jam_ke_menit($k['jam_selesai']), $kapster));
$span = max(60, $tutup - $buka);
$pos = fn ($m) => round(($m - $buka) / $span * 100, 3);
$title = 'Jadwal kapster';
$sub = tgl($tgl) . ' · ' . count($rows) . ' slot terisi';
$actions = '<a class="btn" href="' . url('jadwal', ['tanggal' => date('Y-m-d', strtotime("$tgl -1 day"))]) . '">&lsaquo;</a><form method="get" class="filters"><input type="hidden" name="page" value="jadwal"><input type="date" name="tanggal" value="' . e($tgl) . '" onchange="this.form.submit()"></form><a class="btn" href="' . url('jadwal', ['tanggal' => date('Y-m-d', strtotime("$tgl +1 day"))]) . '">&rsaquo;</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="card"><div class="card-body" style="padding:0">
    <div class="tl-hours"><div></div><div class="scale"><?php for ($m = ceil($buka / 60) * 60; $m <= $tutup; $m += 60): ?><span style="left:<?= $pos($m) ?>%"><?= menit_ke_jam($m) ?></span><?php endfor; ?></div></div>
    <?php foreach ($kapster as $kp): $libur = in_array((int) date('w', strtotime($tgl)), array_map('intval', array_filter(explode(',', $kp['hari_libur']), 'strlen')), true); ?>
        <div class="tl-row"><div class="who"><?= e($kp['nama']) ?></div>
            <div class="tl-track">
                <?php if ($libur): ?><div class="tl-off" style="left:0;right:0"></div><span class="muted" style="position:absolute;left:12px;top:18px">Libur</span>
                <?php else: ?>
                    <?php if (jam_ke_menit($kp['jam_mulai']) > $buka): ?><div class="tl-off" style="left:0;width:<?= $pos(jam_ke_menit($kp['jam_mulai'])) ?>%"></div><?php endif; ?>
                    <?php if (jam_ke_menit($kp['jam_selesai']) < $tutup): ?><div class="tl-off" style="left:<?= $pos(jam_ke_menit($kp['jam_selesai'])) ?>%;right:0"></div><?php endif; ?>
                    <?php foreach ($rows as $r): if ($r['kapster_id'] != $kp['id']) continue; ?>
                        <div class="tl-block <?= e($r['status']) ?>" style="left:<?= $pos((int) $r['mulai']) ?>%;width:calc(<?= $pos((int) $r['selesai']) - $pos((int) $r['mulai']) ?>% - 3px)" title="<?= e($r['nama'] . ' · ' . $r['layanan'] . ' · ' . menit_ke_jam((int) $r['mulai'])) ?>"><b><?= e($r['nama']) ?></b><?= e($r['layanan']) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($tgl === date('Y-m-d')): $n = (int) date('G') * 60 + (int) date('i'); if ($n >= $buka && $n <= $tutup): ?><div class="tl-now" style="left:<?= $pos($n) ?>%"></div><?php endif; endif; ?>
            </div></div>
    <?php endforeach; ?>
</div></div>
<div class="filters mt muted" style="font-size:13px"><span class="badge badge-copper">Booking</span><span class="badge badge-cream">Menunggu</span><span class="badge badge-green">Dilayani</span><span class="badge badge-gray">Selesai</span> Area gelap = di luar jam kerja kapster. Garis merah = sekarang.</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
