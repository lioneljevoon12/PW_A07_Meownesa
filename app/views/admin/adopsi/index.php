<?php
$query = static fn (int $p) => http_build_query(array_filter(['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''], 'strlen') + ['page' => $p]);
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm <?= empty($filters['status']) ? 'btn-brand' : 'btn-outline-secondary' ?>" href="<?= url('admin/adopsi') ?>">Semua (<?= array_sum($jumlah) ?>)</a>
    <?php foreach ($status as $kode => $label): ?>
        <a class="btn btn-sm <?= ($filters['status'] ?? '') === $kode ? 'btn-brand' : 'btn-outline-secondary' ?>" href="<?= url('admin/adopsi') ?>?status=<?= e($kode) ?>"><?= e(explode(',', $label)[0]) ?> (<?= (int) ($jumlah[$kode] ?? 0) ?>)</a>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= url('admin/adopsi') ?>" class="row g-2 mb-3">
    <?php if (!empty($filters['status'])): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
    <div class="col-md-6"><input type="search" class="form-control" name="q" placeholder="Cari nomor, pemohon, atau kucing" value="<?= e($filters['q'] ?? '') ?>" aria-label="Cari"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-brand">Cari</button></div>
</form>

<div class="card border-0 shadow-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>No. Pengajuan</th><th>Pemohon</th><th>Kucing</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengajuan.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="font-mono small"><?= e($r['nomor_pengajuan']) ?></td>
                    <td><?= e($r['nama_pemohon']) ?></td>
                    <td><?= e($r['nama_kucing']) ?></td>
                    <td><?= e(tanggal_id($r['tanggal_pengajuan'])) ?></td>
                    <td><?= badge_pengajuan($r['status_pengajuan'], $status) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-brand" href="<?= url('admin/adopsi/' . (int) $r['id_pengajuan']) ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($halamanAkhir > 1): ?>
        <nav class="d-flex justify-content-between align-items-center p-3 border-top" aria-label="Halaman">
            <a class="btn btn-sm btn-outline-secondary <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= url('admin/adopsi') ?>?<?= e($query($halaman - 1)) ?>">&larr; Sebelumnya</a>
            <span class="small text-muted">Halaman <?= (int) $halaman ?> dari <?= (int) $halamanAkhir ?></span>
            <a class="btn btn-sm btn-outline-secondary <?= $halaman >= $halamanAkhir ? 'disabled' : '' ?>" href="<?= url('admin/adopsi') ?>?<?= e($query($halaman + 1)) ?>">Berikutnya &rarr;</a>
        </nav>
    <?php endif; ?>
</div>
