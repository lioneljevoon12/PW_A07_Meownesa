<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Mailer;
use App\Core\Router;
use App\Core\View;

final class AdopsiController
{
    public const STATUS = [
        'MENUNGGU' => 'Menunggu diperiksa',
        'SCREENING' => 'Sedang diperiksa',
        'DISETUJUI' => 'Disetujui, menunggu serah terima',
        'DITOLAK' => 'Tidak dapat dilanjutkan',
        'SELESAI' => 'Selesai, kucing sudah diserahterimakan',
    ];
    private const RUMAH = ['Milik sendiri', 'Sewa atau kontrak', 'Kos', 'Rumah keluarga'];
    private const PENGHASILAN = ['Di bawah 1 juta', '1 sampai 3 juta', '3 sampai 5 juta', 'Di atas 5 juta'];
    private const RENCANA = ['Dikandangkan', 'Dalam rumah', 'Dilepas'];
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const MAKS_BERKAS = 2 * 1024 * 1024;
    private const AKTIF = ['MENUNGGU', 'SCREENING', 'DISETUJUI'];

    public function form(string $id): void
    {
        $cat = $this->kucingTersedia($id);
        View::render('adopsi/form', [
            'title' => 'Ajukan Adopsi ' . $cat['nama_kucing'],
            'cat' => $cat,
            'galat' => flash('galat_form'),
            'nilai' => $_SESSION['_old'] ?? [],
            'rumah' => self::RUMAH,
            'penghasilan' => self::PENGHASILAN,
            'rencana' => self::RENCANA,
        ]);
    }

    public function kirim(string $id): void
    {
        $cat = $this->kucingTersedia($id);
        $in = $_POST;
        $galat = [];

        if (trim((string) ($in['website'] ?? '')) !== '') {
            redirect('kucing');
        }
        $nama = trim((string) ($in['nama_pemohon'] ?? ''));
        $wa = preg_replace('/\D+/', '', (string) ($in['nomor_whatsapp'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $alamat = trim((string) ($in['alamat'] ?? ''));
        $paham = trim((string) ($in['pemahaman_perawatan'] ?? ''));

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $galat[] = 'Nama lengkap 3 sampai 100 karakter.';
        }
        if (strlen($wa) < 9 || strlen($wa) > 15) {
            $galat[] = 'Nomor WhatsApp tidak valid (9 sampai 15 angka).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $galat[] = 'Format email tidak valid.';
        }
        if (mb_strlen($alamat) < 10) {
            $galat[] = 'Alamat lengkap minimal 10 karakter.';
        }
        if (!in_array($in['kondisi_rumah'] ?? '', self::RUMAH, true)) {
            $galat[] = 'Pilih kondisi tempat tinggal.';
        }
        if (!in_array($in['penghasilan_bulanan'] ?? '', self::PENGHASILAN, true)) {
            $galat[] = 'Pilih rentang penghasilan.';
        }
        if (mb_strlen($paham) < 20) {
            $galat[] = 'Jelaskan rencana perawatan minimal 20 karakter.';
        }
        if (!in_array($in['rencana_kucing'] ?? '', self::RENCANA, true)) {
            $galat[] = 'Pilih rencana penempatan kucing.';
        }
        if (!in_array($in['bersedia_dokter_hewan'] ?? '', ['1', '0'], true)) {
            $galat[] = 'Jawab kesediaan memakai layanan dokter hewan.';
        }
        if (empty($in['setuju'])) {
            $galat[] = 'Centang pernyataan persetujuan.';
        }

        $ktp = $this->periksaBerkas($_FILES['ktp'] ?? null, false, $galat, 'Foto KTP');
        $rumah = $this->periksaBerkas($_FILES['foto_rumah'] ?? null, true, $galat, 'Foto rumah');
        if ($ktp === []) {
            $galat[] = 'Foto KTP wajib diunggah.';
        }
        if ($rumah === [] || count($rumah) > 4) {
            $galat[] = 'Unggah 1 sampai 4 foto rumah.';
        }

        if (!$galat) {
            $aktif = Db::value(
                'SELECT COUNT(*) FROM pengajuan_adopsi WHERE id_kucing = ? AND email = ? AND status_pengajuan IN (\'' . implode("','", self::AKTIF) . '\')',
                [$cat['id_kucing'], $email]
            );
            if ($aktif > 0) {
                $galat[] = 'Anda sudah mengajukan adopsi kucing ini dan masih diproses. Gunakan halaman Lacak Pengajuan.';
            }
        }

        if ($galat) {
            flash('galat_form', implode("\n", $galat));
            $_SESSION['_old'] = array_diff_key($in, ['_token' => 1]);
            redirect('kucing/' . $cat['id_kucing'] . '/ajukan');
        }

        $nomor = $this->nomorBaru();
        $kode = $this->kodeBaru();
        $idPengajuan = Db::insert('pengajuan_adopsi', [
            'id_kucing' => $cat['id_kucing'],
            'nomor_pengajuan' => $nomor,
            'kode_tracking' => $kode,
            'nama_pemohon' => $nama,
            'nomor_whatsapp' => $wa,
            'email' => $email,
            'alamat' => $alamat,
            'status_pengajuan' => 'MENUNGGU',
            'tanggal_pengajuan' => date('Y-m-d'),
            'kondisi_rumah' => $in['kondisi_rumah'],
            'penghasilan_bulanan' => $in['penghasilan_bulanan'],
            'pemahaman_perawatan' => $paham,
            'rencana_kucing' => $in['rencana_kucing'],
            'bersedia_dokter_hewan' => (int) $in['bersedia_dokter_hewan'],
        ]);

        $this->simpanLampiran($idPengajuan, 'KTP', $ktp);
        $this->simpanLampiran($idPengajuan, 'Foto Rumah', $rumah);

        $this->kabarkan($idPengajuan, $nama, $email, $cat['nama_kucing'], $nomor, $kode);

        $_SESSION['_pengajuan_baru'] = ['nomor' => $nomor, 'kode' => $kode, 'kucing' => $cat['nama_kucing'], 'email' => $email];
        redirect('adopsi/berhasil');
    }

    public function berhasil(): void
    {
        $data = $_SESSION['_pengajuan_baru'] ?? null;
        if ($data === null) {
            redirect('lacak');
        }
        View::render('adopsi/berhasil', ['title' => 'Pengajuan Terkirim', 'data' => $data]);
    }

    public function lacakForm(): void
    {
        View::render('adopsi/lacak', ['title' => 'Lacak Pengajuan', 'hasil' => null, 'galat' => flash('galat_lacak'), 'status' => self::STATUS]);
    }

    public function lacak(): void
    {
        $nomor = strtoupper(trim((string) ($_POST['nomor_pengajuan'] ?? '')));
        $kode = strtoupper(trim((string) ($_POST['kode_tracking'] ?? '')));

        $percobaan = array_filter($_SESSION['_lacak_gagal'] ?? [], static fn (int $t) => $t > time() - 600);
        if (count($percobaan) >= 5) {
            View::render('adopsi/lacak', ['title' => 'Lacak Pengajuan', 'hasil' => null, 'galat' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.', 'status' => self::STATUS]);
            return;
        }

        $hasil = Db::one(
            'SELECT p.nomor_pengajuan, p.status_pengajuan, p.tanggal_pengajuan, p.updated_at, k.nama_kucing, k.kode_kucing
               FROM pengajuan_adopsi p JOIN kucing k ON k.id_kucing = p.id_kucing
              WHERE p.nomor_pengajuan = ? AND UPPER(p.kode_tracking) = ?',
            [$nomor, $kode]
        );
        if ($hasil === null) {
            $percobaan[] = time();
            $_SESSION['_lacak_gagal'] = array_values($percobaan);
            View::render('adopsi/lacak', ['title' => 'Lacak Pengajuan', 'hasil' => null, 'galat' => 'Nomor pengajuan atau kode tracking tidak cocok.', 'status' => self::STATUS]);
            return;
        }
        View::render('adopsi/lacak', ['title' => 'Lacak Pengajuan', 'hasil' => $hasil, 'galat' => null, 'status' => self::STATUS]);
    }

    private function kucingTersedia(string $id): array
    {
        $cat = ctype_digit($id) ? Db::one("SELECT id_kucing, nama_kucing, kode_kucing FROM kucing WHERE id_kucing = ? AND status_kucing = 'Tersedia'", [(int) $id]) : null;
        if ($cat === null) {
            (new Router())->abort(404, 'Kucing ini tidak tersedia untuk diadopsi.');
        }
        return $cat;
    }

    private function periksaBerkas(?array $f, bool $jamak, array &$galat, string $label): array
    {
        if ($f === null) {
            return [];
        }
        $nama = $jamak ? (array) $f['name'] : [$f['name']];
        $tmp = $jamak ? (array) $f['tmp_name'] : [$f['tmp_name']];
        $err = $jamak ? (array) $f['error'] : [$f['error']];
        $ukuran = $jamak ? (array) $f['size'] : [$f['size']];

        $ok = [];
        foreach ($nama as $i => $n) {
            if ($err[$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err[$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp[$i]) || $ukuran[$i] > self::MAKS_BERKAS) {
                $galat[] = "$label ($n) gagal diunggah atau lebih dari 2 MB.";
                continue;
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp[$i]);
            if (!isset(self::MIME[$mime]) || @getimagesize($tmp[$i]) === false) {
                $galat[] = "$label ($n) harus berupa gambar JPG, PNG, atau WebP.";
                continue;
            }
            $ok[] = ['tmp' => $tmp[$i], 'ext' => self::MIME[$mime]];
        }
        return $ok;
    }

    private function simpanLampiran(int $idPengajuan, string $jenis, array $berkas): void
    {
        $folder = ROOT_PATH . '/storage/private/lampiran';
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        foreach ($berkas as $b) {
            $nama = bin2hex(random_bytes(12)) . '.' . $b['ext'];
            if (move_uploaded_file($b['tmp'], $folder . '/' . $nama)) {
                Db::insert('lampiran_pengajuan', [
                    'id_pengajuan' => $idPengajuan,
                    'jenis_lampiran' => $jenis,
                    'url_file' => 'lampiran/' . $nama,
                ]);
            }
        }
    }

    private function nomorBaru(): string
    {
        $tahun = date('Y');
        $akhir = (int) Db::value('SELECT MAX(CAST(SUBSTRING_INDEX(nomor_pengajuan, \'-\', -1) AS UNSIGNED)) FROM pengajuan_adopsi WHERE nomor_pengajuan LIKE ?', ["ADP-$tahun-%"]);
        return sprintf('ADP-%s-%03d', $tahun, $akhir + 1);
    }

    private function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $kode = 'MN';
            for ($i = 0; $i < 10; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (Db::value('SELECT COUNT(*) FROM pengajuan_adopsi WHERE kode_tracking = ?', [$kode]) > 0);
        return $kode;
    }

    private function kabarkan(int $idPengajuan, string $nama, string $email, string $kucing, string $nomor, string $kode): void
    {
        $tautan = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('lacak');
        $isi = "Halo $nama,\n\nPengajuan adopsi untuk $kucing sudah kami terima.\n\n"
            . "Nomor pengajuan : $nomor\nKode tracking   : $kode\n\n"
            . "Cek status kapan saja di $tautan dengan nomor dan kode di atas.\n"
            . "Simpan kode tracking ini dan jangan dibagikan ke orang lain.\n\nSalam,\nJaga Satwa UNESA";

        $hasil = Mailer::kirim($email, $nama, "Pengajuan adopsi $nomor diterima", $isi);
        Db::insert('notifikasi', [
            'id_pengajuan' => $idPengajuan,
            'jenis_notifikasi' => 'Konfirmasi Pengajuan',
            'kanal' => 'Email',
            'isi_pesan' => "Konfirmasi pengajuan $nomor",
            'status_pengiriman' => $hasil === 'GAGAL' ? 'GAGAL' : ($hasil === 'LOG' ? 'PENDING' : 'TERKIRIM'),
            'tanggal_dikirim' => $hasil === 'TERKIRIM' ? date('Y-m-d') : null,
        ]);
    }
}
