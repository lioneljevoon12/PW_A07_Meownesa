<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Router;
use App\Core\View;

final class ArtikelController
{
    private const PER_HALAMAN = 9;

    public function index(): void
    {
        $where = ["status_publikasi = 'PUBLISHED'"];
        $params = [];
        $kategori = trim((string) ($_GET['kategori'] ?? ''));
        if ($kategori !== '') {
            $where[] = 'kategori = ?';
            $params[] = $kategori;
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(judul LIKE ? OR isi LIKE ?)';
            array_push($params, $like, $like);
        }
        $dari = ' FROM artikel WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value('SELECT COUNT(*)' . $dari, $params);
        $halamanAkhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($_GET['page'] ?? 1)), $halamanAkhir);
        $rows = Db::all(
            'SELECT judul, slug, kategori, thumbnail_url, tanggal_diterbitkan, SUBSTRING(isi, 1, 160) AS ringkas' . $dari
            . ' ORDER BY is_pinned DESC, tanggal_diterbitkan DESC, id_artikel DESC LIMIT ' . self::PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * self::PER_HALAMAN),
            $params
        );

        View::render('artikel/index', [
            'title' => 'Artikel',
            'rows' => $rows,
            'total' => $total,
            'halaman' => $halaman,
            'halamanAkhir' => $halamanAkhir,
            'filters' => $_GET,
            'kategori' => array_column(Db::all("SELECT DISTINCT kategori FROM artikel WHERE status_publikasi = 'PUBLISHED' ORDER BY kategori"), 'kategori'),
        ]);
    }

    public function show(string $slug): void
    {
        $a = Db::one(
            "SELECT a.*, u.nama AS penulis FROM artikel a JOIN users u ON u.id_user = a.id_user WHERE a.slug = ? AND a.status_publikasi = 'PUBLISHED'",
            [$slug]
        );
        if ($a === null) {
            (new Router())->abort(404, 'Artikel tidak ditemukan.');
        }
        $lain = Db::all(
            "SELECT judul, slug, tanggal_diterbitkan FROM artikel WHERE status_publikasi = 'PUBLISHED' AND id_artikel <> ? ORDER BY tanggal_diterbitkan DESC LIMIT 3",
            [$a['id_artikel']]
        );
        View::render('artikel/show', ['title' => $a['judul'], 'a' => $a, 'lain' => $lain]);
    }

    public function informasi(): void
    {
        View::render('informasi', ['title' => 'Info Adopsi dan Donasi']);
    }
}
