<p class="text-muted">Kucing yang sudah diadopsi dan kabar kondisi terakhirnya. Pembaruan lebih dari 7 hari ditandai terlambat.</p>
<div class="card border-0 shadow-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Kucing</th><th>Adopter</th><th>Serah terima</th><th>Kabar terakhir</th><th>Kondisi</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada adopsi yang diserahterimakan.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <?php $acuan = $r['terakhir'] ?? $r['tanggal_serah_terima']; $telat = (strtotime('today') - strtotime($acuan)) / 86400 > 7; ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['nama_kucing']) ?></td>
                    <td><?= e($r['nama_pemohon']) ?></td>
                    <td><?= e(tanggal_id($r['tanggal_serah_terima'])) ?></td>
                    <td><?= $r['terakhir'] ? e(tanggal_id($r['terakhir'])) : '<span class="text-muted">Belum ada</span>' ?> <?= $telat ? '<span class="badge text-bg-danger ms-1">Terlambat</span>' : '' ?></td>
                    <td><?= e($r['kondisi'] ?? '-') ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-brand" href="<?= url('admin/adopsi/' . (int) $r['id_pengajuan']) ?>">Catat</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
