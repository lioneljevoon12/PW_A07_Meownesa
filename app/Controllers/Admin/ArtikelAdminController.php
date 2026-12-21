<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Router;
use App\Core\View;

final class ArtikelAdminController
{
    private const PER_HALAMAN = 15;
    private const STATUS = ['DRAFT' => 'Draft', 'PUBLISHED' => 'Terbit', 'ARCHIVED' => 'Arsip'];
    private const KATEGORI = ['Edukasi & Kampanye', 'Kegiatan Jaga Satwa', 'Info Adopsi', 'Kesehatan Kucing'];
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        $status = (string) ($_GET['status'] ?? '');
        if (isset(self::STATUS[$status])) {
            $where[] = 'status_publikasi = ?';
            $params[] = $status;
        }
        $dari = ' FROM artikel WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*)' . $dari, $params);
        $halamanAkhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($_GET['page'] ?? 1)), $halamanAkhir);
        $rows = Db::all(
            'SELECT id_artikel, judul, slug, kategori, status_publikasi, is_pinned, tanggal_diterbitkan, tanggal_dibuat' . $dari
            . ' ORDER BY id_artikel DESC LIMIT ' . self::PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * self::PER_HALAMAN),
            $params
        );
        $jumlah = array_column(Db::all('SELECT status_publikasi, COUNT(*) AS n FROM artikel GROUP BY status_publikasi'), 'n', 'status_publikasi');

        View::render('admin/artikel/index', [
            'title' => 'Artikel',
            'active' => 'artikel',
            'rows' => $rows,
            'total' => $total,
            'halaman' => $halaman,
            'halamanAkhir' => $halamanAkhir,
            'filters' => $_GET,
            'statusList' => self::STATUS,
            'jumlah' => $jumlah,
        ], 'layouts/admin');
    }

    public function baru(): void
    {
        $this->form(['status_publikasi' => 'DRAFT'], null);
    }

    public function ubah(string $id): void
    {
        $a = $this->cari($id);
        $this->form($a, $a);
    }

    public function simpan(): void
    {
        [$data, $galat] = $this->validasi($_POST);
        if ($galat) {
            $this->kembali($galat, 'admin/artikel/baru');
        }
        $foto = $this->unggah($_FILES['thumbnail'] ?? null, $galat);
        if ($galat) {
            $this->kembali($galat, 'admin/artikel/baru');
        }
        $data['slug'] = $this->slugUnik($data['judul']);
        $data['id_user'] = Auth::user()['id'];
        $data['tanggal_dibuat'] = date('Y-m-d');
        $data['tanggal_diterbitkan'] = $data['status_publikasi'] === 'PUBLISHED' ? date('Y-m-d') : null;
        $data['thumbnail_url'] = $foto;
        $id = Db::insert('artikel', $data);
        Audit::log('CREATE', 'artikel', $id);
        flash('success', 'Artikel disimpan.');
        redirect('admin/artikel');
    }

    public function perbarui(string $id): void
    {
        $a = $this->cari($id);
        [$data, $galat] = $this->validasi($_POST);
        $foto = $this->unggah($_FILES['thumbnail'] ?? null, $galat);
        if ($galat) {
            $this->kembali($galat, 'admin/artikel/' . $a['id_artikel'] . '/ubah');
        }
        if ($foto !== null) {
            if ($a['thumbnail_url'] && str_starts_with($a['thumbnail_url'], 'uploads/artikel/')) {
                @unlink(PUBLIC_PATH . '/' . $a['thumbnail_url']);
            }
            $data['thumbnail_url'] = $foto;
        }
        if ($data['status_publikasi'] === 'PUBLISHED' && !$a['tanggal_diterbitkan']) {
            $data['tanggal_diterbitkan'] = date('Y-m-d');
        }
        Db::update('artikel', 'id_artikel', (int) $a['id_artikel'], $data);
        Audit::log($data['status_publikasi'] !== $a['status_publikasi'] ? 'UBAH_STATUS' : 'UPDATE', 'artikel', (int) $a['id_artikel']);
        flash('success', 'Artikel diperbarui.');
        redirect('admin/artikel');
    }

    private function form(array $nilai, ?array $a): void
    {
        $kategori = array_values(array_unique(array_merge(self::KATEGORI, array_column(Db::all('SELECT DISTINCT kategori FROM artikel'), 'kategori'))));
        View::render('admin/artikel/form', [
            'title' => $a ? 'Ubah Artikel' : 'Tulis Artikel',
            'active' => 'artikel',
            'a' => $a,
            'nilai' => $_SESSION['_old'] ?? $nilai,
            'galat' => flash('galat_form'),
            'statusList' => self::STATUS,
            'kategoriList' => $kategori,
        ], 'layouts/admin');
    }

    private function validasi(array $in): array
    {
        $galat = [];
        $judul = trim((string) ($in['judul'] ?? ''));
        $kategori = trim((string) ($in['kategori'] ?? ''));
        $isi = trim((string) ($in['isi'] ?? ''));
        $status = (string) ($in['status_publikasi'] ?? '');
        if (mb_strlen($judul) < 5 || mb_strlen($judul) > 200) {
            $galat[] = 'Judul 5 sampai 200 karakter.';
        }
        if ($kategori === '' || mb_strlen($kategori) > 50) {
            $galat[] = 'Pilih kategori.';
        }
        if (mb_strlen($isi) < 30) {
            $galat[] = 'Isi artikel minimal 30 karakter.';
        }
        if (!isset(self::STATUS[$status])) {
            $galat[] = 'Pilih status artikel.';
        }
        return [[
            'judul' => $judul,
            'kategori' => $kategori,
            'isi' => $isi,
            'status_publikasi' => $status,
            'is_pinned' => empty($in['is_pinned']) ? 0 : 1,
        ], $galat];
    }

    private function kembali(array $galat, string $tujuan): never
    {
        flash('galat_form', implode("\n", $galat));
        $_SESSION['_old'] = array_diff_key($_POST, ['_token' => 1]);
        redirect($tujuan);
    }

    private function cari(string $id): array
    {
        $a = ctype_digit($id) ? Db::one('SELECT * FROM artikel WHERE id_artikel = ?', [(int) $id]) : null;
        if ($a === null) {
            (new Router())->abort(404, 'Artikel tidak ditemukan.');
        }
        return $a;
    }

    private function slugUnik(string $judul): string
    {
        $dasar = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($judul)), '-');
        $dasar = substr($dasar !== '' ? $dasar : 'artikel', 0, 180);
        $slug = $dasar;
        for ($i = 2; Db::value('SELECT COUNT(*) FROM artikel WHERE slug = ?', [$slug]) > 0; $i++) {
            $slug = $dasar . '-' . $i;
        }
        return $slug;
    }

    private function unggah(?array $f, array &$galat): ?string
    {
        if ($f === null || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 2 * 1024 * 1024) {
            $galat[] = 'Thumbnail gagal diunggah atau lebih dari 2 MB.';
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::MIME[$mime]) || @getimagesize($f['tmp_name']) === false) {
            $galat[] = 'Thumbnail harus berupa gambar JPG, PNG, atau WebP.';
            return null;
        }
        $folder = PUBLIC_PATH . '/uploads/artikel';
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $nama = bin2hex(random_bytes(10)) . '.' . self::MIME[$mime];
        return move_uploaded_file($f['tmp_name'], $folder . '/' . $nama) ? 'uploads/artikel/' . $nama : null;
    }
}
