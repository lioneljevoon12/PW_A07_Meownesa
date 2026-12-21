<?php
$urutan = ['MENUNGGU', 'SCREENING', 'DISETUJUI', 'SELESAI'];
?>
<section class="container py-4" style="max-width: 680px">
    <h1 class="mn-display fw-bold">Lacak Pengajuan</h1>
    <p class="text-muted">Masukkan nomor pengajuan dan kode tracking yang Anda terima setelah mengajukan adopsi.</p>

    <form method="post" action="<?= url('lacak') ?>" class="card border-0 shadow-card mb-4">
        <?= csrf_field() ?>
        <div class="card-body row g-3">
            <?php if ($galat): ?><div class="col-12"><div class="alert alert-danger mb-0"><?= e($galat) ?></div></div><?php endif; ?>
            <div class="col-md-5">
                <label class="form-label" for="nomor_pengajuan">Nomor pengajuan</label>
                <input class="form-control font-mono" id="nomor_pengajuan" name="nomor_pengajuan" placeholder="ADP-2026-001" value="<?= e($_POST['nomor_pengajuan'] ?? '') ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="kode_tracking">Kode tracking</label>
                <input class="form-control font-mono" id="kode_tracking" name="kode_tracking" autocomplete="off" required>
            </div>
            <div class="col-md-2 d-grid align-items-end"><button class="btn btn-brand">Cek</button></div>
        </div>
    </form>

    <?php if ($hasil): ?>
        <div class="card border-0 shadow-card">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <div class="small text-muted">Nomor pengajuan</div>
                        <div class="font-mono fw-bold"><?= e($hasil['nomor_pengajuan']) ?></div>
                    </div>
                    <div class="text-md-end">
                        <div class="small text-muted">Kucing</div>
                        <div class="fw-semibold"><?= e($hasil['nama_kucing']) ?> <span class="font-mono small text-muted"><?= e($hasil['kode_kucing']) ?></span></div>
                    </div>
                </div>
                <hr>
                <?php if ($hasil['status_pengajuan'] === 'DITOLAK'): ?>
                    <div class="alert alert-secondary mb-2"><strong><?= e($status['DITOLAK']) ?></strong><br>Pengajuan ini belum bisa dilanjutkan. Tim Jaga Satwa akan menghubungi Anda bila perlu penjelasan.</div>
                <?php else: ?>
                    <?php $posisi = array_search($hasil['status_pengajuan'], $urutan, true); ?>
                    <ol class="list-unstyled mb-2">
                        <?php foreach ($urutan as $i => $kode): ?>
                            <li class="d-flex align-items-center gap-2 py-1 <?= $i <= $posisi ? 'fw-semibold' : 'text-muted' ?>">
                                <i class="bi <?= $i < $posisi ? 'bi-check-circle-fill text-success' : ($i === $posisi ? 'bi-record-circle-fill text-brand' : 'bi-circle') ?>"></i>
                                <?= e($status[$kode]) ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <div class="small text-muted">Diajukan <?= e(tanggal_id($hasil['tanggal_pengajuan'])) ?> · diperbarui <?= e(tanggal_id(substr((string) $hasil['updated_at'], 0, 10))) ?></div>
            </div>
        </div>
    <?php endif; ?>
</section>
