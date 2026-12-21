<?php
declare(strict_types=1);

use App\Controllers\Admin\ArtikelAdminController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\AdopsiAdminController;
use App\Controllers\Admin\FeedingController;
use App\Controllers\Admin\KesehatanController;
use App\Controllers\Admin\KucingAdminController;
use App\Controllers\AdopsiController;
use App\Controllers\ArtikelController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\KucingController;
use App\Core\Guard;

$router->get('/', [new HomeController(), 'index']);
$router->get('/kucing', [new KucingController(), 'index']);
$router->get('/kucing/data', [new KucingController(), 'data']);
$router->get('/kucing/{id}', [new KucingController(), 'show']);
$artikel = new ArtikelController();
$router->get('/artikel', [$artikel, 'index']);
$router->get('/artikel/{slug}', [$artikel, 'show']);
$router->get('/informasi', [$artikel, 'informasi']);
$adopsi = new AdopsiController();
$router->get('/kucing/{id}/ajukan', [$adopsi, 'form']);
$router->post('/kucing/{id}/ajukan', [$adopsi, 'kirim']);
$router->get('/adopsi/berhasil', [$adopsi, 'berhasil']);
$router->get('/lacak', [$adopsi, 'lacakForm']);
$router->post('/lacak', [$adopsi, 'lacak']);

$router->get('/login', [new AuthController(), 'form']);
$router->post('/login', [new AuthController(), 'login']);
$router->post('/logout', [new AuthController(), 'logout'], [Guard::auth()]);

$router->get('/admin', [new DashboardController(), 'index'], [Guard::role('admin', 'superadmin')]);

$admin = [Guard::role('admin', 'superadmin')];
$kucingAdmin = new KucingAdminController();
$router->get('/admin/kucing', [$kucingAdmin, 'index'], $admin);
$router->get('/admin/kucing/data', [$kucingAdmin, 'data'], $admin);
$router->get('/admin/kucing/baru', [$kucingAdmin, 'baru'], $admin);
$router->post('/admin/kucing', [$kucingAdmin, 'simpan'], $admin);
$router->get('/admin/kucing/{id}/ubah', [$kucingAdmin, 'ubah'], $admin);
$router->post('/admin/kucing/{id}', [$kucingAdmin, 'perbarui'], $admin);
$router->post('/admin/kucing/{id}/foto', [$kucingAdmin, 'tambahFoto'], $admin);
$router->post('/admin/kucing/{id}/foto/{foto}/utama', [$kucingAdmin, 'fotoUtama'], $admin);
$router->post('/admin/kucing/{id}/foto/{foto}/hapus', [$kucingAdmin, 'hapusFoto'], $admin);
$adopsiAdmin = new AdopsiAdminController();
$router->get('/admin/adopsi', [$adopsiAdmin, 'index'], $admin);
$router->get('/admin/adopsi/{id}', [$adopsiAdmin, 'detail'], $admin);
$router->get('/admin/adopsi/{id}/lampiran/{lampiran}', [$adopsiAdmin, 'lampiran'], $admin);
$router->get('/admin/adopsi/{id}/berkas/{jenis}', [$adopsiAdmin, 'berkasSerahTerima'], $admin);
$router->post('/admin/adopsi/{id}/status', [$adopsiAdmin, 'ubahStatus'], $admin);
$router->post('/admin/adopsi/{id}/screening', [$adopsiAdmin, 'simpanScreening'], $admin);
$router->post('/admin/adopsi/{id}/serah-terima', [$adopsiAdmin, 'simpanSerahTerima'], $admin);
$router->post('/admin/adopsi/{id}/pasca', [$adopsiAdmin, 'simpanPasca'], $admin);
$router->get('/admin/pasca-adopsi', [$adopsiAdmin, 'pasca'], $admin);
$feeding = new FeedingController();
$kesehatan = new KesehatanController();
$router->get('/admin/feeding', [$feeding, 'index'], $admin);
$router->post('/admin/feeding', [$feeding, 'simpan'], $admin);
$router->post('/admin/feeding/{id}/hapus', [$feeding, 'hapus'], $admin);
$router->get('/admin/kesehatan', [$kesehatan, 'index'], $admin);
$router->post('/admin/kesehatan', [$kesehatan, 'simpan'], $admin);
$router->post('/admin/kesehatan/{id}/hapus', [$kesehatan, 'hapus'], $admin);

$artikelAdmin = new ArtikelAdminController();
$router->get('/admin/artikel', [$artikelAdmin, 'index'], $admin);
$router->get('/admin/artikel/baru', [$artikelAdmin, 'baru'], $admin);
$router->post('/admin/artikel', [$artikelAdmin, 'simpan'], $admin);
$router->get('/admin/artikel/{id}/ubah', [$artikelAdmin, 'ubah'], $admin);
$router->post('/admin/artikel/{id}', [$artikelAdmin, 'perbarui'], $admin);
