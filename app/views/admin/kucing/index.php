<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0">Kelola data kucing binaan Jaga Satwa. Kucing tidak dihapus, cukup ubah statusnya.</p>
    <a class="btn btn-brand" href="<?= url('admin/kucing/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Tambah Kucing</a>
</div>

<form id="filter-admin" class="row g-2 mb-3" method="get" action="<?= url('admin/kucing') ?>">
    <div class="col-12 col-md-5">
        <input type="search" class="form-control" name="q" placeholder="Cari nama atau kode kucing" value="<?= e($filters['q'] ?? '') ?>" aria-label="Cari">
    </div>
    <div class="col-6 col-md-3">
        <select class="form-select" name="status" aria-label="Status">
            <option value="">Semua status</option>
            <?php foreach ($statusList as $s): ?>
                <option <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <select class="form-select" name="kampus" aria-label="Kampus">
            <option value="">Semua kampus</option>
            <?php foreach ($kampus as $k): ?>
                <option value="<?= (int) $k['id_kampus'] ?>" <?= ($filters['kampus'] ?? '') == $k['id_kampus'] ? 'selected' : '' ?>><?= e($k['nama_kampus']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <noscript><div class="col-12"><button class="btn btn-brand">Terapkan</button></div></noscript>
</form>

<div class="card border-0 shadow-card" id="tabel-kucing" data-endpoint="<?= url('admin/kucing/data') ?>">
    <?php \App\Core\View::partial('admin/kucing/_tabel', compact('rows', 'total', 'halaman', 'halamanAkhir', 'filters')); ?>
</div>
