<?php
// Booking online untuk pelanggan: pilih layanan → kapster → tanggal → jam (slot dihitung otomatis) → isi data
$set = setting();
$layanan = q('SELECT * FROM layanan ORDER BY id')->fetchAll();
$kapster = q('SELECT * FROM kapster WHERE aktif = 1 ORDER BY id')->fetchAll();
$lid = (int) ($_GET['layanan'] ?? $_POST['layanan_id'] ?? $layanan[0]['id']);
$kid = (int) ($_GET['kapster'] ?? $_POST['kapster_id'] ?? $kapster[0]['id']);
$tgl = $_GET['tanggal'] ?? $_POST['tanggal'] ?? date('Y-m-d');
$maks = date('Y-m-d', strtotime('+' . $set['hari_booking_maks'] . ' days'));
if ($tgl < date('Y-m-d') || $tgl > $maks) $tgl = date('Y-m-d');
$L = array_values(array_filter($layanan, fn ($x) => (int) $x['id'] === $lid))[0] ?? $layanan[0];
$K = array_values(array_filter($kapster, fn ($x) => (int) $x['id'] === $kid))[0] ?? $kapster[0];
$slots = slot_tersedia($K, $tgl, (int) $L['durasi']);
$selesai = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mulai = (int) ($_POST['mulai'] ?? -1);
        $nama = trim($_POST['nama'] ?? '');
        $telp = trim($_POST['telepon'] ?? '');
        if ($nama === '' || !preg_match('/^[0-9+]{9,15}$/', $telp)) throw new RuntimeException('Isi nama dan nomor WhatsApp yang valid.');
        db()->beginTransaction();
        // Kunci baris kapster lalu hitung ulang slot di dalam transaksi supaya dua orang tidak mendapat jam yang sama
        q('SELECT id FROM kapster WHERE id = ? FOR UPDATE', [$K['id']]);
        if (!in_array($mulai, slot_tersedia($K, $tgl, (int) $L['durasi']), true)) throw new RuntimeException('Maaf, jam tersebut baru saja terisi. Pilih jam lain.');
        // Batasi 2 booking aktif per nomor WA agar slot tidak diborong
        $aktif = (int) q("SELECT COUNT(*) FROM kunjungan WHERE telepon = ? AND status = 'booking' AND tanggal >= CURDATE()", [$telp])->fetchColumn();
        if ($aktif >= 2) throw new RuntimeException('Nomor ini sudah punya 2 booking aktif.');
        q("INSERT INTO kunjungan (kode, tipe, tanggal, mulai, selesai, kapster_id, layanan_id, nama, telepon, status, catatan) VALUES (?, 'booking', ?, ?, ?, ?, ?, ?, ?, 'booking', ?)",
            ['TMP-' . bin2hex(random_bytes(4)), $tgl, $mulai, $mulai + $L['durasi'], $K['id'], $L['id'], $nama, $telp, trim($_POST['catatan'] ?? '') ?: null]);
        $id = (int) db()->lastInsertId();
        $kode = 'BK-' . date('ymd', strtotime($tgl)) . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        q('UPDATE kunjungan SET kode = ? WHERE id = ?', [$kode, $id]);
        db()->commit();
        $selesai = ['kode' => $kode, 'jam' => menit_ke_jam($mulai)];
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        $error = $ex->getMessage();
        $slots = slot_tersedia($K, $tgl, (int) $L['durasi']);
    }
}
$namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Booking · <?= e($set['nama']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="public">
    <div class="public-head"><div class="brand" style="margin:0"><span class="pole"><?= icon('scissors', 20) ?></span><div><strong><?= e($set['nama']) ?></strong><small><?= e($set['alamat']) ?></small></div></div>
        <a class="btn" href="<?= url('booking.cek') ?>">Cek / batalkan booking</a></div>
    <?php if ($selesai): ?>
        <div class="card ticket"><span class="badge badge-green">Booking berhasil</span>
            <div class="code"><?= e($selesai['kode']) ?></div>
            <p style="font-size:17px"><?= e($L['nama']) ?> bersama <b><?= e($K['nama']) ?></b><br><?= $namaHari[(int) date('w', strtotime($tgl))] ?>, <?= tgl($tgl) ?> pukul <b><?= $selesai['jam'] ?></b></p>
            <p class="muted">Datang 10 menit lebih awal. Booking hangus bila terlambat lebih dari 15 menit.</p>
            <a class="btn btn-copper mt" href="<?= url('booking') ?>">Booking lagi</a></div>
    <?php else: ?>
        <h1 class="hero-title">Booking kursi,<br>tanpa antre.</h1>
        <?php if ($error): ?><div class="alert alert-error mt"><?= e($error) ?></div><?php endif; ?>
        <form method="get" id="pilih"><input type="hidden" name="page" value="booking">
            <div class="step-label"><span>1</span>Pilih layanan</div>
            <div class="options"><?php foreach ($layanan as $l): ?><label class="opt"><input type="radio" name="layanan" value="<?= $l['id'] ?>" <?= (int) $l['id'] === (int) $L['id'] ? 'checked' : '' ?> onchange="this.form.submit()"><b><?= e($l['nama']) ?></b><small><?= $l['durasi'] ?> menit · <?= e($l['deskripsi']) ?></small><span class="price"><?= rupiah($l['harga']) ?></span></label><?php endforeach; ?></div>
            <div class="step-label"><span>2</span>Pilih kapster</div>
            <div class="options"><?php foreach ($kapster as $k): ?><label class="opt"><input type="radio" name="kapster" value="<?= $k['id'] ?>" <?= (int) $k['id'] === (int) $K['id'] ? 'checked' : '' ?> onchange="this.form.submit()"><b><?= e($k['nama']) ?></b><small><?= e($k['spesialis']) ?></small><small style="display:block;margin-top:4px"><?= substr($k['jam_mulai'], 0, 5) ?>–<?= substr($k['jam_selesai'], 0, 5) ?></small></label><?php endforeach; ?></div>
            <div class="step-label"><span>3</span>Pilih tanggal</div>
            <div class="slots"><?php for ($i = 0; $i <= $set['hari_booking_maks']; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?><label class="slot" style="font-size:14px"><input type="radio" name="tanggal" value="<?= $d ?>" <?= $d === $tgl ? 'checked' : '' ?> onchange="this.form.submit()"><?= substr($namaHari[(int) date('w', strtotime($d))], 0, 3) ?><br><?= date('d/m', strtotime($d)) ?></label><?php endfor; ?></div>
        </form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="layanan_id" value="<?= $L['id'] ?>"><input type="hidden" name="kapster_id" value="<?= $K['id'] ?>"><input type="hidden" name="tanggal" value="<?= e($tgl) ?>">
            <div class="step-label"><span>4</span>Pilih jam · <?= e($K['nama']) ?>, <?= tgl($tgl) ?></div>
            <?php if ($slots): ?><div class="slots"><?php foreach ($slots as $i => $m): ?><label class="slot"><input type="radio" name="mulai" value="<?= $m ?>" required <?= $i === 0 ? 'checked' : '' ?>><?= menit_ke_jam($m) ?></label><?php endforeach; ?></div>
            <?php else: ?><div class="card card-body muted">Tidak ada jam kosong (kapster libur atau sudah penuh). Coba tanggal atau kapster lain.</div><?php endif; ?>
            <div class="step-label"><span>5</span>Data kamu</div>
            <div class="card card-body"><div class="form-grid">
                <div><label>Nama</label><input type="text" name="nama" required></div><div><label>No. WhatsApp</label><input type="text" name="telepon" required></div>
                <div class="full"><label>Catatan (opsional)</label><input type="text" name="catatan" placeholder="Contoh: mau model mid fade"></div>
            </div><button class="btn btn-copper btn-block mt" <?= $slots ? '' : 'disabled' ?>><?= icon('calendar', 15) ?> Konfirmasi booking <?= e($L['nama']) ?> · <?= rupiah($L['harga']) ?></button></div>
        </form>
    <?php endif; ?>
    <p class="muted" style="text-align:center;margin-top:30px;font-size:13px"><a href="<?= url('login') ?>">Login kasir</a></p>
</div></body></html>
