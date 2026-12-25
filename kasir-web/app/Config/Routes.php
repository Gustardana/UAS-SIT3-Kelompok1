<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'DashboardController::index', ['filter' => 'webauth']);

// Autentikasi Publik
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->post('logout', 'AuthController::logout', ['filter' => 'webauth']);

// Remote Live Scanner HP (pairing via 6-digit PIN + CSRF)
$routes->get('scanner', 'ScannerController::index');
$routes->get('scanner/csrf', 'ScannerController::csrf');
$routes->post('scanner/verify', 'ScannerController::verify');
$routes->post('scanner/push', 'ScannerController::push');
$routes->post('scanner/heartbeat', 'ScannerController::heartbeat');

// Halaman Terautentikasi (Semua Role)
$routes->group('', ['filter' => 'webauth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->post('scanner/pair', 'ScannerController::pair');
    $routes->get('scanner/poll', 'ScannerController::poll');
    $routes->get('produk/barcode/(:segment)', 'ProdukController::lookupBarcode/$1');
    $routes->get('transaksi', 'TransaksiController::index');
    $routes->get('transaksi/struk/(:num)', 'TransaksiController::struk/$1');
});

// POS Kasir (Khusus kasir & supervisor)
$routes->group('', ['filter' => ['webauth', 'webrole:kasir,supervisor']], static function (RouteCollection $routes): void {
    $routes->get('pos', 'PosController::index');
    $routes->post('pos/checkout', 'PosController::checkout');
});

// Inventaris & Monitor Log (Khusus admin_gudang & supervisor)
$routes->group('', ['filter' => ['webauth', 'webrole:admin_gudang,supervisor']], static function (RouteCollection $routes): void {
    $routes->get('kategori', 'KategoriController::index');
    $routes->post('kategori/store', 'KategoriController::store');
    $routes->post('kategori/update/(:num)', 'KategoriController::update/$1');
    $routes->post('kategori/delete/(:num)', 'KategoriController::delete/$1');

    $routes->get('produk', 'ProdukController::index');
    $routes->get('produk/(:num)', 'ProdukController::detail/$1');
    $routes->post('produk/store', 'ProdukController::store');
    $routes->post('produk/update/(:num)', 'ProdukController::update/$1');
    $routes->post('produk/delete/(:num)', 'ProdukController::delete/$1');

    $routes->get('stok', 'StokController::index');
    $routes->post('stok/store', 'StokController::store');

    $routes->get('logs', 'LogController::index');
});

// Void Transaksi (Khusus supervisor)
$routes->group('', ['filter' => ['webauth', 'webrole:supervisor']], static function (RouteCollection $routes): void {
    $routes->post('transaksi/(:num)/void', 'TransaksiController::void/$1');
});
