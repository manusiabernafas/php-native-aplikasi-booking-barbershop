<?php
$t = q('SELECT t.*, p.nama kapster, k.nama pelanggan, k.kode kunjungan, u.nama kasir FROM transaksi t LEFT JOIN kapster p ON p.id = t.kapster_id LEFT JOIN kunjungan k ON k.id = t.kunjungan_id LEFT JOIN users u ON u.id = t.kasir_id WHERE t.id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
if (!$t) redirect('antrean');
$items = q('SELECT * FROM transaksi_item WHERE transaksi_id = ? ORDER BY jenis, id', [$t['id']])->fetchAll();
$set = setting();
$title = 'Nota';
$sub = e($t['kode']);
$actions = '<button class="btn btn-copper" onclick="window.print()">Cetak</button><a class="btn" href="' . url('antrean') . '">Kembali ke antrean</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="nota">
    <h2><?= e($set['nama']) ?></h2>
    <div style="text-align:center;color:#666;font-size:12px"><?= e($set['alamat']) ?><br><?= e($set['telepon']) ?></div><hr>
    <div class="row"><span><?= e($t['kode']) ?></span><span><?= date('d/m/y H.i', strtotime($t['created_at'])) ?></span></div>
    <div class="row"><span>Pelanggan</span><span><?= e($t['pelanggan'] ?? '-') ?></span></div>
    <div class="row"><span>Kapster</span><span><?= e($t['kapster'] ?? '-') ?></span></div><hr>
    <?php foreach ($items as $i): ?><div><?= e($i['nama']) ?></div><div class="row"><span>&nbsp;&nbsp;<?= $i['qty'] ?> x <?= number_format($i['harga'], 0, ',', '.') ?></span><span><?= number_format($i['qty'] * $i['harga'], 0, ',', '.') ?></span></div><?php endforeach; ?>
    <hr><?php if ($t['diskon']): ?><div class="row"><span>Diskon</span><span>-<?= number_format($t['diskon'], 0, ',', '.') ?></span></div><?php endif; ?>
    <div class="row" style="font-weight:700;font-size:15px"><span>TOTAL</span><span><?= number_format($t['total'], 0, ',', '.') ?></span></div>
    <div class="row"><span><?= e($t['metode']) ?></span><span><?= number_format($t['bayar'], 0, ',', '.') ?></span></div>
    <div class="row"><span>Kembali</span><span><?= number_format($t['bayar'] - $t['total'], 0, ',', '.') ?></span></div><hr>
    <div style="text-align:center">Terima kasih, sampai jumpa lagi!<br>Booking online: <?= e($_SERVER['HTTP_HOST'] ?? '') ?></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
