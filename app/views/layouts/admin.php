<?php
use App\Core\Auth;

$user = Auth::user();
$isSuper = $user['role'] === 'superadmin';
$menu = [
    ['dashboard', 'admin',      'bi-grid-1x2',        'Dashboard'],
    ['kucing',    'admin/kucing',   'bi-card-list',      'Data Kucing'],
    ['feeding',   'admin/feeding',  'bi-egg-fried',   'Feeding Log'],
    ['kesehatan', 'admin/kesehatan', 'bi-heart-pulse', 'Kesehatan'],
    ['adopsi',    'admin/adopsi',   'bi-clipboard-check', 'Pengajuan Adopsi'],
    ['pasca',     'admin/pasca-adopsi', 'bi-house-heart', 'Pasca-Adopsi'],
    ['artikel',   'admin/artikel',  'bi-newspaper',   'Artikel (CMS)'],
];
?>
<!doctype html>
<html lang="id">
<head><?php require __DIR__ . '/_head.php'; ?></head>
<body class="bg-cream mn-admin">
<div class="d-flex">
    <aside class="mn-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
        <div class="mn-side-head d-flex align-items-center justify-content-between">
            <a href="<?= url() ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="<?= asset('img/brand/meownesa-logo.png') ?>" alt="MeowNesa" class="mn-side-logo">
                <span class="mn-side-badge"><?= $isSuper ? 'SUPER' : 'ADMIN' ?></span>
            </a>
            <button class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>
        <div class="mn-side-org">Komunitas Jaga Satwa UNESA</div>
        <nav class="nav flex-column px-3 py-3 gap-1">
            <?php foreach ($menu as [$key, $path, $icon, $label]): ?>
                <a class="nav-link mn-side-link <?= ($active ?? '') === $key ? 'active' : '' ?>" href="<?= url($path) ?>">
                    <i class="bi <?= $icon ?> me-2"></i><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="mt-auto p-3 d-flex flex-column gap-2">
            <a class="mn-side-public" href="<?= url() ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2"></i>Lihat Website Publik</a>
            <form method="post" action="<?= url('logout') ?>" class="mn-side-user">
                <?= csrf_field() ?>
                <span class="mn-side-avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                <span class="flex-grow-1 text-truncate">
                    <span class="d-block fw-bold small text-truncate"><?= e($user['nama']) ?></span>
                    <span class="d-block mn-side-role"><?= $isSuper ? 'Super Admin' : 'Admin Jaga Satwa' ?></span>
                </span>
                <button class="mn-side-logout" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </aside>

    <div class="flex-grow-1 min-vw-0">
        <header class="mn-topbar d-flex align-items-center gap-3 px-3 px-lg-4">
            <button class="btn btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="me-auto">
                <div class="mn-crumb">MeowNesa Admin / <span><?= e($title ?? '') ?></span></div>
                <h1 class="mn-topbar-title mb-0"><?= e($title ?? '') ?></h1>
            </div>
            <span class="mn-date d-none d-md-inline-flex"><i class="bi bi-calendar3 me-2"></i><?= e(tanggal_id(date('Y-m-d'))) ?></span>
            <a class="btn btn-brand btn-sm d-none d-md-inline-flex align-items-center" href="<?= url() ?>" target="_blank" rel="noopener"><i class="bi bi-globe2 me-1"></i>Web Publik</a>
        </header>
        <main class="p-3 p-lg-4">
            <?php if ($m = flash('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
            <?php if ($m = flash('error')): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/_scripts.php'; ?>
</body>
</html>
