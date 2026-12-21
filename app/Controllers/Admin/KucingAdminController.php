<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Router;
use App\Core\View;

final class KucingAdminController
{
    private const PER_HALAMAN = 15;
    private const STATUS = ['Terdata', 'Tersedia', 'Proses Screening', 'Diadopsi', 'Almarhum'];
    private const GENDER = ['Jantan', 'Betina'];
    private const USIA = ['Kitten', 'Remaja', 'Dewasa'];
    private const STERIL = ['Sudah', 'Belum'];
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const MAKS_FOTO = 2 * 1024 * 1024;

    public function index(): void
    {
        View::render('admin/kucing/index', $this->daftar($_GET) + [
            'title' => 'Data Kucing',
            'active' => 'kucing',
            'kampus' => Db::all('SELECT id_kampus, nama_kampus FROM kampus ORDER BY id_kampus'),
            'filters' => $_GET,
            'statusList' => self::STATUS,
        ], 'layouts/admin');
    }

    public function data(): void
    {
        View::partial('admin/kucing/_tabel', $this->daftar($_GET) + ['filters' => $_GET]);
    }

    public function baru(): void
    {
        $this->form(['status_kucing' => 'Terdata', 'status_steril' => 'Belum'], null);
    }

    public function simpan(): void
    {
        [$data, $galat] = $this->validasi($_POST);
        if ($galat) {
            $this->kembali($galat, $_POST, 'admin/kucing/baru');
        }
        $data['kode_kucing'] = $this->kodeBaru((int) $data['id_lokasi']);
        $data['created_at'] = $data['updated_at'] = date('Y-m-d H:i:s');
        $id = Db::insert('kucing', $data);
        Audit::log('CREATE', 'kucing', $id);

        $pesan = $this->simpanFoto($id, $_FILES['foto'] ?? null);
        flash('success', 'Kucing ' . $data['nama_kucing'] . ' ditambahkan.' . $pesan);
        redirect('admin/kucing/' . $id . '/ubah');
    }

    public function ubah(string $id): void
    {
        $kucing = $this->cari($id);
        $this->form($kucing, $kucing);
    }

    public function perbarui(string $id): void
    {
        $kucing = $this->cari($id);
        [$data, $galat] = $this->validasi($_POST);
        if ($galat) {
            $this->kembali($galat, $_POST, 'admin/kucing/' . $kucing['id_kucing'] . '/ubah');
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        Db::update('kucing', 'id_kucing', (int) $kucing['id_kucing'], $data);
        Audit::log($data['status_kucing'] !== $kucing['status_kucing'] ? 'UBAH_STATUS' : 'UPDATE', 'kucing', (int) $kucing['id_kucing']);
        flash('success', 'Data ' . $data['nama_kucing'] . ' diperbarui.');
        redirect('admin/kucing/' . $kucing['id_kucing'] . '/ubah');
    }

    public function tambahFoto(string $id): void
    {
        $kucing = $this->cari($id);
        $pesan = $this->simpanFoto((int) $kucing['id_kucing'], $_FILES['foto'] ?? null);
        flash(str_contains($pesan, 'diunggah') ? 'success' : 'error', $pesan === '' ? 'Pilih berkas foto terlebih dahulu.' : trim($pesan));
        redirect('admin/kucing/' . $kucing['id_kucing'] . '/ubah');
    }

    public function fotoUtama(string $id, string $foto): void
    {
        $kucing = $this->cari($id);
        $row = Db::one('SELECT id_foto_kucing FROM foto_kucing WHERE id_foto_kucing = ? AND id_kucing = ?', [(int) $foto, $kucing['id_kucing']]);
        if ($row === null) {
            (new Router())->abort(404, 'Foto tidak ditemukan.');
        }
        Db::exec('UPDATE foto_kucing SET is_utama = (id_foto_kucing = ?) WHERE id_kucing = ?', [(int) $foto, $kucing['id_kucing']]);
        Audit::log('FOTO_UTAMA', 'foto_kucing', (int) $foto);
        flash('success', 'Foto utama diganti.');
        redirect('admin/kucing/' . $kucing['id_kucing'] . '/ubah');
    }

    public function hapusFoto(string $id, string $foto): void
    {
        $kucing = $this->cari($id);
        $row = Db::one('SELECT id_foto_kucing, url_foto, is_utama FROM foto_kucing WHERE id_foto_kucing = ? AND id_kucing = ?', [(int) $foto, $kucing['id_kucing']]);
        if ($row === null) {
            (new Router())->abort(404, 'Foto tidak ditemukan.');
        }
        Db::exec('DELETE FROM foto_kucing WHERE id_foto_kucing = ?', [$row['id_foto_kucing']]);
        if (str_starts_with($row['url_foto'], 'uploads/kucing/')) {
            @unlink(PUBLIC_PATH . '/' . $row['url_foto']);
        }
        if ($row['is_utama']) {
            Db::exec('UPDATE foto_kucing SET is_utama = 1 WHERE id_kucing = ? ORDER BY id_foto_kucing LIMIT 1', [$kucing['id_kucing']]);
        }
        Audit::log('HAPUS_FOTO', 'foto_kucing', (int) $row['id_foto_kucing']);
        flash('success', 'Foto dihapus.');
        redirect('admin/kucing/' . $kucing['id_kucing'] . '/ubah');
    }

    private function daftar(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(k.nama_kucing LIKE ? OR k.kode_kucing LIKE ?)';
            array_push($params, $like, $like);
        }
        if (in_array($f['status'] ?? '', self::STATUS, true)) {
            $where[] = 'k.status_kucing = ?';
            $params[] = $f['status'];
        }
        if (ctype_digit((string) ($f['kampus'] ?? ''))) {
            $where[] = 'ka.id_kampus = ?';
            $params[] = (int) $f['kampus'];
        }
        $sql = ' FROM kucing k JOIN lokasi l ON l.id_lokasi = k.id_lokasi JOIN kampus ka ON ka.id_kampus = l.id_kampus WHERE ' . implode(' AND ', $where);

        $total = (int) Db::value('SELECT COUNT(*)' . $sql, $params);
        $halamanAkhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($f['page'] ?? 1)), $halamanAkhir);
        $offset = ($halaman - 1) * self::PER_HALAMAN;

        $rows = Db::all(
            'SELECT k.id_kucing, k.kode_kucing, k.nama_kucing, k.jenis_kelamin, k.status_steril, k.status_kucing, l.nama_lokasi, ka.nama_kampus,
                    (SELECT f.url_foto FROM foto_kucing f WHERE f.id_kucing = k.id_kucing ORDER BY f.is_utama DESC, f.id_foto_kucing LIMIT 1) AS foto'
            . $sql . ' ORDER BY k.updated_at DESC, k.id_kucing DESC LIMIT ' . self::PER_HALAMAN . ' OFFSET ' . $offset,
            $params
        );

        return compact('rows', 'total', 'halaman', 'halamanAkhir');
    }

    private function form(array $nilai, ?array $kucing): void
    {
        $fotos = $kucing ? Db::all('SELECT id_foto_kucing, url_foto, is_utama FROM foto_kucing WHERE id_kucing = ? ORDER BY is_utama DESC, id_foto_kucing', [$kucing['id_kucing']]) : [];
        $lokasi = Db::all('SELECT l.id_lokasi, l.nama_lokasi, ka.nama_kampus FROM lokasi l JOIN kampus ka ON ka.id_kampus = l.id_kampus ORDER BY ka.id_kampus, l.nama_lokasi');
        View::render('admin/kucing/form', [
            'title' => $kucing ? 'Ubah Data Kucing' : 'Tambah Kucing',
            'active' => 'kucing',
            'kucing' => $kucing,
            'nilai' => $_SESSION['_old'] ?? $nilai,
            'galat' => flash('galat_form'),
            'fotos' => $fotos,
            'lokasi' => $lokasi,
            'statusList' => self::STATUS,
            'genderList' => self::GENDER,
            'usiaList' => self::USIA,
            'sterilList' => self::STERIL,
        ], 'layouts/admin');
    }

    private function validasi(array $in): array
    {
        $galat = [];
        $nama = trim((string) ($in['nama_kucing'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 100) {
            $galat[] = 'Nama kucing wajib diisi (maksimal 100 karakter).';
        }
        $lokasi = (int) ($in['id_lokasi'] ?? 0);
        if ($lokasi < 1 || Db::value('SELECT COUNT(*) FROM lokasi WHERE id_lokasi = ?', [$lokasi]) == 0) {
            $galat[] = 'Pilih lokasi yang tersedia.';
        }
        $pilih = static fn (string $kunci, array $daftar, string $label) => in_array($in[$kunci] ?? '', $daftar, true) ? null : "Pilihan $label tidak valid.";
        foreach ([
            $pilih('jenis_kelamin', self::GENDER, 'jenis kelamin'),
            $pilih('status_steril', self::STERIL, 'status steril'),
            $pilih('status_kucing', self::STATUS, 'status'),
        ] as $g) {
            if ($g !== null) {
                $galat[] = $g;
            }
        }
        $usia = (string) ($in['kelompok_usia'] ?? '');
        if ($usia !== '' && !in_array($usia, self::USIA, true)) {
            $galat[] = 'Pilihan kelompok usia tidak valid.';
        }
        $deskripsi = trim((string) ($in['deskripsi'] ?? ''));
        if (mb_strlen($deskripsi) > 2000) {
            $galat[] = 'Deskripsi maksimal 2000 karakter.';
        }

        return [[
            'id_lokasi' => $lokasi,
            'nama_kucing' => $nama,
            'jenis_kelamin' => (string) ($in['jenis_kelamin'] ?? ''),
            'kelompok_usia' => $usia !== '' ? $usia : null,
            'status_steril' => (string) ($in['status_steril'] ?? ''),
            'status_kucing' => (string) ($in['status_kucing'] ?? ''),
            'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
        ], $galat];
    }

    private function kembali(array $galat, array $input, string $tujuan): never
    {
        flash('galat_form', implode("\n", $galat));
        $_SESSION['_old'] = $input;
        redirect($tujuan);
    }

    private function cari(string $id): array
    {
        $kucing = ctype_digit($id) ? Db::one('SELECT * FROM kucing WHERE id_kucing = ?', [(int) $id]) : null;
        if ($kucing === null) {
            (new Router())->abort(404, 'Data kucing tidak ditemukan.');
        }
        return $kucing;
    }

    private function kodeBaru(int $idLokasi): string
    {
        $kampus = (string) Db::value('SELECT ka.nama_kampus FROM lokasi l JOIN kampus ka ON ka.id_kampus = l.id_kampus WHERE l.id_lokasi = ?', [$idLokasi]);
        $awalan = stripos($kampus, 'Ketintang') !== false ? 'KTT' : (stripos($kampus, 'Lidah') !== false ? 'LWT' : 'KCG');
        $terakhir = (int) Db::value('SELECT MAX(CAST(SUBSTRING(kode_kucing, 5) AS UNSIGNED)) FROM kucing WHERE kode_kucing LIKE ?', [$awalan . '-%']);
        return sprintf('%s-%02d', $awalan, $terakhir + 1);
    }

    private function simpanFoto(int $idKucing, ?array $berkas): string
    {
        if ($berkas === null || !is_array($berkas['name'] ?? null)) {
            return '';
        }
        $ok = 0;
        $gagal = [];
        $ada = (int) Db::value('SELECT COUNT(*) FROM foto_kucing WHERE id_kucing = ?', [$idKucing]);
        foreach ($berkas['name'] as $i => $nama) {
            if ($berkas['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $tmp = $berkas['tmp_name'][$i];
            if ($berkas['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || $berkas['size'][$i] > self::MAKS_FOTO) {
                $gagal[] = $nama . ' (maksimal 2 MB)';
                continue;
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!isset(self::MIME[$mime]) || @getimagesize($tmp) === false) {
                $gagal[] = $nama . ' (hanya JPG, PNG, WebP)';
                continue;
            }
            $folder = PUBLIC_PATH . '/uploads/kucing';
            if (!is_dir($folder)) {
                mkdir($folder, 0775, true);
            }
            $namaBaru = bin2hex(random_bytes(10)) . '.' . self::MIME[$mime];
            if (!move_uploaded_file($tmp, $folder . '/' . $namaBaru)) {
                $gagal[] = $nama . ' (gagal disimpan)';
                continue;
            }
            Db::insert('foto_kucing', [
                'id_kucing' => $idKucing,
                'url_foto' => 'uploads/kucing/' . $namaBaru,
                'is_utama' => $ada === 0 && $ok === 0 ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $ok++;
        }
        if ($ok > 0) {
            Audit::log('TAMBAH_FOTO', 'foto_kucing', $idKucing);
        }
        $pesan = $ok > 0 ? " $ok foto diunggah." : '';
        return $pesan . ($gagal ? ' Dilewati: ' . implode(', ', $gagal) . '.' : '');
    }
}
