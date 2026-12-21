<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <form method="get" action="<?= url('admin/feeding') ?>" class="d-flex align-items-end gap-2">
        <div>
            <label class="form-label small mb-1" for="tanggal">Tanggal</label>
            <input class="form-control" type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>">
        </div>
        <button class="btn btn-outline-brand">Tampilkan</button>
    </form>
    <div class="d-flex gap-2 flex-wrap">
        <span class="badge text-bg-success fs-6"><?= $ringkas['tuntas'] ?> tuntas</span>
        <span class="badge text-bg-warning fs-6"><?= $ringkas['terjadwal'] ?> terjadwal</span>
        <span class="badge text-bg-secondary fs-6"><?= $ringkas['belum'] ?> belum dicatat</span>
    </div>
</div>

<div class="card border-0 shadow-card mb-4">
    <div class="card-header bg-white fw-bold">Rekap per lokasi, <?= e(tanggal_id($tanggal)) ?></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Lokasi</th><th>Kucing</th><th style="min-width:360px">Catat feeding</th></tr></thead>
            <tbody>
            <?php foreach ($lokasi as $l): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e($l['nama_lokasi']) ?></div>
                        <div class="small text-muted"><?= e($l['nama_kampus']) ?></div>
                    </td>
                    <td><?= (int) $l['jumlah_kucing'] ?></td>
                    <td>
                        <form method="post" action="<?= url('admin/feeding') ?>" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                            <input type="hidden" name="id_lokasi" value="<?= (int) $l['id_lokasi'] ?>">
                            <select class="form-select form-select-sm w-auto" name="status_pemberian" aria-label="Status">
                                <?php foreach ($statusList as $s): ?><option <?= $l['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                            </select>
                            <input class="form-control form-control-sm" name="catatan" maxlength="500" placeholder="Catatan" value="<?= e($l['catatan'] ?? '') ?>" aria-label="Catatan">
                            <button class="btn btn-sm <?= $l['status'] ? 'btn-outline-brand' : 'btn-brand' ?>"><?= $l['status'] ? 'Ubah' : 'Catat' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-card">
    <div class="card-header bg-white fw-bold">Catatan terbaru</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Tanggal</th><th>Lokasi</th><th>Status</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
            <?php if (!$riwayat): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada catatan.</td></tr><?php endif; ?>
            <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td><?= e(tanggal_id($r['tanggal'])) ?></td>
                    <td><?= e($r['nama_lokasi']) ?></td>
                    <td><span class="badge text-bg-<?= $r['status_pemberian'] === 'Tuntas' ? 'success' : 'warning' ?>"><?= e($r['status_pemberian']) ?></span></td>
                    <td class="small text-muted"><?= e($r['catatan'] ?? '') ?></td>
                    <td class="text-end">
                        <form method="post" action="<?= url('admin/feeding/' . (int) $r['id_pemberian'] . '/hapus') ?>" class="js-konfirmasi" data-pesan="Hapus catatan feeding ini?">
                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
