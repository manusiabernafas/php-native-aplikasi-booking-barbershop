<?php
$k = q('SELECT k.*, l.nama layanan, l.harga, p.nama kapster, p.komisi_persen FROM kunjungan k JOIN layanan l ON l.id = k.layanan_id JOIN kapster p ON p.id = k.kapster_id WHERE k.id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
if (!$k) redirect('antrean');
$sudah = q('SELECT id FROM transaksi WHERE kunjungan_id = ?', [$k['id']])->fetchColumn();
if ($sudah) redirect('nota', ['id' => $sudah]);
if ($k['status'] !== 'selesai') { flash('Selesaikan layanan dulu sebelum pembayaran.', 'error'); redirect('antrean'); }
$produk = q('SELECT * FROM produk WHERE stok > 0 ORDER BY nama')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        db()->beginTransaction();
        $items = [['layanan', $k['layanan_id'], $k['layanan'], 1, (int) $k['harga']]];
        $totalProduk = 0;
        foreach ($_POST['produk'] ?? [] as $pid => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) continue;
            $p = q('SELECT * FROM produk WHERE id = ? FOR UPDATE', [(int) $pid])->fetch();
            if (!$p || $p['stok'] < $qty) throw new RuntimeException('Stok ' . ($p['nama'] ?? 'produk') . ' tidak cukup.');
            q('UPDATE produk SET stok = stok - ? WHERE id = ?', [$qty, $p['id']]);
            $items[] = ['produk', $p['id'], $p['nama'], $qty, (int) $p['harga']];
            $totalProduk += $qty * $p['harga'];
        }
        $diskon = max(0, (int) $_POST['diskon']);
        $total = max(0, (int) $k['harga'] + $totalProduk - $diskon);
        $bayar = (int) $_POST['bayar'];
        $metode = in_array($_POST['metode'] ?? '', ['Tunai', 'QRIS', 'Transfer'], true) ? $_POST['metode'] : 'Tunai';
        if ($metode !== 'Tunai') $bayar = $total;
        if ($bayar < $total) throw new RuntimeException('Uang diterima kurang dari total.');
        // Komisi kapster dihitung dari harga layanan (bukan produk), setelah diskon dibebankan ke layanan
        $komisi = (int) round(max(0, $k['harga'] - $diskon) * $k['komisi_persen'] / 100);
        q('INSERT INTO transaksi (kode, kunjungan_id, kapster_id, total_layanan, total_produk, diskon, total, bayar, metode, komisi, kasir_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            ['TMP-' . bin2hex(random_bytes(4)), $k['id'], $k['kapster_id'], $k['harga'], $totalProduk, $diskon, $total, $bayar, $metode, $komisi, user()['id']]);
        $tid = (int) db()->lastInsertId();
        q('UPDATE transaksi SET kode = ? WHERE id = ?', ['TRX-' . date('ymd') . '-' . str_pad((string) $tid, 4, '0', STR_PAD_LEFT), $tid]);
        foreach ($items as [$jenis, $ref, $nama, $qty, $harga]) q('INSERT INTO transaksi_item (transaksi_id, jenis, ref_id, nama, qty, harga) VALUES (?,?,?,?,?,?)', [$tid, $jenis, $ref, $nama, $qty, $harga]);
        db()->commit();
        flash('Pembayaran diterima. Kembalian ' . rupiah($bayar - $total) . '.');
        redirect('nota', ['id' => $tid]);
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash($ex->getMessage(), 'error');
        redirect('kasir', ['id' => $k['id']]);
    }
}
$title = 'Kasir';
$sub = e($k['nama']) . ' · ' . e($k['layanan']) . ' oleh ' . e($k['kapster']);
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="grid-2" id="kasir" data-layanan="<?= (int) $k['harga'] ?>"><?= csrf_field() ?>
    <div class="card"><div class="card-head"><h2>Tambah produk</h2><span class="muted">opsional</span></div>
        <div class="table-wrap"><table><tbody>
            <?php foreach ($produk as $p): ?><tr><td><strong><?= e($p['nama']) ?></strong><small>stok <?= $p['stok'] ?></small></td><td><?= rupiah($p['harga']) ?></td>
                <td style="width:110px"><input type="number" name="produk[<?= $p['id'] ?>]" value="0" min="0" max="<?= $p['stok'] ?>" data-harga="<?= $p['harga'] ?>"></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
    <div class="card" style="align-self:start"><div class="card-head"><h2>Pembayaran</h2></div><div class="card-body">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px"><span class="muted"><?= e($k['layanan']) ?></span><span><?= rupiah($k['harga']) ?></span></div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px"><span class="muted">Produk</span><span id="t-produk">Rp 0</span></div>
        <div class="form-grid mt" style="margin-top:12px">
            <div><label>Diskon</label><input type="number" name="diskon" value="0" min="0" step="1000"></div>
            <div><label>Metode</label><select name="metode"><option>Tunai</option><option>QRIS</option><option>Transfer</option></select></div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin:18px 0 10px;border-top:1px solid var(--line);padding-top:14px"><span class="muted">TOTAL</span><span id="t-total" class="time" style="font-size:30px;color:var(--copper-2)">Rp 0</span></div>
        <label>Uang diterima</label><input type="number" name="bayar" min="0" step="1000" required>
        <p class="muted" style="margin:8px 0 0">Kembalian: <b id="t-kembali" style="color:var(--cream)">Rp 0</b></p>
        <button class="btn btn-copper btn-block mt"><?= icon('receipt', 15) ?> Simpan & cetak nota</button>
    </div></div>
</form>
<script>
(function () {
    var f = document.getElementById('kasir'), rp = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };
    function hitung() {
        var p = 0; f.querySelectorAll('input[data-harga]').forEach(function (i) { p += (+i.value || 0) * (+i.dataset.harga); });
        var t = Math.max(0, +f.dataset.layanan + p - (+f.diskon.value || 0));
        if (!f.bayar.dataset.touched) f.bayar.value = t;
        document.getElementById('t-produk').textContent = rp(p);
        document.getElementById('t-total').textContent = rp(t);
        document.getElementById('t-kembali').textContent = rp(Math.max(0, (+f.bayar.value || 0) - t));
    }
    f.bayar.addEventListener('input', function () { f.bayar.dataset.touched = 1; });
    f.addEventListener('input', hitung); hitung();
})();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
