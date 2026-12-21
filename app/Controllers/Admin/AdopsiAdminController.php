<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\AdopsiController;
use App\Core\Audit;
use App\Core\Db;
use App\Core\Mailer;
use App\Core\Router;
use App\Core\View;

final class AdopsiAdminController
{
    private const PER_HALAMAN = 15;
    private const AKTIF = ['MENUNGGU', 'SCREENING', 'DISETUJUI'];
    private const HASIL = ['Lolos', 'Ragu', 'Tidak Lolos'];
    private const KONDISI = ['Sehat', 'Perawatan', 'Sakit'];
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    private const MAKS_BERKAS = 2 * 1024 * 1024;

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        $status = (string) ($_GET['status'] ?? '');
        if (isset(AdopsiController::STATUS[$status])) {
            $where[] = 'p.status_pengajuan = ?';
            $params[] = $status;
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(p.nomor_pengajuan LIKE ? OR p.nama_pemohon LIKE ? OR k.nama_kucing LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $dari = ' FROM pengajuan_adopsi p JOIN kucing k ON k.id_kucing = p.id_kucing WHERE ' . implode(' AND ', $where);

        $total = (int) Db::value('SELECT COUNT(*)' . $dari, $params);
        $halamanAkhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($_GET['page'] ?? 1)), $halamanAkhir);
        $rows = Db::all(
            'SELECT p.id_pengajuan, p.nomor_pengajuan, p.nama_pemohon, p.tanggal_pengajuan, p.status_pengajuan, k.nama_kucing'
            . $dari . ' ORDER BY FIELD(p.status_pengajuan, \'MENUNGGU\', \'SCREENING\', \'DISETUJUI\', \'SELESAI\', \'DITOLAK\'), p.id_pengajuan DESC LIMIT '
            . self::PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * self::PER_HALAMAN),
            $params
        );
        $jumlah = Db::all('SELECT status_pengajuan, COUNT(*) AS n FROM pengajuan_adopsi GROUP BY status_pengajuan');

        View::render('admin/adopsi/index', [
            'title' => 'Pengajuan Adopsi',
            'active' => 'adopsi',
            'rows' => $rows,
            'total' => $total,
            'halaman' => $halaman,
            'halamanAkhir' => $halamanAkhir,
            'filters' => $_GET,
            'status' => AdopsiController::STATUS,
            'jumlah' => array_column($jumlah, 'n', 'status_pengajuan'),
        ], 'layouts/admin');
    }

    public function detail(string $id): void
    {
        $p = $this->cari($id);
        $idP = (int) $p['id_pengajuan'];
        $serah = Db::one('SELECT * FROM serah_terima WHERE id_pengajuan = ?', [$idP]);
        View::render('admin/adopsi/detail', [
            'title' => 'Review ' . $p['nomor_pengajuan'],
            'active' => 'adopsi',
            'p' => $p,
            'lampiran' => Db::all('SELECT id_lampiran, jenis_lampiran FROM lampiran_pengajuan WHERE id_pengajuan = ? ORDER BY id_lampiran', [$idP]),
            'screening' => Db::one('SELECT * FROM screening_adopsi WHERE id_pengajuan = ?', [$idP]),
            'serah' => $serah,
            'pasca' => $serah ? Db::all('SELECT * FROM pasca_adopsi WHERE id_serah_terima = ? ORDER BY tanggal_update DESC, id_pasca_adopsi DESC', [$serah['id_serah_terima']]) : [],
            'status' => AdopsiController::STATUS,
            'hasilList' => self::HASIL,
            'kondisiList' => self::KONDISI,
            'galat' => flash('galat_form'),
        ], 'layouts/admin');
    }

    public function lampiran(string $id, string $lampiran): void
    {
        $p = $this->cari($id);
        $row = ctype_digit($lampiran) ? Db::one('SELECT url_file FROM lampiran_pengajuan WHERE id_lampiran = ? AND id_pengajuan = ?', [(int) $lampiran, $p['id_pengajuan']]) : null;
        if ($row === null) {
            (new Router())->abort(404, 'Berkas tidak ditemukan.');
        }
        Audit::log('LIHAT_LAMPIRAN', 'lampiran_pengajuan', (int) $lampiran);
        $this->kirimBerkas($row['url_file']);
    }

    public function berkasSerahTerima(string $id, string $jenis): void
    {
        $p = $this->cari($id);
        $kolom = ['foto' => 'foto_serah_terima', 'dokumen' => 'dokumen_perjanjian'][$jenis] ?? null;
        $serah = $kolom ? Db::one("SELECT $kolom AS berkas FROM serah_terima WHERE id_pengajuan = ?", [$p['id_pengajuan']]) : null;
        if (!$serah || !$serah['berkas']) {
            (new Router())->abort(404, 'Berkas tidak ditemukan.');
        }
        Audit::log('LIHAT_BERKAS_SERAH_TERIMA', 'serah_terima', (int) $p['id_pengajuan']);
        $this->kirimBerkas($serah['berkas']);
    }

    public function ubahStatus(string $id): void
    {
        $p = $this->cari($id);
        $idP = (int) $p['id_pengajuan'];
        $aksi = (string) ($_POST['aksi'] ?? '');
        $status = $p['status_pengajuan'];

        if ($aksi === 'periksa' && $status === 'MENUNGGU') {
            Db::update('pengajuan_adopsi', 'id_pengajuan', $idP, ['status_pengajuan' => 'SCREENING']);
            Db::exec("UPDATE kucing SET status_kucing = 'Proses Screening', updated_at = NOW() WHERE id_kucing = ? AND status_kucing = 'Tersedia'", [$p['id_kucing']]);
            $this->selesai($idP, 'UBAH_STATUS', 'Pemeriksaan dimulai.');
        }
        if ($aksi === 'setujui' && $status === 'SCREENING') {
            $hasil = Db::value('SELECT hasil_screening FROM screening_adopsi WHERE id_pengajuan = ?', [$idP]);
            if ($hasil === null || $hasil === false) {
                $this->gagal($idP, 'Isi hasil pemeriksaan dulu sebelum menyetujui.');
            }
            Db::update('pengajuan_adopsi', 'id_pengajuan', $idP, ['status_pengajuan' => 'DISETUJUI']);
            $this->beritahu($p, 'Pengajuan disetujui', "Halo {$p['nama_pemohon']},\n\nPengajuan adopsi {$p['nomor_pengajuan']} untuk {$p['nama_kucing']} disetujui. Tim Jaga Satwa akan menghubungi Anda untuk mengatur serah terima.\n\nJaga Satwa UNESA");
            $this->selesai($idP, 'UBAH_STATUS', 'Pengajuan disetujui. Lanjutkan dengan mencatat serah terima.');
        }
        if ($aksi === 'tolak' && in_array($status, self::AKTIF, true)) {
            Db::update('pengajuan_adopsi', 'id_pengajuan', $idP, ['status_pengajuan' => 'DITOLAK']);
            $this->bukaKembaliKucing((int) $p['id_kucing']);
            $this->beritahu($p, 'Pengajuan belum dapat dilanjutkan', "Halo {$p['nama_pemohon']},\n\nTerima kasih sudah mengajukan adopsi {$p['nama_kucing']}. Setelah pemeriksaan, pengajuan {$p['nomor_pengajuan']} belum dapat dilanjutkan. Hubungi kami bila ingin penjelasan.\n\nJaga Satwa UNESA");
            $this->selesai($idP, 'UBAH_STATUS', 'Pengajuan ditolak.');
        }
        $this->gagal($idP, 'Aksi tidak dapat dilakukan pada status saat ini.');
    }

    public function simpanScreening(string $id): void
    {
        $p = $this->cari($id);
        $idP = (int) $p['id_pengajuan'];
        if (!in_array($p['status_pengajuan'], ['SCREENING', 'DISETUJUI'], true)) {
            $this->gagal($idP, 'Mulai pemeriksaan dulu sebelum mengisi hasil.');
        }
        $hasil = (string) ($_POST['hasil_screening'] ?? '');
        if (!in_array($hasil, self::HASIL, true)) {
            $this->gagal($idP, 'Pilih hasil pemeriksaan.');
        }
        $data = ['hasil_screening' => $hasil, 'tanggal_screening' => date('Y-m-d')];
        foreach (['kelayakan_hunian', 'kestabilan_ekonomi', 'pemahaman_perawatan', 'sikap_proklinik'] as $k) {
            $nilai = trim((string) ($_POST[$k] ?? ''));
            if (mb_strlen($nilai) > 1000) {
                $this->gagal($idP, 'Catatan maksimal 1000 karakter per kolom.');
            }
            $data[$k] = $nilai !== '' ? $nilai : null;
        }
        $ada = Db::value('SELECT id_screening FROM screening_adopsi WHERE id_pengajuan = ?', [$idP]);
        if ($ada) {
            Db::update('screening_adopsi', 'id_screening', (int) $ada, $data + ['id_user' => \App\Core\Auth::user()['id']]);
        } else {
            Db::insert('screening_adopsi', $data + ['id_pengajuan' => $idP, 'id_user' => \App\Core\Auth::user()['id']]);
        }
        $this->selesai($idP, 'SCREENING', 'Hasil pemeriksaan disimpan.');
    }

    public function simpanSerahTerima(string $id): void
    {
        $p = $this->cari($id);
        $idP = (int) $p['id_pengajuan'];
        if ($p['status_pengajuan'] !== 'DISETUJUI') {
            $this->gagal($idP, 'Serah terima hanya untuk pengajuan yang sudah disetujui.');
        }
        $tanggal = (string) ($_POST['tanggal_serah_terima'] ?? '');
        $d = \DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) {
            $this->gagal($idP, 'Tanggal serah terima tidak valid atau di masa depan.');
        }
        $galat = [];
        $foto = $this->simpanBerkas($_FILES['foto_serah_terima'] ?? null, false, $galat);
        $dokumen = $this->simpanBerkas($_FILES['dokumen_perjanjian'] ?? null, true, $galat);
        if ($galat) {
            $this->gagal($idP, implode(' ', $galat));
        }

        Db::insert('serah_terima', [
            'id_pengajuan' => $idP,
            'tanggal_serah_terima' => $tanggal,
            'status_serah_terima' => 'Selesai',
            'dokumen_perjanjian' => $dokumen,
            'foto_serah_terima' => $foto,
        ]);
        Db::update('pengajuan_adopsi', 'id_pengajuan', $idP, ['status_pengajuan' => 'SELESAI']);
        Db::exec("UPDATE kucing SET status_kucing = 'Diadopsi', updated_at = NOW() WHERE id_kucing = ?", [$p['id_kucing']]);
        Db::exec("UPDATE pengajuan_adopsi SET status_pengajuan = 'DITOLAK', updated_at = NOW() WHERE id_kucing = ? AND id_pengajuan <> ? AND status_pengajuan IN ('MENUNGGU','SCREENING','DISETUJUI')", [$p['id_kucing'], $idP]);
        $this->selesai($idP, 'CREATE', 'Serah terima dicatat. Kucing berstatus Diadopsi.', 'serah_terima');
    }

    public function simpanPasca(string $id): void
    {
        $p = $this->cari($id);
        $idP = (int) $p['id_pengajuan'];
        $serah = Db::one('SELECT id_serah_terima, tanggal_serah_terima FROM serah_terima WHERE id_pengajuan = ?', [$idP]);
        if (!$serah) {
            $this->gagal($idP, 'Catat serah terima dulu.');
        }
        $tanggal = (string) ($_POST['tanggal_update'] ?? '');
        $d = \DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d') || $tanggal < $serah['tanggal_serah_terima']) {
            $this->gagal($idP, 'Tanggal pembaruan harus antara tanggal serah terima dan hari ini.');
        }
        $kondisi = (string) ($_POST['status_kondisi'] ?? '');
        if (!in_array($kondisi, self::KONDISI, true)) {
            $this->gagal($idP, 'Pilih kondisi kucing.');
        }
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        if (mb_strlen($catatan) > 1000) {
            $this->gagal($idP, 'Catatan maksimal 1000 karakter.');
        }
        Db::insert('pasca_adopsi', [
            'id_serah_terima' => $serah['id_serah_terima'],
            'tanggal_update' => $tanggal,
            'status_kondisi' => $kondisi,
            'catatan' => $catatan !== '' ? $catatan : null,
        ]);
        $this->selesai($idP, 'CREATE', 'Pembaruan kondisi dicatat.', 'pasca_adopsi');
    }

    public function pasca(): void
    {
        $rows = Db::all(
            'SELECT s.id_serah_terima, s.tanggal_serah_terima, p.id_pengajuan, p.nama_pemohon, p.nomor_whatsapp, k.nama_kucing,
                    (SELECT MAX(x.tanggal_update) FROM pasca_adopsi x WHERE x.id_serah_terima = s.id_serah_terima) AS terakhir,
                    (SELECT x.status_kondisi FROM pasca_adopsi x WHERE x.id_serah_terima = s.id_serah_terima ORDER BY x.tanggal_update DESC, x.id_pasca_adopsi DESC LIMIT 1) AS kondisi
               FROM serah_terima s JOIN pengajuan_adopsi p ON p.id_pengajuan = s.id_pengajuan JOIN kucing k ON k.id_kucing = p.id_kucing
              ORDER BY COALESCE((SELECT MAX(x.tanggal_update) FROM pasca_adopsi x WHERE x.id_serah_terima = s.id_serah_terima), s.tanggal_serah_terima)'
        );
        View::render('admin/adopsi/pasca', ['title' => 'Pemantauan Pasca-Adopsi', 'active' => 'pasca', 'rows' => $rows], 'layouts/admin');
    }

    private function cari(string $id): array
    {
        $p = ctype_digit($id) ? Db::one(
            'SELECT p.*, k.nama_kucing, k.kode_kucing FROM pengajuan_adopsi p JOIN kucing k ON k.id_kucing = p.id_kucing WHERE p.id_pengajuan = ?',
            [(int) $id]
        ) : null;
        if ($p === null) {
            (new Router())->abort(404, 'Pengajuan tidak ditemukan.');
        }
        return $p;
    }

    private function selesai(int $idPengajuan, string $aktivitas, string $pesan, string $tabel = 'pengajuan_adopsi'): never
    {
        Audit::log($aktivitas, $tabel, $idPengajuan);
        flash('success', $pesan);
        redirect('admin/adopsi/' . $idPengajuan);
    }

    private function gagal(int $idPengajuan, string $pesan): never
    {
        flash('galat_form', $pesan);
        redirect('admin/adopsi/' . $idPengajuan);
    }

    private function bukaKembaliKucing(int $idKucing): void
    {
        $aktif = (int) Db::value("SELECT COUNT(*) FROM pengajuan_adopsi WHERE id_kucing = ? AND status_pengajuan IN ('MENUNGGU','SCREENING','DISETUJUI')", [$idKucing]);
        if ($aktif === 0) {
            Db::exec("UPDATE kucing SET status_kucing = 'Tersedia', updated_at = NOW() WHERE id_kucing = ? AND status_kucing = 'Proses Screening'", [$idKucing]);
        }
    }

    private function beritahu(array $p, string $subjek, string $isi): void
    {
        $hasil = Mailer::kirim($p['email'], $p['nama_pemohon'], $subjek, $isi);
        Db::insert('notifikasi', [
            'id_pengajuan' => $p['id_pengajuan'],
            'jenis_notifikasi' => $subjek,
            'kanal' => 'Email',
            'isi_pesan' => $subjek . ' ' . $p['nomor_pengajuan'],
            'status_pengiriman' => $hasil === 'GAGAL' ? 'GAGAL' : ($hasil === 'LOG' ? 'PENDING' : 'TERKIRIM'),
            'tanggal_dikirim' => $hasil === 'TERKIRIM' ? date('Y-m-d') : null,
        ]);
    }

    private function simpanBerkas(?array $f, bool $bolehPdf, array &$galat): ?string
    {
        if ($f === null || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > self::MAKS_BERKAS) {
            $galat[] = $f['name'] . ' gagal diunggah atau lebih dari 2 MB.';
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $diizinkan = isset(self::MIME[$mime]) && ($bolehPdf || $mime !== 'application/pdf');
        if (!$diizinkan || ($mime !== 'application/pdf' && @getimagesize($f['tmp_name']) === false)) {
            $galat[] = $f['name'] . ' harus berupa ' . ($bolehPdf ? 'gambar atau PDF.' : 'gambar JPG, PNG, atau WebP.');
            return null;
        }
        $folder = ROOT_PATH . '/storage/private/serah-terima';
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $nama = bin2hex(random_bytes(12)) . '.' . self::MIME[$mime];
        return move_uploaded_file($f['tmp_name'], $folder . '/' . $nama) ? 'serah-terima/' . $nama : null;
    }

    private function kirimBerkas(string $relatif): never
    {
        $dasar = realpath(ROOT_PATH . '/storage/private');
        $path = realpath($dasar . '/' . $relatif);
        if ($path === false || !str_starts_with($path, $dasar . DIRECTORY_SEPARATOR) || !is_file($path)) {
            (new Router())->abort(404, 'Berkas tidak ditemukan.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
