<?php
$query = static fn (int $p) => http_build_query(array_filter(['q' => $filters['q'] ?? '', 'kategori' => $filters['kategori'] ?? ''], 'strlen') + ['page' => $p]);
?>
<section class="container py-4">
    <h1 class="mn-display fw-bold">Artikel</h1>
    <p class="text-muted">Kabar kegiatan dan edukasi seputar kucing kampus dari Jaga Satwa UNESA.</p>

    <form method="get" action="<?= url('artikel') ?>" class="row g-2 mb-4">
        <div class="col-md-6"><input type="search" class="form-control" name="q" placeholder="Cari judul atau isi" value="<?= e($filters['q'] ?? '') ?>" aria-label="Cari artikel"></div>
        <div class="col-md-3">
            <select class="form-select" name="kategori" aria-label="Kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($kategori as $k): ?><option <?= ($filters['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-brand">Terapkan</button></div>
    </form>

    <?php if (!$rows): ?><p class="text-center text-muted py-5">Belum ada artikel yang cocok.</p><?php endif; ?>
    <div class="row g-4">
        <?php foreach ($rows as $a): ?>
            <div class="col-md-6 col-lg-4">
                <a href="<?= url('artikel/' . e($a['slug'])) ?>" class="card mn-card h-100 text-decoration-none">
                    <img src="<?= e(img($a['thumbnail_url'])) ?>" class="card-img-top mn-thumb" alt="" loading="lazy">
                    <div class="card-body">
                        <span class="badge text-bg-light border mb-2"><?= e($a['kategori']) ?></span>
                        <h2 class="h6 fw-bold text-dark"><?= e($a['judul']) ?></h2>
                        <p class="small text-muted mb-2"><?= e($a['ringkas']) ?>&hellip;</p>
                        <small class="text-muted"><?= e(tanggal_id($a['tanggal_diterbitkan'])) ?></small>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($halamanAkhir > 1): ?>
        <nav class="d-flex justify-content-between align-items-center mt-4" aria-label="Halaman">
            <a class="btn btn-outline-secondary btn-sm <?= $halaman <= 1 ? 'disabled' : '' ?>" href="<?= url('artikel') ?>?<?= e($query($halaman - 1)) ?>">&larr; Sebelumnya</a>
            <span class="small text-muted">Halaman <?= (int) $halaman ?> dari <?= (int) $halamanAkhir ?></span>
            <a class="btn btn-outline-secondary btn-sm <?= $halaman >= $halamanAkhir ? 'disabled' : '' ?>" href="<?= url('artikel') ?>?<?= e($query($halaman + 1)) ?>">Berikutnya &rarr;</a>
        </nav>
    <?php endif; ?>
</section>
