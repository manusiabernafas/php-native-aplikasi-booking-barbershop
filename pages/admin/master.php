<?php
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch ($_POST['aksi'] ?? '') {
            case 'layanan':
                foreach ($_POST['harga'] ?? [] as $id => $h) q('UPDATE layanan SET harga = ?, durasi = ? WHERE id = ?', [max(0, (int) $h), max(15, (int) ($_POST['durasi'][$id] ?? 30)), (int) $id]);
                if (trim($_POST['baru_nama'] ?? '') !== '') q('INSERT INTO layanan (nama, durasi, harga) VALUES (?,?,?)', [trim($_POST['baru_nama']), max(15, (int) $_POST['baru_durasi']), max(0, (int) $_POST['baru_harga'])]);
                break;
            case 'kapster':
                foreach ($_POST['kp'] ?? [] as $id => $v) {
                    q('UPDATE kapster SET jam_mulai = ?, jam_selesai = ?, hari_libur = ?, komisi_persen = ?, aktif = ? WHERE id = ?', [
                        $v['mulai'], $v['selesai'], implode(',', array_map('intval', $v['libur'] ?? [])), min(100, max(0, (int) $v['komisi'])), isset($v['aktif']) ? 1 : 0, (int) $id]);
                }
                if (trim($_POST['baru_kapster'] ?? '') !== '') q('INSERT INTO kapster (nama, spesialis) VALUES (?,?)', [trim($_POST['baru_kapster']), trim($_POST['baru_spesialis'] ?? '')]);
                break;
            case 'produk':
                foreach ($_POST['p'] ?? [] as $id => $v) q('UPDATE produk SET harga = ?, stok = ? WHERE id = ?', [max(0, (int) $v['harga']), max(0, (int) $v['stok']), (int) $id]);
                if (trim($_POST['baru_produk'] ?? '') !== '') q('INSERT INTO produk (nama, harga, stok) VALUES (?,?,?)', [trim($_POST['baru_produk']), max(0, (int) $_POST['baru_harga_p']), max(0, (int) $_POST['baru_stok'])]);
                break;
            case 'toko':
                q('UPDATE pengaturan SET nama = ?, alamat = ?, telepon = ?, hari_booking_maks = ? WHERE id = 1', [trim($_POST['nama']), trim($_POST['alamat']), trim($_POST['telepon']), min(30, max(1, (int) $_POST['hari_booking_maks']))]);
                break;
        }
        flash('Disimpan.');
    } catch (PDOException $e) {
        flash('Gagal menyimpan.', 'error');
    }
    redirect('master');
}
$layanan = q('SELECT * FROM layanan ORDER BY id')->fetchAll();
$kapster = q('SELECT * FROM kapster ORDER BY id')->fetchAll();
$produk = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
$set = setting();
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$title = 'Pengaturan';
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="aksi" value="kapster">
    <div class="card-head"><h2>Kapster, jam kerja & komisi</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Kapster</th><th>Jam kerja</th><th>Hari libur</th><th>Komisi %</th><th>Aktif</th></tr></thead>
        <tbody><?php foreach ($kapster as $k): $lib = array_filter(explode(',', $k['hari_libur']), 'strlen'); ?>
            <tr><td><strong><?= e($k['nama']) ?></strong><small><?= e($k['spesialis']) ?></small></td>
                <td style="white-space:nowrap"><input type="time" name="kp[<?= $k['id'] ?>][mulai]" value="<?= substr($k['jam_mulai'], 0, 5) ?>" style="width:110px"> – <input type="time" name="kp[<?= $k['id'] ?>][selesai]" value="<?= substr($k['jam_selesai'], 0, 5) ?>" style="width:110px"></td>
                <td><?php foreach ($hari as $i => $h): ?><label style="display:inline-flex;gap:3px;margin:0 6px 0 0;text-transform:none;letter-spacing:0;font-size:12.5px"><input type="checkbox" name="kp[<?= $k['id'] ?>][libur][]" value="<?= $i ?>" <?= in_array((string) $i, $lib, true) ? 'checked' : '' ?>><?= $h ?></label><?php endforeach; ?></td>
                <td style="width:90px"><input type="number" name="kp[<?= $k['id'] ?>][komisi]" value="<?= $k['komisi_persen'] ?>" min="0" max="100"></td>
                <td><input type="checkbox" name="kp[<?= $k['id'] ?>][aktif]" <?= $k['aktif'] ? 'checked' : '' ?>></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="card-body filters"><input type="text" name="baru_kapster" placeholder="Nama kapster baru"><input type="text" name="baru_spesialis" placeholder="Spesialis"><button class="btn btn-copper">Simpan</button></div>
</form>
<div class="grid-2 mt">
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="aksi" value="layanan">
        <div class="card-head"><h2>Layanan</h2></div>
        <div class="table-wrap"><table><thead><tr><th>Layanan</th><th>Durasi (menit)</th><th>Harga</th></tr></thead><tbody>
            <?php foreach ($layanan as $l): ?><tr><td><strong><?= e($l['nama']) ?></strong></td><td style="width:120px"><input type="number" name="durasi[<?= $l['id'] ?>]" value="<?= $l['durasi'] ?>" step="15" min="15"></td><td style="width:140px"><input type="number" name="harga[<?= $l['id'] ?>]" value="<?= $l['harga'] ?>" step="5000"></td></tr><?php endforeach; ?>
            <tr><td><input type="text" name="baru_nama" placeholder="Layanan baru"></td><td><input type="number" name="baru_durasi" value="30" step="15"></td><td><input type="number" name="baru_harga" placeholder="Harga"></td></tr>
        </tbody></table></div>
        <div class="card-body"><button class="btn btn-copper">Simpan layanan</button></div>
    </form>
    <div>
        <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="aksi" value="produk">
            <div class="card-head"><h2>Produk & stok</h2></div>
            <div class="table-wrap"><table><tbody>
                <?php foreach ($produk as $p): ?><tr><td><strong><?= e($p['nama']) ?></strong></td><td style="width:120px"><input type="number" name="p[<?= $p['id'] ?>][harga]" value="<?= $p['harga'] ?>" step="5000"></td><td style="width:80px"><input type="number" name="p[<?= $p['id'] ?>][stok]" value="<?= $p['stok'] ?>"></td></tr><?php endforeach; ?>
                <tr><td><input type="text" name="baru_produk" placeholder="Produk baru"></td><td><input type="number" name="baru_harga_p" placeholder="Harga"></td><td><input type="number" name="baru_stok" placeholder="Stok"></td></tr>
            </tbody></table></div>
            <div class="card-body"><button class="btn btn-copper">Simpan produk</button></div>
        </form>
        <form method="post" class="card mt"><?= csrf_field() ?><input type="hidden" name="aksi" value="toko">
            <div class="card-head"><h2>Profil barbershop</h2></div>
            <div class="card-body"><div class="form-grid">
                <div class="full"><label>Nama</label><input type="text" name="nama" value="<?= e($set['nama']) ?>"></div>
                <div class="full"><label>Alamat</label><input type="text" name="alamat" value="<?= e($set['alamat']) ?>"></div>
                <div><label>Telepon / WA</label><input type="text" name="telepon" value="<?= e($set['telepon']) ?>"></div>
                <div><label>Booking maks (hari ke depan)</label><input type="number" name="hari_booking_maks" value="<?= (int) $set['hari_booking_maks'] ?>" min="1" max="30"></div>
            </div><button class="btn btn-copper mt">Simpan</button></div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
