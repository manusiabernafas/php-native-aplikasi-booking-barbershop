<?php
$layanan = q('SELECT * FROM layanan ORDER BY id')->fetchAll();
$kapster = q('SELECT * FROM kapster WHERE aktif = 1 ORDER BY id')->fetchAll();
$hari = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $l = q('SELECT * FROM layanan WHERE id = ?', [(int) $_POST['layanan_id']])->fetch();
        if (!$l || trim($_POST['nama'] ?? '') === '') throw new RuntimeException('Pilih layanan dan isi nama pelanggan.');
        db()->beginTransaction();
        // Kapster dipilih manual, atau otomatis: siapa yang slot kosongnya paling cepat
        $pilihan = (int) $_POST['kapster_id'] ? array_filter($kapster, fn ($k) => $k['id'] == $_POST['kapster_id']) : $kapster;
        $terbaik = null;
        foreach ($pilihan as $kp) {
            q('SELECT id FROM kapster WHERE id = ? FOR UPDATE', [$kp['id']]);
            $slot = slot_tersedia($kp, $hari, (int) $l['durasi']);
            // slot_tersedia() sudah memberi jeda 15 menit dari sekarang untuk persiapan kursi
            if ($slot && ($terbaik === null || $slot[0] < $terbaik[1])) $terbaik = [$kp, $slot[0]];
        }
        if (!$terbaik) throw new RuntimeException('Tidak ada slot kosong lagi hari ini untuk layanan ini.');
        [$kp, $mulai] = $terbaik;
        q("INSERT INTO kunjungan (kode, tipe, tanggal, mulai, selesai, kapster_id, layanan_id, nama, telepon, status) VALUES (?, 'walkin', ?, ?, ?, ?, ?, ?, ?, 'menunggu')",
            ['TMP-' . bin2hex(random_bytes(4)), $hari, $mulai, $mulai + $l['durasi'], $kp['id'], $l['id'], trim($_POST['nama']), trim($_POST['telepon'] ?? '') ?: null]);
        $id = (int) db()->lastInsertId();
        q('UPDATE kunjungan SET kode = ? WHERE id = ?', ['WI-' . date('ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT), $id]);
        db()->commit();
        flash(trim($_POST['nama']) . " masuk antrean {$kp['nama']} jam " . menit_ke_jam($mulai) . '.');
        redirect('antrean');
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash($ex->getMessage(), 'error');
        redirect('walkin');
    }
}
// Perkiraan jam tersedia tiap kapster untuk layanan terpendek, sebagai panduan kasir
$durMin = (int) min(array_column($layanan, 'durasi'));
$title = 'Pelanggan walk-in';
$sub = 'Pilih kapster tertentu atau biarkan sistem memilih yang paling cepat kosong';
require __DIR__ . '/../../includes/header.php';
?>
<form method="post" class="grid-2"><?= csrf_field() ?>
    <div class="card"><div class="card-head"><h2>Layanan</h2></div><div class="card-body"><div class="options">
        <?php foreach ($layanan as $i => $l): ?><label class="opt"><input type="radio" name="layanan_id" value="<?= $l['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>><b><?= e($l['nama']) ?></b><small><?= $l['durasi'] ?> menit</small><span class="price"><?= rupiah($l['harga']) ?></span></label><?php endforeach; ?>
    </div></div></div>
    <div class="card" style="align-self:start"><div class="card-head"><h2>Pelanggan & kapster</h2></div><div class="card-body">
        <div class="form-grid">
            <div class="full"><label>Nama pelanggan</label><input type="text" name="nama" required autofocus></div>
            <div class="full"><label>No. WhatsApp (opsional)</label><input type="text" name="telepon"></div>
            <div class="full"><label>Kapster</label><select name="kapster_id"><option value="0">Otomatis: paling cepat kosong</option>
                <?php foreach ($kapster as $kp): $s = slot_tersedia($kp, $hari, $durMin); ?><option value="<?= $kp['id'] ?>"><?= e($kp['nama']) ?> · <?= $s ? 'kosong jam ' . menit_ke_jam($s[0]) : 'penuh / libur' ?></option><?php endforeach; ?></select></div>
        </div>
        <button class="btn btn-copper btn-block mt"><?= icon('plus', 15) ?> Masukkan ke antrean</button>
    </div></div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
