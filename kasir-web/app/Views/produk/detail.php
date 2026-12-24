<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$riwayat = (array) ($produk['riwayat_mutasi'] ?? []);
$stok    = (int) ($produk['stok'] ?? 0);
$minStok = (int) ($produk['min_stok'] ?? 0);
$stokCls = $stok <= 0 ? 'badge-stock-empty' : ($stok <= $minStok ? 'badge-low-stock' : 'badge-stock-ok');
?>

<div class="mb-3 d-flex justify-content-between align-items-center">
  <a href="<?= esc(site_url('produk')) ?>" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Master Produk
  </a>
  <?php if (! empty($produk)): ?>
    <a href="<?= esc(site_url('stok?produk_id=' . (int) ($produk['id'] ?? 0))) ?>" class="btn btn-primary">
      <i class="bi bi-plus-slash-minus me-1"></i> Restock / Adjustment Produk Ini
    </a>
  <?php endif; ?>
</div>

<?php if (empty($produk)): ?>
  <div class="card">
    <div class="card-body text-center py-5 text-secondary">
      Detail produk tidak dapat dimuat.
    </div>
  </div>
<?php else: ?>
  <div class="row row-cards">
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title mb-0">Informasi Produk</h3>
        </div>
        <div class="card-body">
          <div class="mb-2"><code><?= esc($produk['kode_produk'] ?? '') ?></code></div>
          <h2 class="h3 fw-bold mb-1"><?= esc($produk['nama_produk'] ?? '') ?></h2>
          <div class="text-secondary mb-3"><?= esc($produk['nama_kategori'] ?? '-') ?></div>

          <dl class="row mb-0 small">
            <dt class="col-5 text-secondary">Harga Beli</dt>
            <dd class="col-7"><?= esc(format_rupiah($produk['harga_beli'] ?? 0)) ?></dd>

            <dt class="col-5 text-secondary">Harga Jual</dt>
            <dd class="col-7 fw-bold text-primary"><?= esc(format_rupiah($produk['harga_jual'] ?? 0)) ?></dd>

            <dt class="col-5 text-secondary">Stok / Minimum</dt>
            <dd class="col-7">
              <span class="badge <?= esc($stokCls) ?>">
                <?= esc((string) $stok) ?> / <?= esc((string) $minStok) ?>
              </span>
            </dd>

            <dt class="col-5 text-secondary">Status Jual</dt>
            <dd class="col-7">
              <span class="badge <?= (int) ($produk['is_active'] ?? 1) === 1 ? 'badge-paid' : 'bg-secondary-lt' ?>">
                <?= (int) ($produk['is_active'] ?? 1) === 1 ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </dd>

            <dt class="col-5 text-secondary">Diperbarui</dt>
            <dd class="col-7"><?= esc(format_tanggal_id($produk['updated_at'] ?? null)) ?></dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title mb-0">10 Riwayat Mutasi Stok Terakhir</h3>
        </div>
        <div class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Tipe</th>
                <th class="text-end">Perubahan</th>
                <th class="text-center">Saldo</th>
                <th>Referensi</th>
                <th>Oleh</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($riwayat === []): ?>
                <tr>
                  <td colspan="6" class="text-center text-secondary py-4">Belum ada catatan mutasi stok.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($riwayat as $m): ?>
                  <?php
                  $tipe  = (string) ($m['tipe'] ?? '');
                  $qty   = (int) ($m['qty_perubahan'] ?? 0);
                  $tCls  = match ($tipe) {
                      'IN'          => 'badge-paid',
                      'OUT'         => 'badge-void',
                      'ADJUSTMENT'  => 'badge-low-stock',
                      'VOID_RETURN' => 'bg-blue-lt text-blue',
                      default       => 'bg-secondary-lt',
                  };
                  ?>
                  <tr>
                    <td class="small text-secondary"><?= esc(format_tanggal_id($m['created_at'] ?? null)) ?></td>
                    <td><span class="badge <?= esc($tCls) ?>"><?= esc($tipe) ?></span></td>
                    <td class="text-end fw-bold <?= $qty >= 0 ? 'text-success' : 'text-danger' ?>">
                      <?= esc(($qty > 0 ? '+' : '') . (string) $qty) ?>
                    </td>
                    <td class="text-center small">
                      <?= esc((string) ($m['stok_sebelum'] ?? 0)) ?> &rarr; <strong><?= esc((string) ($m['stok_sesudah'] ?? 0)) ?></strong>
                    </td>
                    <td class="small">
                      <code><?= esc($m['referensi_kode'] ?? '-') ?></code>
                      <div class="text-secondary"><?= esc($m['keterangan'] ?? '') ?></div>
                    </td>
                    <td class="small"><?= esc($m['user_nama'] ?? '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>
