<?php
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$r = [$dari, $sampai . ' 23:59:59'];
$sum = q('SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(total_layanan),0) lay, COALESCE(SUM(total_produk),0) prod, COALESCE(SUM(komisi),0) komisi FROM transaksi WHERE created_at BETWEEN ? AND ?', $r)->fetch();
$kap = q('SELECT p.nama, p.komisi_persen, COUNT(t.id) n, COALESCE(SUM(t.total_layanan),0) lay, COALESCE(SUM(t.komisi),0) komisi FROM kapster p LEFT JOIN transaksi t ON t.kapster_id = p.id AND t.created_at BETWEEN ? AND ? GROUP BY p.id ORDER BY komisi DESC', $r)->fetchAll();
$lay = q("SELECT i.nama, SUM(i.qty) n, SUM(i.qty*i.harga) omzet FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id WHERE i.jenis = 'layanan' AND t.created_at BETWEEN ? AND ? GROUP BY i.ref_id, i.nama ORDER BY n DESC", $r)->fetchAll();
$prod = q("SELECT i.nama, SUM(i.qty) n, SUM(i.qty*i.harga) omzet FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id WHERE i.jenis = 'produk' AND t.created_at BETWEEN ? AND ? GROUP BY i.ref_id, i.nama ORDER BY n DESC", $r)->fetchAll();
$tipe = q("SELECT k.tipe, COUNT(*) n FROM kunjungan k WHERE k.tanggal BETWEEN ? AND ? AND k.status = 'selesai' GROUP BY k.tipe", [$dari, $sampai])->fetchAll(PDO::FETCH_KEY_PAIR);
$noshow = (int) q("SELECT COUNT(*) FROM kunjungan WHERE tanggal BETWEEN ? AND ? AND status = 'tidak_datang'", [$dari, $sampai])->fetchColumn();
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"komisi-kapster-$dari-sd-$sampai.csv\"");
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Kapster', 'Persen Komisi', 'Pelanggan', 'Omzet Layanan', 'Komisi'], ';', '"', '');
    foreach ($kap as $k) fputcsv($o, [$k['nama'], $k['komisi_persen'], $k['n'], $k['lay'], $k['komisi']], ';', '"', '');
    exit;
}
$title = 'Laporan';
$sub = tgl($dari) . ' – ' . tgl($sampai);
$actions = '<form method="get" class="filters"><input type="hidden" name="page" value="laporan"><input type="date" name="dari" value="' . e($dari) . '"><input type="date" name="sampai" value="' . e($sampai) . '"><button class="btn">Tampilkan</button></form><a class="btn" href="' . url('laporan', ['dari' => $dari, 'sampai' => $sampai, 'export' => 'csv']) . '">CSV komisi</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="stats">
    <div class="stat"><small>Omzet</small><strong class="copper" style="font-size:28px"><?= rupiah($sum['total']) ?></strong><span><?= $sum['n'] ?> transaksi</span></div>
    <div class="stat"><small>Layanan</small><strong style="font-size:28px"><?= rupiah($sum['lay']) ?></strong></div>
    <div class="stat"><small>Penjualan produk</small><strong style="font-size:28px"><?= rupiah($sum['prod']) ?></strong></div>
    <div class="stat"><small>Komisi kapster</small><strong style="font-size:28px"><?= rupiah($sum['komisi']) ?></strong><span>Booking <?= $tipe['booking'] ?? 0 ?> · walk-in <?= $tipe['walkin'] ?? 0 ?> · tidak datang <?= $noshow ?></span></div>
</div>
<div class="grid-2">
    <div class="card"><div class="card-head"><h2>Komisi kapster</h2></div><div class="table-wrap"><table>
        <thead><tr><th>Kapster</th><th>Pelanggan</th><th>Omzet layanan</th><th class="text-right">Komisi</th></tr></thead>
        <tbody><?php foreach ($kap as $k): ?><tr><td><strong><?= e($k['nama']) ?></strong><small><?= $k['komisi_persen'] ?>% dari layanan</small></td><td><?= $k['n'] ?></td><td><?= rupiah($k['lay']) ?></td><td class="text-right"><strong style="color:var(--copper-2)"><?= rupiah($k['komisi']) ?></strong></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div><div class="card"><div class="card-head"><h2>Layanan terlaris</h2></div><div class="table-wrap"><table><tbody>
        <?php foreach ($lay as $l): ?><tr><td><strong><?= e($l['nama']) ?></strong></td><td><?= $l['n'] ?>x</td><td class="text-right"><?= rupiah($l['omzet']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
        <div class="card mt"><div class="card-head"><h2>Produk terjual</h2></div><div class="table-wrap"><table><tbody>
        <?php foreach ($prod as $p): ?><tr><td><strong><?= e($p['nama']) ?></strong></td><td><?= $p['n'] ?></td><td class="text-right"><?= rupiah($p['omzet']) ?></td></tr><?php endforeach; ?>
        <?php if (!$prod): ?><tr><td class="empty">Belum ada penjualan produk.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
