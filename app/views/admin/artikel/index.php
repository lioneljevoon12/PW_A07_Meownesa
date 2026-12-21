<?php
$query = static fn (int $p) => http_build_query(array_filter(['status' => $filters['status'] ?? ''], 'strlen') + ['page' => $p]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-sm <?= empty($filters['status']) ? 'btn-brand' : 'btn-outline-secondary' ?>" href="<?= url('admin/artikel') ?>">Semua (<?= array_sum($jumlah) ?>)</a>
        <?php foreach ($statusList as $kode => $label): ?>
            <a class="btn btn-sm <?= ($filters['status'] ?? '') === $kode ? 'btn-brand' : 'btn-outline-secondary' ?>" href="<?= url('admin/artikel') ?>?status=<?= e($kode) ?>"><?= e($label) ?> (<?= (int) ($jumlah[$kode] ?? 0) ?>)</a>
        <?php endforeach; ?>
    </div>
    <a class="btn btn-brand" href="<?= url('admin/artikel/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Tulis Artikel</a>
</div>

<div class="card border-0 shadow-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada artikel.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['judul']) ?> <?= $r['is_pinned'] ? '<i class="bi bi-pin-angle-fill text-warning" title="Disematkan"></i>' : '' ?></td>
                    <td class="small"><?= e($r['kategori']) ?></td>
                    <td><span class="badge text-bg-<?= ['PUBLISHED' => 'success', 'DRAFT' => 'secondary', 'ARCHIVED' => 'dark'][$r['status_publikasi']] ?? 'secondary' ?>"><?= e($statusList[$r['status_publikasi']] ?? $r['status_publikasi']) ?></span></td>
                    <td class="small text-nowrap"><?= e(tanggal_id($r['tanggal_diterbitkan'] ?? $r['tanggal_dibuat'])) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($r['status_publikasi'] === 'PUBLISHED'): ?><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= url('artikel/' . e($r['slug'])) ?>">Lihat</a><?php endif; ?>
                        <a class="btn btn-sm btn-outline-brand" href="<?= url('admin/artikel/' . (int) $r['id_artikel'] . '/ubah') ?>">Ubah</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($halamanAkhir > 1): ?>
        <nav class="d-flex justify-content-between align-items-center p-3 border-top" aria-label="Halaman">
            <a class="btn btn-sm btn-outline-secondary <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= url('admin/artikel') ?>?<?= e($query($halaman - 1)) ?>">&larr; Sebelumnya</a>
            <span class="small text-muted">Halaman <?= (int) $halaman ?> dari <?= (int) $halamanAkhir ?></span>
            <a class="btn btn-sm btn-outline-secondary <?= $halaman >= $halamanAkhir ? 'disabled' : '' ?>" href="<?= url('admin/artikel') ?>?<?= e($query($halaman + 1)) ?>">Berikutnya &rarr;</a>
        </nav>
    <?php endif; ?>
</div>
