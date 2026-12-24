<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$role             = $currentUser['role'] ?? '';
$isAdminSup       = in_array($role, ['admin_gudang', 'supervisor'], true);
$isKasirSup       = in_array($role, ['kasir', 'supervisor'], true);
$apiOnline        = ! empty($apiHealth['online']);
$apiLatency       = (int) ($apiHealth['latency_ms'] ?? 0);
$apiDbStatus      = (string) ($apiHealth['database'] ?? 'unknown');
$lowStockProducts = (array) ($summary['low_stock_products'] ?? []);
$recentTrx        = (array) ($summary['recent_transactions'] ?? []);
?>

<div class="row row-deck row-cards mb-3">
  <div class="col-sm-6 col-lg-3">
    <div class="card card-sm">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <span class="bg-primary text-white avatar">
              <i class="bi bi-cash-stack fs-3"></i>
            </span>
          </div>
          <div class="col">
            <div class="text-secondary small text-uppercase fw-semibold">Omzet Hari Ini (PAID)</div>
            <div class="h2 mb-0 fw-bold">
              <?= $summary !== null ? esc(format_rupiah($summary['omzet_hari_ini'] ?? 0)) : '-' ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card card-sm">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <span class="bg-teal text-white avatar">
              <i class="bi bi-receipt-cutoff fs-3"></i>
            </span>
          </div>
          <div class="col">
            <div class="text-secondary small text-uppercase fw-semibold">Transaksi Hari Ini</div>
            <div class="h2 mb-0 fw-bold">
              <?= $summary !== null ? esc((string) ($summary['transaksi_hari_ini'] ?? 0)) . ' PAID' : '-' ?>
            </div>
            <?php if ($summary !== null && (int) ($summary['transaksi_void_hari_ini'] ?? 0) > 0): ?>
              <div class="small text-danger-accent">
                <?= esc((string) $summary['transaksi_void_hari_ini']) ?> VOID hari ini
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card card-sm">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <span class="bg-blue text-white avatar">
              <i class="bi bi-box-seam fs-3"></i>
            </span>
          </div>
          <div class="col">
            <div class="text-secondary small text-uppercase fw-semibold">Produk Aktif</div>
            <div class="h2 mb-0 fw-bold">
              <?= $summary !== null ? esc((string) ($summary['total_produk_aktif'] ?? 0)) . ' SKU' : '-' ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card card-sm">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <span class="bg-warning text-white avatar">
              <i class="bi bi-exclamation-triangle fs-3"></i>
            </span>
          </div>
          <div class="col">
            <div class="text-secondary small text-uppercase fw-semibold">Produk Stok Menipis</div>
            <div class="h2 mb-0 fw-bold text-warning-accent">
              <?= $summary !== null ? esc((string) ($summary['jumlah_low_stock'] ?? 0)) . ' Item' : '-' ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row row-cards">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <div>
          <h3 class="card-title mb-0">
            <i class="bi bi-exclamation-triangle-fill text-warning-accent me-1"></i>
            Peringatan Produk Stok Menipis
          </h3>
        </div>
        <?php if ($isAdminSup): ?>
          <a href="<?= esc(site_url('stok')) ?>" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Kelola Restock
          </a>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Nama Produk</th>
              <th>Kategori</th>
              <th class="text-center">Stok / Min</th>
              <?php if ($isAdminSup): ?>
                <th class="text-end">Aksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if ($summary === null): ?>
              <tr>
                <td colspan="<?= $isAdminSup ? 5 : 4 ?>" class="text-center text-secondary py-4">
                  Data stok tidak tersedia karena koneksi ke Server Gudang terganggu.
                </td>
              </tr>
            <?php elseif ($lowStockProducts === []): ?>
              <tr>
                <td colspan="<?= $isAdminSup ? 5 : 4 ?>" class="text-center text-success py-4">
                  <i class="bi bi-check-circle me-1"></i> Seluruh stok produk berada di atas batas minimum.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($lowStockProducts as $item): ?>
                <tr>
                  <td><code><?= esc($item['kode_produk'] ?? '') ?></code></td>
                  <td class="fw-semibold"><?= esc($item['nama_produk'] ?? '') ?></td>
                  <td class="text-secondary"><?= esc($item['nama_kategori'] ?? '-') ?></td>
                  <td class="text-center">
                    <span class="badge badge-low-stock">
                      <?= esc((string) ($item['stok'] ?? 0)) ?> / <?= esc((string) ($item['min_stok'] ?? 0)) ?>
                    </span>
                  </td>
                  <?php if ($isAdminSup): ?>
                    <td class="text-end">
                      <a href="<?= esc(site_url('stok?produk_id=' . (int) ($item['id'] ?? 0))) ?>" class="btn btn-sm btn-outline-primary">
                        Restock
                      </a>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">5 Transaksi Terbaru</h3>
        <a href="<?= esc(site_url('transaksi')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Waktu</th>
              <th>Kasir</th>
              <th class="text-end">Total</th>
              <th class="text-center">Status</th>
              <th class="text-end">Struk</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($recentTrx === []): ?>
              <tr>
                <td colspan="6" class="text-center text-secondary py-4">
                  Belum ada riwayat transaksi.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentTrx as $trx): ?>
                <tr>
                  <td><code><?= esc($trx['kode_transaksi'] ?? '') ?></code></td>
                  <td class="text-secondary small"><?= esc(format_tanggal_id($trx['tanggal'] ?? null)) ?></td>
                  <td><?= esc($trx['kasir_nama'] ?? '-') ?></td>
                  <td class="text-end fw-semibold"><?= esc(format_rupiah($trx['total_harga'] ?? 0)) ?></td>
                  <td class="text-center">
                    <span class="badge <?= ($trx['status'] ?? '') === 'VOID' ? 'badge-void' : 'badge-paid' ?>">
                      <?= esc($trx['status'] ?? '-') ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <a href="<?= esc(site_url('transaksi/struk/' . (int) ($trx['id'] ?? 0))) ?>" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-printer"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">Status Layanan Gudang</h3>
        <a href="<?= esc(site_url('dashboard')) ?>" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-arrow-clockwise me-1"></i> Cek Ulang
        </a>
      </div>
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3">
          <?php if ($apiOnline): ?>
            <span class="status-dot status-dot-animated bg-green"></span>
            <span class="fw-bold text-success">Terhubung ke Server Gudang</span>
          <?php else: ?>
            <span class="status-dot bg-red"></span>
            <span class="fw-bold text-danger">Server Gudang Tidak Terjangkau</span>
          <?php endif; ?>
        </div>

        <dl class="row mb-0 small">
          <dt class="col-5 text-secondary">Status Database</dt>
          <dd class="col-7">
            <span class="badge <?= $apiDbStatus === 'connected' ? 'badge-paid' : 'badge-void' ?>">
              <?= $apiDbStatus === 'connected' ? 'Tersambung' : 'Terputus' ?>
            </span>
          </dd>

          <dt class="col-5 text-secondary">Waktu Respons</dt>
          <dd class="col-7 fw-semibold"><?= esc((string) $apiLatency) ?> ms</dd>

          <dt class="col-5 text-secondary">Tanggal</dt>
          <dd class="col-7"><?= esc(date('d/m/Y')) ?></dd>

          <dt class="col-5 text-secondary">Peran Aktif</dt>
          <dd class="col-7">
            <span class="badge <?= esc(role_badge_class($role)) ?>"><?= esc(role_label($role)) ?></span>
          </dd>
        </dl>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">
        <h3 class="card-title mb-0">Pintasan Cepat</h3>
      </div>
      <div class="list-group list-group-flush">
        <?php if ($isKasirSup): ?>
          <a href="<?= esc(site_url('pos')) ?>" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
            <span><i class="bi bi-cart-check me-2 text-primary"></i> Buka POS Kasir</span>
            <i class="bi bi-chevron-right text-secondary"></i>
          </a>
        <?php endif; ?>
        <?php if ($isAdminSup): ?>
          <a href="<?= esc(site_url('produk')) ?>" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
            <span><i class="bi bi-box-seam me-2 text-primary"></i> Kelola Master Produk</span>
            <i class="bi bi-chevron-right text-secondary"></i>
          </a>
          <a href="<?= esc(site_url('logs')) ?>" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
            <span><i class="bi bi-activity me-2 text-primary"></i> Pantau Log Integrasi</span>
            <i class="bi bi-chevron-right text-secondary"></i>
          </a>
        <?php endif; ?>
        <a href="<?= esc(site_url('transaksi')) ?>" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
          <span><i class="bi bi-receipt me-2 text-primary"></i> Riwayat Transaksi</span>
          <i class="bi bi-chevron-right text-secondary"></i>
        </a>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
