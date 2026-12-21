<?php $v = static fn (string $k) => e($nilai[$k] ?? ''); ?>
<section class="container py-4" style="max-width: 820px">
    <a class="small text-decoration-none" href="<?= url('kucing/' . (int) $cat['id_kucing']) ?>">&larr; Kembali ke profil <?= e($cat['nama_kucing']) ?></a>
    <h1 class="mn-display fw-bold mt-2">Ajukan Adopsi <?= e($cat['nama_kucing']) ?></h1>
    <p class="text-muted">Isi data diri dan jawaban berikut. Tim Jaga Satwa akan memeriksa pengajuan Anda, lalu menghubungi lewat WhatsApp atau email.</p>

    <?php if ($galat): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach (explode("\n", $galat) as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?= url('kucing/' . (int) $cat['id_kucing'] . '/ajukan') ?>" enctype="multipart/form-data" class="card border-0 shadow-card">
        <?= csrf_field() ?>
        <div class="d-none" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="card-body row g-3">
            <h2 class="h6 fw-bold mb-0">Data pemohon</h2>
            <div class="col-12">
                <label class="form-label" for="nama_pemohon">Nama lengkap <span class="text-danger">*</span></label>
                <input class="form-control" id="nama_pemohon" name="nama_pemohon" maxlength="100" value="<?= $v('nama_pemohon') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="nomor_whatsapp">Nomor WhatsApp <span class="text-danger">*</span></label>
                <input class="form-control" id="nomor_whatsapp" name="nomor_whatsapp" inputmode="tel" placeholder="08123456789" value="<?= $v('nomor_whatsapp') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                <input class="form-control" type="email" id="email" name="email" maxlength="150" value="<?= $v('email') ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="alamat">Alamat lengkap <span class="text-danger">*</span></label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2" required><?= $v('alamat') ?></textarea>
            </div>

            <h2 class="h6 fw-bold mt-4 mb-0">Kesiapan merawat</h2>
            <div class="col-md-6">
                <label class="form-label" for="kondisi_rumah">Kondisi tempat tinggal <span class="text-danger">*</span></label>
                <select class="form-select" id="kondisi_rumah" name="kondisi_rumah" required>
                    <option value="">Pilih</option>
                    <?php foreach ($rumah as $r): ?><option <?= ($nilai['kondisi_rumah'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="penghasilan_bulanan">Penghasilan atau uang saku per bulan <span class="text-danger">*</span></label>
                <select class="form-select" id="penghasilan_bulanan" name="penghasilan_bulanan" required>
                    <option value="">Pilih</option>
                    <?php foreach ($penghasilan as $p): ?><option <?= ($nilai['penghasilan_bulanan'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="pemahaman_perawatan">Bagaimana Anda akan merawat kucing ini? <span class="text-danger">*</span></label>
                <textarea class="form-control" id="pemahaman_perawatan" name="pemahaman_perawatan" rows="3" placeholder="Pakan, kandang, vaksin, sterilisasi, dan biaya perawatan" required><?= $v('pemahaman_perawatan') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="rencana_kucing">Rencana penempatan kucing <span class="text-danger">*</span></label>
                <select class="form-select" id="rencana_kucing" name="rencana_kucing" required>
                    <option value="">Pilih</option>
                    <?php foreach ($rencana as $r): ?><option <?= ($nilai['rencana_kucing'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select>
            </div>
            <fieldset class="col-md-6">
                <legend class="form-label fs-6">Bersedia memakai layanan dokter hewan? <span class="text-danger">*</span></legend>
                <?php foreach (['1' => 'Bersedia', '0' => 'Belum bersedia'] as $nilaiOpsi => $label): ?>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="bersedia_dokter_hewan" id="dokter<?= $nilaiOpsi ?>" value="<?= $nilaiOpsi ?>" <?= ($nilai['bersedia_dokter_hewan'] ?? '') === (string) $nilaiOpsi ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="dokter<?= $nilaiOpsi ?>"><?= $label ?></label>
                    </div>
                <?php endforeach; ?>
            </fieldset>

            <h2 class="h6 fw-bold mt-4 mb-0">Berkas</h2>
            <div class="col-md-6">
                <label class="form-label" for="ktp">Foto KTP <span class="text-danger">*</span></label>
                <input class="form-control" type="file" id="ktp" name="ktp" accept="image/jpeg,image/png,image/webp" required>
                <div class="form-text">Hanya dilihat admin, tidak ditampilkan ke publik.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="foto_rumah">Foto rumah (1 sampai 4) <span class="text-danger">*</span></label>
                <input class="form-control" type="file" id="foto_rumah" name="foto_rumah[]" accept="image/jpeg,image/png,image/webp" multiple required>
                <div class="form-text">JPG, PNG, atau WebP, maksimal 2 MB per foto.</div>
            </div>

            <div class="col-12 mt-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="setuju" name="setuju" value="1" <?= !empty($nilai['setuju']) ? 'checked' : '' ?> required>
                    <label class="form-check-label" for="setuju">Data yang saya isi benar, dan saya bersedia dihubungi serta dikunjungi tim Jaga Satwa untuk pemeriksaan.</label>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="<?= url('kucing/' . (int) $cat['id_kucing']) ?>">Batal</a>
            <button class="btn btn-brand">Kirim Pengajuan</button>
        </div>
    </form>
</section>
