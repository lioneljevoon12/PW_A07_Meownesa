<?php
$query = static fn (int $p) => http_build_query(array_filter(['kucing' => $filters['kucing'] ?? '', 'jenis' => $filters['jenis'] ?? ''], 'strlen') + ['page' => $p]);
?>
<?php if ($galat): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach (explode("\n", $galat) as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form method="post" action="<?= url('admin/kesehatan') ?>" class="card border-0 shadow-card mb-4">
    <?= csrf_field() ?>
    <div class="card-header bg-white fw-bold">Catat tindakan</div>
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label small mb-1" for="id_kucing">Kucing</label>
            <select class="form-select" id="id_kucing" name="id_kucing" required>
                <option value="">Pilih kucing</option>
                <?php foreach ($kucing as $k): ?><option value="<?= (int) $k['id_kucing'] ?>" <?= ($nilai['id_kucing'] ?? '') == $k['id_kucing'] ? 'selected' : '' ?>><?= e($k['nama_kucing'] . ' (' . $k['kode_kucing'] . ')') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1" for="jenis_tindakan">Jenis tindakan</label>
            <select class="form-select" id="jenis_tindakan" name="jenis_tindakan" required>
                <option value="">Pilih</option>
                <?php foreach ($jenisList as $j): ?><option <?= ($nilai['jenis_tindakan'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1" for="tanggal">Tanggal</label>
            <input class="form-control" type="date" id="tanggal" name="tanggal" max="<?= date('Y-m-d') ?>" value="<?= e($nilai['tanggal'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1" for="catatan">Catatan</label>
            <input class="form-control" id="catatan" name="catatan" maxlength="1000" value="<?= e($nilai['catatan'] ?? '') ?>">
        </div>
    </div>
    <div class="card-footer bg-white text-end"><button class="btn btn-brand">Simpan Riwayat</button></div>
</form>

<form method="get" action="<?= url('admin/kesehatan') ?>" class="row g-2 mb-3">
    <div class="col-md-4">
        <select class="form-select" name="kucing" aria-label="Filter kucing">
            <option value="">Semua kucing</option>
            <?php foreach ($kucing as $k): ?><option value="<?= (int) $k['id_kucing'] ?>" <?= ($filters['kucing'] ?? '') == $k['id_kucing'] ? 'selected' : '' ?>><?= e($k['nama_kucing']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select" name="jenis" aria-label="Filter jenis">
            <option value="">Semua jenis</option>
            <?php foreach ($jenisList as $j): ?><option <?= ($filters['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-brand">Terapkan</button></div>
</form>

<div class="card border-0 shadow-card">
    <div class="small text-muted px-3 py-2 border-bottom"><?= (int) $total ?> catatan</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Tanggal</th><th>Kucing</th><th>Tindakan</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap"><?= e(tanggal_id($r['tanggal'])) ?></td>
                    <td><?= e($r['nama_kucing']) ?> <span class="font-mono small text-muted"><?= e($r['kode_kucing']) ?></span></td>
                    <td class="fw-semibold"><?= e($r['jenis_tindakan']) ?></td>
                    <td class="small text-muted"><?= e($r['catatan'] ?? '') ?></td>
                    <td class="text-end">
                        <form method="post" action="<?= url('admin/kesehatan/' . (int) $r['id_kesehatan'] . '/hapus') ?>" class="js-konfirmasi" data-pesan="Hapus riwayat ini?">
                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($halamanAkhir > 1): ?>
        <nav class="d-flex justify-content-between align-items-center p-3 border-top" aria-label="Halaman">
            <a class="btn btn-sm btn-outline-secondary <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= url('admin/kesehatan') ?>?<?= e($query($halaman - 1)) ?>">&larr; Sebelumnya</a>
            <span class="small text-muted">Halaman <?= (int) $halaman ?> dari <?= (int) $halamanAkhir ?></span>
            <a class="btn btn-sm btn-outline-secondary <?= $halaman >= $halamanAkhir ? 'disabled' : '' ?>" href="<?= url('admin/kesehatan') ?>?<?= e($query($halaman + 1)) ?>">Berikutnya &rarr;</a>
        </nav>
    <?php endif; ?>
</div>
