<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Router;
use App\Core\View;

final class FeedingController
{
    private const STATUS = ['Tuntas', 'Terjadwal'];

    public function index(): void
    {
        $tanggal = $this->tanggal((string) ($_GET['tanggal'] ?? '')) ?? date('Y-m-d');

        $lokasi = Db::all(
            'SELECT l.id_lokasi, l.nama_lokasi, ka.nama_kampus,
                    (SELECT pm.status_pemberian FROM pemberian_makan pm WHERE pm.id_lokasi = l.id_lokasi AND pm.tanggal = ? ORDER BY pm.id_kucing IS NULL DESC, pm.id_pemberian DESC LIMIT 1) AS status,
                    (SELECT pm.catatan FROM pemberian_makan pm WHERE pm.id_lokasi = l.id_lokasi AND pm.tanggal = ? ORDER BY pm.id_kucing IS NULL DESC, pm.id_pemberian DESC LIMIT 1) AS catatan,
                    (SELECT COUNT(*) FROM kucing k WHERE k.id_lokasi = l.id_lokasi AND k.status_kucing <> \'Almarhum\') AS jumlah_kucing
               FROM lokasi l JOIN kampus ka ON ka.id_kampus = l.id_kampus ORDER BY ka.id_kampus, l.nama_lokasi',
            [$tanggal, $tanggal]
        );
        $ringkas = [
            'tuntas' => count(array_filter($lokasi, static fn ($l) => $l['status'] === 'Tuntas')),
            'terjadwal' => count(array_filter($lokasi, static fn ($l) => $l['status'] === 'Terjadwal')),
            'belum' => count(array_filter($lokasi, static fn ($l) => $l['status'] === null)),
        ];
        $riwayat = Db::all(
            'SELECT pm.id_pemberian, pm.tanggal, pm.status_pemberian, pm.catatan, l.nama_lokasi
               FROM pemberian_makan pm JOIN lokasi l ON l.id_lokasi = pm.id_lokasi
              WHERE pm.id_kucing IS NULL ORDER BY pm.tanggal DESC, pm.id_pemberian DESC LIMIT 15'
        );

        View::render('admin/feeding/index', [
            'title' => 'Feeding Log Harian',
            'active' => 'feeding',
            'tanggal' => $tanggal,
            'lokasi' => $lokasi,
            'ringkas' => $ringkas,
            'riwayat' => $riwayat,
            'statusList' => self::STATUS,
        ], 'layouts/admin');
    }

    public function simpan(): void
    {
        $tanggal = $this->tanggal((string) ($_POST['tanggal'] ?? ''));
        $idLokasi = (int) ($_POST['id_lokasi'] ?? 0);
        $status = (string) ($_POST['status_pemberian'] ?? '');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $balik = 'admin/feeding?tanggal=' . urlencode((string) ($tanggal ?? date('Y-m-d')));

        if ($tanggal === null || !in_array($status, self::STATUS, true)) {
            flash('error', 'Tanggal atau status tidak valid.');
            redirect($balik);
        }
        if ($status === 'Tuntas' && $tanggal > date('Y-m-d')) {
            flash('error', 'Feeding yang belum terjadi harus berstatus Terjadwal.');
            redirect($balik);
        }
        if (mb_strlen($catatan) > 500 || Db::value('SELECT COUNT(*) FROM lokasi WHERE id_lokasi = ?', [$idLokasi]) == 0) {
            flash('error', 'Lokasi tidak ditemukan atau catatan lebih dari 500 karakter.');
            redirect($balik);
        }

        $ada = Db::value('SELECT id_pemberian FROM pemberian_makan WHERE id_lokasi = ? AND tanggal = ? AND id_kucing IS NULL', [$idLokasi, $tanggal]);
        $data = ['status_pemberian' => $status, 'catatan' => $catatan !== '' ? $catatan : null];
        if ($ada) {
            Db::update('pemberian_makan', 'id_pemberian', (int) $ada, $data);
            Audit::log('UPDATE', 'pemberian_makan', (int) $ada);
        } else {
            $id = Db::insert('pemberian_makan', $data + ['id_lokasi' => $idLokasi, 'tanggal' => $tanggal, 'id_kucing' => null]);
            Audit::log('CREATE', 'pemberian_makan', $id);
        }
        flash('success', 'Feeding tercatat.');
        redirect($balik);
    }

    public function hapus(string $id): void
    {
        $row = ctype_digit($id) ? Db::one('SELECT id_pemberian, tanggal FROM pemberian_makan WHERE id_pemberian = ?', [(int) $id]) : null;
        if ($row === null) {
            (new Router())->abort(404, 'Catatan feeding tidak ditemukan.');
        }
        Db::exec('DELETE FROM pemberian_makan WHERE id_pemberian = ?', [$row['id_pemberian']]);
        Audit::log('DELETE', 'pemberian_makan', (int) $row['id_pemberian']);
        flash('success', 'Catatan feeding dihapus.');
        redirect('admin/feeding?tanggal=' . urlencode($row['tanggal']));
    }

    private function tanggal(string $nilai): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $nilai);
        return $d && $d->format('Y-m-d') === $nilai ? $nilai : null;
    }
}
