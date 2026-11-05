<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('antrean');
$k = q('SELECT * FROM kunjungan WHERE id = ?', [(int) ($_POST['id'] ?? 0)])->fetch();
$aksi = $_POST['aksi'] ?? '';
$alur = ['datang' => ['booking', 'menunggu'], 'tidak_datang' => ['booking', 'tidak_datang'], 'batal' => ['booking', 'batal'], 'mulai' => ['menunggu', 'dilayani'], 'selesai' => ['dilayani', 'selesai']];
if (!$k || !isset($alur[$aksi]) || $k['status'] !== $alur[$aksi][0]) {
    flash('Status antrean sudah berubah, muat ulang halaman.', 'error');
    redirect('antrean');
}
if ($aksi === 'mulai') {
    // Satu kapster hanya boleh melayani satu pelanggan pada saat yang sama
    $sibuk = q("SELECT nama FROM kunjungan WHERE kapster_id = ? AND tanggal = CURDATE() AND status = 'dilayani'", [$k['kapster_id']])->fetchColumn();
    if ($sibuk) { flash("Kapster masih melayani $sibuk. Selesaikan dulu.", 'error'); redirect('antrean'); }
}
$kolom = ['mulai' => ', dilayani_at = NOW()', 'selesai' => ', selesai_at = NOW()'][$aksi] ?? '';
q("UPDATE kunjungan SET status = ? $kolom WHERE id = ? AND status = ?", [$alur[$aksi][1], $k['id'], $alur[$aksi][0]]);
if ($aksi === 'selesai') redirect('kasir', ['id' => $k['id']]);
flash(['datang' => "{$k['nama']} masuk antrean menunggu.", 'tidak_datang' => 'Ditandai tidak datang, slot dibebaskan.', 'batal' => 'Booking dibatalkan.', 'mulai' => "Mulai melayani {$k['nama']}."][$aksi]);
redirect('antrean');
