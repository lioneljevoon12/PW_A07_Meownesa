<article class="container py-4" style="max-width: 780px">
    <a class="small text-decoration-none" href="<?= url('artikel') ?>">&larr; Semua artikel</a>
    <span class="badge text-bg-light border ms-2"><?= e($a['kategori']) ?></span>
    <h1 class="mn-display fw-bold mt-2"><?= e($a['judul']) ?></h1>
    <p class="text-muted small"><?= e(tanggal_id($a['tanggal_diterbitkan'])) ?> &middot; <?= e($a['penulis']) ?></p>
    <?php if ($a['thumbnail_url']): ?>
        <img src="<?= e(img($a['thumbnail_url'])) ?>" class="img-fluid rounded-4 mb-4 w-100" alt="<?= e($a['judul']) ?>">
    <?php endif; ?>
    <div class="fs-6 lh-lg"><?= paragraf($a['isi']) ?></div>

    <?php if ($lain): ?>
        <hr class="my-5">
        <h2 class="h6 fw-bold">Artikel lainnya</h2>
        <ul class="list-unstyled">
            <?php foreach ($lain as $l): ?>
                <li class="mb-1"><a href="<?= url('artikel/' . e($l['slug'])) ?>"><?= e($l['judul']) ?></a> <small class="text-muted">&middot; <?= e(tanggal_id($l['tanggal_diterbitkan'])) ?></small></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</article>
