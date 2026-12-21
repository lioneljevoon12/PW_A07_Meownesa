<?php
$st = $p['status_pengajuan'];
$wa = preg_replace('/^0/', '62', $p['nomor_whatsapp']);
$aksiUrl = static fn (string $bagian) => url('admin/adopsi/' . (int) $p['id_pengajuan'] . '/' . $bagian);
$nilai = static fn (string $k) => e($screening[$k] ?? '');
?>
<?php if ($galat): ?><div class="alert alert-danger"><?= e($galat) ?></div><?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a class="small text-decoration-none" href="<?= url('admin/adopsi') ?>">&larr; Daftar pengajuan</a>
        <h2 class="h4 mn-display fw-bold mb-0 font-mono"><?= e($p['nomor_pengajuan']) ?></h2>
    </div>
    <div class="fs-6"><?= badge_pengajuan($st, $status) ?></div>
</div>

<div class="row g-4">
    <div class="col-lg-7 d-flex flex-column gap-4">
        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Pemohon dan kucing</div>
            <dl class="row mb-0 p-3 small">
                <dt class="col-4">Nama</dt><dd class="col-8"><?= e($p['nama_pemohon']) ?></dd>
                <dt class="col-4">WhatsApp</dt><dd class="col-8"><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= e($p['nomor_whatsapp']) ?></a></dd>
                <dt class="col-4">Email</dt><dd class="col-8"><?= e($p['email']) ?></dd>
                <dt class="col-4">Alamat</dt><dd class="col-8"><?= nl2br(e($p['alamat'])) ?></dd>
                <dt class="col-4">Kucing</dt><dd class="col-8"><?= e($p['nama_kucing']) ?> <span class="font-mono text-muted"><?= e($p['kode_kucing']) ?></span></dd>
                <dt class="col-4">Diajukan</dt><dd class="col-8 mb-0"><?= e(tanggal_id($p['tanggal_pengajuan'])) ?></dd>
            </dl>
        </div>

        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Jawaban kriteria Jaga Satwa</div>
            <dl class="row mb-0 p-3 small">
                <dt class="col-5">Kondisi tempat tinggal</dt><dd class="col-7"><?= e($p['kondisi_rumah'] ?? '-') ?></dd>
                <dt class="col-5">Penghasilan per bulan</dt><dd class="col-7"><?= e($p['penghasilan_bulanan'] ?? '-') ?></dd>
                <dt class="col-5">Rencana penempatan</dt><dd class="col-7"><?= e($p['rencana_kucing'] ?? '-') ?></dd>
                <dt class="col-5">Bersedia dokter hewan</dt><dd class="col-7"><?= $p['bersedia_dokter_hewan'] === null ? '-' : ($p['bersedia_dokter_hewan'] ? 'Bersedia' : 'Belum bersedia') ?></dd>
                <dt class="col-5">Rencana perawatan</dt><dd class="col-7 mb-0"><?= nl2br(e($p['pemahaman_perawatan'] ?? '-')) ?></dd>
            </dl>
        </div>

        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Lampiran <span class="small fw-normal text-muted">(data pribadi, setiap pembukaan tercatat di audit log)</span></div>
            <ul class="list-group list-group-flush">
                <?php if (!$lampiran): ?><li class="list-group-item text-muted small">Tidak ada lampiran.</li><?php endif; ?>
                <?php foreach ($lampiran as $l): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= e($l['jenis_lampiran']) ?>
                        <button type="button" class="btn btn-sm btn-outline-brand js-lihat-berkas" data-src="<?= $aksiUrl('lampiran/' . (int) $l['id_lampiran']) ?>" data-judul="<?= e($l['jenis_lampiran']) ?>"><i class="bi bi-eye me-1"></i>Lihat</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Keputusan</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <?php if ($st === 'MENUNGGU'): ?>
                    <form method="post" action="<?= $aksiUrl('status') ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="periksa"><button class="btn btn-brand">Mulai Periksa</button></form>
                <?php endif; ?>
                <?php if ($st === 'SCREENING'): ?>
                    <form method="post" action="<?= $aksiUrl('status') ?>" class="js-konfirmasi" data-pesan="Setujui pengajuan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="setujui"><button class="btn btn-success">Setujui</button></form>
                <?php endif; ?>
                <?php if (in_array($st, ['MENUNGGU', 'SCREENING', 'DISETUJUI'], true)): ?>
                    <form method="post" action="<?= $aksiUrl('status') ?>" class="js-konfirmasi" data-pesan="Tolak pengajuan ini? Pemohon akan diberi kabar."><?= csrf_field() ?><input type="hidden" name="aksi" value="tolak"><button class="btn btn-outline-danger">Tolak</button></form>
                <?php endif; ?>
                <?php if (in_array($st, ['SELESAI', 'DITOLAK'], true)): ?><p class="mb-0 text-muted small">Pengajuan ini sudah <?= $st === 'SELESAI' ? 'selesai' : 'ditolak' ?>.</p><?php endif; ?>
            </div>
        </div>

        <?php if ($st !== 'MENUNGGU'): ?>
        <form method="post" action="<?= $aksiUrl('screening') ?>" class="card border-0 shadow-card">
            <?= csrf_field() ?>
            <div class="card-header bg-white fw-bold">Hasil pemeriksaan</div>
            <div class="card-body row g-2">
                <?php foreach (['kelayakan_hunian' => 'Kelayakan hunian dan izin keluarga', 'kestabilan_ekonomi' => 'Kestabilan ekonomi', 'pemahaman_perawatan' => 'Pemahaman perawatan', 'sikap_proklinik' => 'Sikap terhadap dokter hewan'] as $k => $label): ?>
                    <div class="col-12">
                        <label class="form-label small mb-1" for="<?= $k ?>"><?= $label ?></label>
                        <textarea class="form-control form-control-sm" id="<?= $k ?>" name="<?= $k ?>" rows="2" maxlength="1000" <?= in_array($st, ['SELESAI', 'DITOLAK'], true) ? 'disabled' : '' ?>><?= $nilai($k) ?></textarea>
                    </div>
                <?php endforeach; ?>
                <div class="col-12">
                    <label class="form-label small mb-1" for="hasil_screening">Hasil</label>
                    <select class="form-select form-select-sm" id="hasil_screening" name="hasil_screening" required <?= in_array($st, ['SELESAI', 'DITOLAK'], true) ? 'disabled' : '' ?>>
                        <option value="">Pilih</option>
                        <?php foreach ($hasilList as $h): ?><option <?= ($screening['hasil_screening'] ?? '') === $h ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php if (!in_array($st, ['SELESAI', 'DITOLAK'], true)): ?>
                <div class="card-footer bg-white text-end"><button class="btn btn-sm btn-brand">Simpan Hasil</button></div>
            <?php endif; ?>
        </form>
        <?php endif; ?>

        <?php if ($st === 'DISETUJUI'): ?>
        <form method="post" action="<?= $aksiUrl('serah-terima') ?>" enctype="multipart/form-data" class="card border-0 shadow-card">
            <?= csrf_field() ?>
            <div class="card-header bg-white fw-bold">Catat serah terima</div>
            <div class="card-body row g-2">
                <div class="col-12">
                    <label class="form-label small mb-1" for="tanggal_serah_terima">Tanggal serah terima</label>
                    <input class="form-control form-control-sm" type="date" id="tanggal_serah_terima" name="tanggal_serah_terima" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1" for="dokumen_perjanjian">Surat perjanjian (gambar atau PDF)</label>
                    <input class="form-control form-control-sm" type="file" id="dokumen_perjanjian" name="dokumen_perjanjian" accept="image/jpeg,image/png,image/webp,application/pdf">
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1" for="foto_serah_terima">Foto serah terima</label>
                    <input class="form-control form-control-sm" type="file" id="foto_serah_terima" name="foto_serah_terima" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>
            <div class="card-footer bg-white text-end"><button class="btn btn-sm btn-brand">Simpan Serah Terima</button></div>
        </form>
        <?php endif; ?>

        <?php if ($serah): ?>
        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Serah terima</div>
            <div class="card-body small">
                <div class="mb-2">Tanggal: <strong><?= e(tanggal_id($serah['tanggal_serah_terima'])) ?></strong></div>
                <div class="d-flex gap-2">
                    <?php if ($serah['foto_serah_terima']): ?><button type="button" class="btn btn-sm btn-outline-brand js-lihat-berkas" data-src="<?= $aksiUrl('berkas/foto') ?>" data-judul="Foto serah terima">Foto</button><?php endif; ?>
                    <?php if ($serah['dokumen_perjanjian']): ?><a class="btn btn-sm btn-outline-brand" target="_blank" rel="noopener" href="<?= $aksiUrl('berkas/dokumen') ?>">Surat perjanjian</a><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-card">
            <div class="card-header bg-white fw-bold">Pemantauan pasca-adopsi</div>
            <form method="post" action="<?= $aksiUrl('pasca') ?>" class="card-body row g-2 border-bottom">
                <?= csrf_field() ?>
                <div class="col-6"><input class="form-control form-control-sm" type="date" name="tanggal_update" min="<?= e($serah['tanggal_serah_terima']) ?>" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required aria-label="Tanggal"></div>
                <div class="col-6">
                    <select class="form-select form-select-sm" name="status_kondisi" required aria-label="Kondisi">
                        <?php foreach ($kondisiList as $k): ?><option><?= e($k) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12"><textarea class="form-control form-control-sm" name="catatan" rows="2" maxlength="1000" placeholder="Catatan (opsional)" aria-label="Catatan"></textarea></div>
                <div class="col-12 text-end"><button class="btn btn-sm btn-brand">Catat Kondisi</button></div>
            </form>
            <ul class="list-group list-group-flush small">
                <?php if (!$pasca): ?><li class="list-group-item text-muted">Belum ada catatan kondisi.</li><?php endif; ?>
                <?php foreach ($pasca as $r): ?>
                    <li class="list-group-item">
                        <span class="badge text-bg-<?= ['Sehat' => 'success', 'Perawatan' => 'warning', 'Sakit' => 'danger'][$r['status_kondisi']] ?? 'secondary' ?>"><?= e($r['status_kondisi']) ?></span>
                        <span class="text-muted ms-1"><?= e(tanggal_id($r['tanggal_update'])) ?></span>
                        <?php if ($r['catatan']): ?><div><?= nl2br(e($r['catatan'])) ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modal-berkas" tabindex="-1" aria-labelledby="modal-berkas-judul" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-6" id="modal-berkas-judul"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body text-center">
                <div class="spinner-border text-secondary d-none" id="modal-berkas-muat" role="status"><span class="visually-hidden">Memuat</span></div>
                <img id="modal-berkas-img" class="img-fluid rounded" alt="">
            </div>
        </div>
    </div>
</div>
