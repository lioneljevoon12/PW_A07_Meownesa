<?php
$baru = $a === null;
$v = static fn (string $k) => e($nilai[$k] ?? '');
$aksi = $baru ? url('admin/artikel') : url('admin/artikel/' . (int) $a['id_artikel']);
?>
<?php if ($galat): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach (explode("\n", $galat) as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form method="post" action="<?= $aksi ?>" enctype="multipart/form-data" class="card border-0 shadow-card" style="max-width: 860px">
    <?= csrf_field() ?>
    <div class="card-body row g-3">
        <div class="col-12">
            <label class="form-label" for="judul">Judul <span class="text-danger">*</span></label>
            <input class="form-control" id="judul" name="judul" maxlength="200" value="<?= $v('judul') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="kategori">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="kategori" name="kategori" required>
                <option value="">Pilih</option>
                <?php foreach ($kategoriList as $k): ?><option <?= ($nilai['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="status_publikasi">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="status_publikasi" name="status_publikasi" required>
                <?php foreach ($statusList as $kode => $label): ?><option value="<?= e($kode) ?>" <?= ($nilai['status_publikasi'] ?? 'DRAFT') === $kode ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="isi">Isi artikel <span class="text-danger">*</span></label>
            <textarea class="form-control" id="isi" name="isi" rows="12" required><?= $v('isi') ?></textarea>
            <div class="form-text">Pisahkan paragraf dengan satu baris kosong.</div>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="thumbnail">Thumbnail</label>
            <input class="form-control" type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG, atau WebP, maksimal 2 MB.<?= !$baru && $a['thumbnail_url'] ? ' Biarkan kosong untuk mempertahankan gambar sekarang.' : '' ?></div>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_pinned" name="is_pinned" value="1" <?= !empty($nilai['is_pinned']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_pinned">Sematkan di atas</label>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between">
        <a class="btn btn-outline-secondary" href="<?= url('admin/artikel') ?>">Kembali</a>
        <button class="btn btn-brand"><?= $baru ? 'Simpan Artikel' : 'Simpan Perubahan' ?></button>
    </div>
</form>
