<?php
$langkah = [
    ['Pilih kucing', 'Lihat katalog dan buka profil kucing yang berstatus Siap Diadopsi.'],
    ['Ajukan adopsi', 'Isi formulir pengajuan dan unggah foto KTP serta foto rumah. Simpan nomor pengajuan dan kode tracking.'],
    ['Pemeriksaan', 'Tim Jaga Satwa memeriksa kondisi rumah, kesiapan biaya, pemahaman perawatan, dan kesediaan memakai dokter hewan.'],
    ['Keputusan', 'Anda mendapat kabar lewat email atau WhatsApp. Status juga bisa dicek di halaman Lacak Pengajuan.'],
    ['Serah terima dan pemantauan', 'Kucing diserahkan dengan surat perjanjian. Tim meminta kabar kondisi kucing secara berkala setelah adopsi.'],
];
$rekening = (string) config('app.donasi_info', '');
?>
<section class="container py-4" style="max-width: 860px">
    <h1 class="mn-display fw-bold">Info Adopsi dan Donasi</h1>

    <h2 class="h5 fw-bold mt-4">Alur adopsi</h2>
    <ol class="list-group list-group-numbered mb-4">
        <?php foreach ($langkah as [$judul, $isi]): ?>
            <li class="list-group-item d-flex"><div class="ms-2"><div class="fw-semibold"><?= e($judul) ?></div><div class="small text-muted"><?= e($isi) ?></div></div></li>
        <?php endforeach; ?>
    </ol>
    <a class="btn btn-brand" href="<?= url('kucing') ?>">Lihat Katalog Kucing</a>
    <a class="btn btn-outline-secondary" href="<?= url('lacak') ?>">Lacak Pengajuan</a>

    <h2 class="h5 fw-bold mt-5">Donasi</h2>
    <div class="card border-0 shadow-card mb-4">
        <div class="card-body">
            <?php if ($rekening !== ''): ?>
                <p class="mb-2">Donasi untuk pakan dan perawatan kucing kampus dapat disalurkan ke:</p>
                <p class="fw-bold font-mono mb-2"><?= e($rekening) ?></p>
            <?php else: ?>
                <p class="mb-2">Informasi donasi resmi disampaikan Jaga Satwa UNESA lewat kanal resminya. Hubungi kontak di bawah untuk menanyakannya.</p>
            <?php endif; ?>
            <p class="small text-muted mb-0">Situs ini tidak menerima atau memproses transaksi donasi.</p>
        </div>
    </div>

    <h2 class="h5 fw-bold mt-4">Melihat kucing yang perlu dibantu?</h2>
    <p>Laporan dari masyarakat tetap lewat formulir yang sudah digunakan Jaga Satwa. Kucing yang dilaporkan baru masuk data resmi setelah ditetapkan admin.</p>
    <a class="btn btn-outline-brand" href="<?= e(config('app.laporan_url')) ?>" target="_blank" rel="noopener"><i class="bi bi-flag me-1"></i>Buka Formulir Pelaporan</a>
    <a class="btn btn-outline-secondary" href="https://wa.me/<?= e(config('app.cp_whatsapp')) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>Hubungi Jaga Satwa</a>
</section>
