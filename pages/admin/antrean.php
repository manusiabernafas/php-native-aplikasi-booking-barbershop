<?php
$rows = q("SELECT k.*, l.nama layanan, l.harga, p.nama kapster, t.id trx_id FROM kunjungan k JOIN layanan l ON l.id = k.layanan_id JOIN kapster p ON p.id = k.kapster_id
           LEFT JOIN transaksi t ON t.kunjungan_id = k.id WHERE k.tanggal = CURDATE() ORDER BY FIELD(k.status,'dilayani','menunggu','booking','selesai','tidak_datang','batal'), k.mulai")->fetchAll();
$hit = array_count_values(array_column($rows, 'status'));
$omzet = (int) q('SELECT COALESCE(SUM(total),0) FROM transaksi WHERE DATE(created_at) = CURDATE()')->fetchColumn();
$nowMin = (int) date('G') * 60 + (int) date('i');
$title = 'Antrean hari ini';
$sub = tgl(date('Y-m-d')) . ' · ' . count($rows) . ' kunjungan';
$actions = '<a class="btn btn-copper" href="' . url('walkin') . '">' . icon('plus', 15) . ' Tambah walk-in</a>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="stats">
    <div class="stat"><small>Sedang dilayani</small><strong><?= $hit['dilayani'] ?? 0 ?></strong><span>kursi terisi</span></div>
    <div class="stat"><small>Menunggu & booking</small><strong><?= ($hit['menunggu'] ?? 0) + ($hit['booking'] ?? 0) ?></strong><span><?= $hit['menunggu'] ?? 0 ?> sudah datang</span></div>
    <div class="stat"><small>Selesai</small><strong><?= $hit['selesai'] ?? 0 ?></strong><span><?= $hit['tidak_datang'] ?? 0 ?> tidak datang</span></div>
    <div class="stat"><small>Omzet hari ini</small><strong class="copper" style="font-size:28px"><?= rupiah($omzet) ?></strong></div>
</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Jam</th><th>Pelanggan</th><th>Layanan</th><th>Kapster</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $telat = $r['status'] === 'booking' && $r['mulai'] + 15 < $nowMin; ?>
            <tr>
                <td><span class="time"><?= menit_ke_jam((int) $r['mulai']) ?></span><small>s/d <?= menit_ke_jam((int) $r['selesai']) ?></small></td>
                <td><strong><?= e($r['nama']) ?></strong><small><?= $r['tipe'] === 'booking' ? 'Booking online' : 'Walk-in' ?> · <?= e($r['kode']) ?></small></td>
                <td><?= e($r['layanan']) ?><small><?= rupiah($r['harga']) ?></small></td>
                <td><?= e($r['kapster']) ?></td>
                <td><?= badge($r['status']) ?><?= $telat ? ' <small style="color:var(--red)">telat datang</small>' : '' ?></td>
                <td><div class="actions">
                    <?php if ($r['status'] === 'booking'): ?>
                        <form method="post" action="<?= url('aksi') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm" name="aksi" value="datang">Sudah datang</button></form>
                        <form method="post" action="<?= url('aksi') ?>" data-confirm="Tandai <?= e($r['nama']) ?> tidak datang?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm" name="aksi" value="tidak_datang">Tidak datang</button></form>
                        <?php if ($r['telepon']): ?><a class="btn btn-sm" target="_blank" href="<?= wa_link($r['telepon'], "Halo {$r['nama']}, mengingatkan booking kamu di " . setting()['nama'] . ' hari ini jam ' . menit_ke_jam((int) $r['mulai']) . " bersama {$r['kapster']}. Ditunggu ya!") ?>"><?= icon('message', 13) ?></a><?php endif; ?>
                    <?php elseif ($r['status'] === 'menunggu'): ?>
                        <form method="post" action="<?= url('aksi') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-green" name="aksi" value="mulai"><?= icon('play', 12) ?> Mulai</button></form>
                    <?php elseif ($r['status'] === 'dilayani'): ?>
                        <form method="post" action="<?= url('aksi') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-copper" name="aksi" value="selesai"><?= icon('check', 13) ?> Selesai & bayar</button></form>
                    <?php elseif ($r['status'] === 'selesai' && !$r['trx_id']): ?>
                        <a class="btn btn-sm btn-copper" href="<?= url('kasir', ['id' => $r['id']]) ?>">Bayar</a>
                    <?php elseif ($r['trx_id']): ?>
                        <a class="btn btn-sm" href="<?= url('nota', ['id' => $r['trx_id']]) ?>"><?= icon('receipt', 13) ?> Nota</a>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada antrean hari ini.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
