<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Router;
use App\Core\View;

final class KesehatanController
{
    private const PER_HALAMAN = 15;
    private const JENIS = ['Vaksinasi', 'Sterilisasi', 'Pemeriksaan', 'Pemberian Vitamin', 'Obat Cacing', 'Penanganan Luka', 'Lainnya'];

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if (ctype_digit((string) ($_GET['kucing'] ?? ''))) {
            $where[] = 'r.id_kucing = ?';
            $params[] = (int) $_GET['kucing'];
        }
        if (in_array($_GET['jenis'] ?? '', self::JENIS, true)) {
            $where[] = 'r.jenis_tindakan LIKE ?';
            $params[] = $_GET['jenis'] . '%';
        }
        $dari = ' FROM riwayat_kesehatan r JOIN kucing k ON k.id_kucing = r.id_kucing WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*)' . $dari, $params);
        $halamanAkhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($_GET['page'] ?? 1)), $halamanAkhir);
        $rows = Db::all(
            'SELECT r.id_kesehatan, r.jenis_tindakan, r.tanggal, r.catatan, k.nama_kucing, k.kode_kucing' . $dari
            . ' ORDER BY r.tanggal DESC, r.id_kesehatan DESC LIMIT ' . self::PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * self::PER_HALAMAN),
            $params
        );

        View::render('admin/kesehatan/index', [
            'title' => 'Rekam Medis dan Kesehatan',
            'active' => 'kesehatan',
            'rows' => $rows,
            'total' => $total,
            'halaman' => $halaman,
            'halamanAkhir' => $halamanAkhir,
            'filters' => $_GET,
            'kucing' => Db::all('SELECT id_kucing, nama_kucing, kode_kucing FROM kucing ORDER BY nama_kucing'),
            'jenisList' => self::JENIS,
            'galat' => flash('galat_form'),
            'nilai' => $_SESSION['_old'] ?? [],
        ], 'layouts/admin');
    }

    public function simpan(): void
    {
        $kucing = Db::one('SELECT id_kucing, nama_kucing FROM kucing WHERE id_kucing = ?', [(int) ($_POST['id_kucing'] ?? 0)]);
        $jenis = (string) ($_POST['jenis_tindakan'] ?? '');
        $tanggal = (string) ($_POST['tanggal'] ?? '');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $d = \DateTime::createFromFormat('Y-m-d', $tanggal);

        $galat = [];
        if ($kucing === null) {
            $galat[] = 'Pilih kucing.';
        }
        if (!in_array($jenis, self::JENIS, true)) {
            $galat[] = 'Pilih jenis tindakan.';
        }
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) {
            $galat[] = 'Tanggal tidak valid atau di masa depan.';
        }
        if (mb_strlen($catatan) > 1000) {
            $galat[] = 'Catatan maksimal 1000 karakter.';
        }
        if ($galat) {
            flash('galat_form', implode("\n", $galat));
            $_SESSION['_old'] = array_diff_key($_POST, ['_token' => 1]);
            redirect('admin/kesehatan');
        }

        $id = Db::insert('riwayat_kesehatan', [
            'id_kucing' => $kucing['id_kucing'],
            'jenis_tindakan' => $jenis,
            'tanggal' => $tanggal,
            'catatan' => $catatan !== '' ? $catatan : null,
        ]);
        if ($jenis === 'Sterilisasi') {
            Db::exec("UPDATE kucing SET status_steril = 'Sudah', updated_at = NOW() WHERE id_kucing = ?", [$kucing['id_kucing']]);
        }
        Audit::log('CREATE', 'riwayat_kesehatan', $id);
        flash('success', 'Riwayat ' . $jenis . ' untuk ' . $kucing['nama_kucing'] . ' dicatat.' . ($jenis === 'Sterilisasi' ? ' Status steril diperbarui.' : ''));
        redirect('admin/kesehatan');
    }

    public function hapus(string $id): void
    {
        $row = ctype_digit($id) ? Db::one('SELECT id_kesehatan FROM riwayat_kesehatan WHERE id_kesehatan = ?', [(int) $id]) : null;
        if ($row === null) {
            (new Router())->abort(404, 'Riwayat tidak ditemukan.');
        }
        Db::exec('DELETE FROM riwayat_kesehatan WHERE id_kesehatan = ?', [$row['id_kesehatan']]);
        Audit::log('DELETE', 'riwayat_kesehatan', (int) $row['id_kesehatan']);
        flash('success', 'Riwayat dihapus.');
        redirect('admin/kesehatan');
    }
}
