<section class="container py-5" style="max-width: 640px">
    <div class="card border-0 shadow-card text-center">
        <div class="card-body p-4 p-md-5">
            <i class="bi bi-check-circle-fill text-success display-4"></i>
            <h1 class="h3 mn-display fw-bold mt-2">Pengajuan terkirim</h1>
            <p class="text-muted">Pengajuan adopsi untuk <strong><?= e($data['kucing']) ?></strong> sudah kami terima. Konfirmasi dikirim ke <?= e($data['email']) ?>.</p>
            <dl class="row text-start bg-cream rounded-3 p-3 mb-3">
                <dt class="col-5">Nomor pengajuan</dt><dd class="col-7 font-mono fw-bold mb-1"><?= e($data['nomor']) ?></dd>
                <dt class="col-5">Kode tracking</dt><dd class="col-7 font-mono fw-bold mb-0"><?= e($data['kode']) ?></dd>
            </dl>
            <p class="small text-muted">Simpan kedua kode ini. Keduanya dibutuhkan untuk memeriksa status pengajuan tanpa perlu akun.</p>
            <div class="d-flex gap-2 justify-content-center">
                <a class="btn btn-brand" href="<?= url('lacak') ?>">Lacak Pengajuan</a>
                <a class="btn btn-outline-secondary" href="<?= url('kucing') ?>">Kembali ke Katalog</a>
            </div>
        </div>
    </div>
</section>
