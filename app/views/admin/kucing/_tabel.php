<?php
$query = static fn (int $p) => http_build_query(array_filter(['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? '', 'kampus' => $filters['kampus'] ?? ''], 'strlen') + ['page' => $p]);
?>
<div class="small text-muted px-3 py-2 border-bottom"><?= (int) $total ?> kucing ditemukan</div>
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr><th>Kucing</th><th>Kode</th><th>Lokasi</th><th>Kelamin</th><th>Steril</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data yang cocok.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= e(img($r['foto'])) ?>" alt="" width="44" height="44" class="rounded-circle object-fit-cover border">
                        <span class="fw-semibold"><?= e($r['nama_kucing']) ?></span>
                    </div>
                </td>
                <td class="font-mono small"><?= e($r['kode_kucing']) ?></td>
                <td class="small"><?= e($r['nama_lokasi']) ?><br><span class="text-muted"><?= e($r['nama_kampus']) ?></span></td>
                <td><?= e($r['jenis_kelamin']) ?></td>
                <td><?= $r['status_steril'] === 'Sudah' ? '<span class="badge text-bg-success">Sudah</span>' : '<span class="badge text-bg-light border">Belum</span>' ?></td>
                <td><?= status_badge($r['status_kucing']) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-brand" href="<?= url('admin/kucing/' . (int) $r['id_kucing'] . '/ubah') ?>">Ubah</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($halamanAkhir > 1): ?>
    <nav class="d-flex justify-content-between align-items-center p-3 border-top" aria-label="Halaman">
        <a class="btn btn-sm btn-outline-secondary js-halaman <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= url('admin/kucing') ?>?<?= e($query($halaman - 1)) ?>">&larr; Sebelumnya</a>
        <span class="small text-muted">Halaman <?= (int) $halaman ?> dari <?= (int) $halamanAkhir ?></span>
        <a class="btn btn-sm btn-outline-secondary js-halaman <?= $halaman >= $halamanAkhir ? 'disabled' : '' ?>" href="<?= url('admin/kucing') ?>?<?= e($query($halaman + 1)) ?>">Berikutnya &rarr;</a>
    </nav>
<?php endif; ?>
