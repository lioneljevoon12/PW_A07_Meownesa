<?php
$baru = $kucing === null;
$v = static fn (string $k) => e($nilai[$k] ?? '');
$aksi = $baru ? url('admin/kucing') : url('admin/kucing/' . (int) $kucing['id_kucing']);
?>
<?php if ($galat): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach (explode("\n", $galat) as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="post" action="<?= $aksi ?>" enctype="multipart/form-data" class="card border-0 shadow-card">
            <?= csrf_field() ?>
            <div class="card-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="nama_kucing">Nama kucing <span class="text-danger">*</span></label>
                    <input class="form-control" id="nama_kucing" name="nama_kucing" maxlength="100" value="<?= $v('nama_kucing') ?>" required>
                </div>
                <?php if (!$baru): ?>
                    <div class="col-12"><span class="small text-muted">Kode kucing: </span><span class="font-mono fw-semibold"><?= e($kucing['kode_kucing']) ?></span></div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label" for="id_lokasi">Lokasi <span class="text-danger">*</span></label>
                    <select class="form-select" id="id_lokasi" name="id_lokasi" required>
                        <option value="">Pilih lokasi</option>
                        <?php foreach ($lokasi as $l): ?>
                            <option value="<?= (int) $l['id_lokasi'] ?>" <?= ($nilai['id_lokasi'] ?? '') == $l['id_lokasi'] ? 'selected' : '' ?>><?= e($l['nama_kampus'] . ' · ' . $l['nama_lokasi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="jenis_kelamin">Jenis kelamin <span class="text-danger">*</span></label>
                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih</option>
                        <?php foreach ($genderList as $g): ?><option <?= ($nilai['jenis_kelamin'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="kelompok_usia">Kelompok usia</label>
                    <select class="form-select" id="kelompok_usia" name="kelompok_usia">
                        <option value="">Belum diketahui</option>
                        <?php foreach ($usiaList as $u): ?><option <?= ($nilai['kelompok_usia'] ?? '') === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="status_steril">Status steril</label>
                    <select class="form-select" id="status_steril" name="status_steril">
                        <?php foreach ($sterilList as $s): ?><option <?= ($nilai['status_steril'] ?? 'Belum') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="status_kucing">Status kucing</label>
                    <select class="form-select" id="status_kucing" name="status_kucing">
                        <?php foreach ($statusList as $s): ?><option <?= ($nilai['status_kucing'] ?? 'Terdata') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="deskripsi">Deskripsi dan ciri</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" maxlength="2000"><?= $v('deskripsi') ?></textarea>
                </div>
                <?php if ($baru): ?>
                    <div class="col-12">
                        <label class="form-label" for="foto">Foto (opsional)</label>
                        <input class="form-control" type="file" id="foto" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <div class="form-text">JPG, PNG, atau WebP, maksimal 2 MB per foto. Foto pertama jadi foto utama.</div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
                <a class="btn btn-outline-secondary" href="<?= url('admin/kucing') ?>">Kembali</a>
                <button class="btn btn-brand"><?= $baru ? 'Simpan Kucing' : 'Simpan Perubahan' ?></button>
            </div>
        </form>
    </div>

    <?php if (!$baru): ?>
    <div class="col-lg-5">
        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Foto kucing</div>
            <div class="card-body">
                <?php if (!$fotos): ?><p class="text-muted small">Belum ada foto.</p><?php endif; ?>
                <div class="row g-2 mb-3">
                    <?php foreach ($fotos as $f): ?>
                        <div class="col-6">
                            <div class="border rounded-3 overflow-hidden">
                                <img src="<?= e(img($f['url_foto'])) ?>" alt="Foto <?= e($kucing['nama_kucing']) ?>" class="w-100 object-fit-cover" style="aspect-ratio:1">
                                <div class="p-2 d-flex gap-1 justify-content-between align-items-center">
                                    <?php if ($f['is_utama']): ?>
                                        <span class="badge text-bg-success">Utama</span>
                                    <?php else: ?>
                                        <form method="post" action="<?= url('admin/kucing/' . (int) $kucing['id_kucing'] . '/foto/' . (int) $f['id_foto_kucing'] . '/utama') ?>">
                                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-brand">Jadikan utama</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= url('admin/kucing/' . (int) $kucing['id_kucing'] . '/foto/' . (int) $f['id_foto_kucing'] . '/hapus') ?>" class="js-konfirmasi" data-pesan="Hapus foto ini?">
                                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus foto"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="<?= url('admin/kucing/' . (int) $kucing['id_kucing'] . '/foto') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="form-label small" for="foto-baru">Tambah foto</label>
                    <input class="form-control mb-2" type="file" id="foto-baru" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
                    <button class="btn btn-sm btn-brand">Unggah</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
