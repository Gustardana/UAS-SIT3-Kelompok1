<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Api\HealthController::index');

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api', 'filter' => ['cors', 'apilogger']], static function (RouteCollection $routes): void {
    // CORS Preflight & Public Endpoints
    $routes->options('(:any)', 'HealthController::preflight');
    $routes->get('health', 'HealthController::index');
    $routes->post('auth/register', 'AuthController::register');
    $routes->post('auth/login', 'AuthController::login');

    // Authenticated Endpoints (Semua Role: admin_gudang, kasir, supervisor)
    $routes->group('', ['filter' => ['cors', 'apilogger', 'auth']], static function (RouteCollection $routes): void {
        $routes->get('auth/me', 'AuthController::me');
        $routes->post('auth/logout', 'AuthController::logout');

        $routes->get('kategori', 'KategoriController::index');
        $routes->get('produk', 'ProdukController::index');
        $routes->get('produk/barcode/(:segment)', 'ProdukController::lookupBarcode/$1');
        $routes->get('produk/(:num)', 'ProdukController::show/$1');
        $routes->get('transaksi', 'TransaksiController::index');
        $routes->get('transaksi/(:num)', 'TransaksiController::show/$1');
        $routes->get('dashboard/summary', 'DashboardController::summary');
    });

    // Admin Gudang & Supervisor Only
    $routes->group('', ['filter' => ['cors', 'apilogger', 'auth', 'role:admin_gudang,supervisor']], static function (RouteCollection $routes): void {
        $routes->post('kategori', 'KategoriController::create');
        $routes->put('kategori/(:num)', 'KategoriController::update/$1');
        $routes->delete('kategori/(:num)', 'KategoriController::delete/$1');

        $routes->post('produk', 'ProdukController::create');
        $routes->put('produk/(:num)', 'ProdukController::update/$1');
        $routes->delete('produk/(:num)', 'ProdukController::delete/$1');

        $routes->get('stok/mutasi', 'StokController::index');
        $routes->post('stok/mutasi', 'StokController::create');

        $routes->get('logs/integration', 'LogController::integration');
    });

    // Kasir & Supervisor Only
    $routes->group('', ['filter' => ['cors', 'apilogger', 'auth', 'role:kasir,supervisor']], static function (RouteCollection $routes): void {
        $routes->post('transaksi', 'TransaksiController::checkout');
    });

    // Supervisor Only
    $routes->group('', ['filter' => ['cors', 'apilogger', 'auth', 'role:supervisor']], static function (RouteCollection $routes): void {
        $routes->post('transaksi/(:num)/void', 'TransaksiController::void/$1');
    });
});
