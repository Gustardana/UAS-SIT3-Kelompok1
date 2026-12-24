<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$page       = (int) ($meta['page'] ?? 1);
$totalPages = (int) ($meta['total_pages'] ?? 1);
$total      = (int) ($meta['total'] ?? count($mutations));
$fProduk    = (string) ($filters['produk_id'] ?? '');
$fTipe      = (string) ($filters['tipe'] ?? '');
$fFrom      = (string) ($filters['date_from'] ?? '');
$fTo        = (string) ($filters['date_to'] ?? '');
?>

<div class="row row-cards g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title mb-0">
          <i class="bi bi-plus-slash-minus me-1 text-primary"></i> Catat Restock / Adjustment
        </h3>
      </div>
      <div class="card-body">
        <form action="<?= esc(site_url('stok/store')) ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_to" value="/stok">

          <div class="mb-3">
            <label class="form-label" for="stok-produk-id">Produk</label>
            <select name="produk_id" id="stok-produk-id" class="form-select" required>
              <option value="">Pilih Produk...</option>
              <?php foreach ($products as $prod): ?>
                <?php $pid = (string) ($prod['id'] ?? ''); ?>
                <option value="<?= esc($pid) ?>" <?= $fProduk === $pid ? 'selected' : '' ?>>
                  <?= esc(($prod['kode_produk'] ?? '') . ' - ' . ($prod['nama_produk'] ?? '') . ' (Stok: ' . ($prod['stok'] ?? 0) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="stok-tipe">Tipe Mutasi</label>
            <select name="tipe" id="stok-tipe" class="form-select" required>
              <option value="IN">IN (Restock Masuk)</option>
              <option value="ADJUSTMENT">ADJUSTMENT (Koreksi +/-)</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="stok-qty">Qty Perubahan</label>
            <input type="number" name="qty_perubahan" id="stok-qty" class="form-control" placeholder="Positif untuk IN, +/- untuk ADJUSTMENT" required>
            <div class="form-hint">Contoh: <code>20</code> untuk restock masuk, <code>-3</code> untuk pengurangan stock opname.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="stok-ref">Kode Referensi (Opsional)</label>
            <input type="text" name="referensi_kode" id="stok-ref" class="form-control" maxlength="64" placeholder="Otomatis jika kosong">
          </div>

          <div class="mb-3">
            <label class="form-label" for="stok-ket">Keterangan</label>
            <textarea name="keterangan" id="stok-ket" class="form-control" rows="2" maxlength="255" placeholder="Catatan restock / alasan penyesuaian"></textarea>
          </div>

          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-check-lg me-1"></i> Simpan Mutasi Stok
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <form action="<?= esc(site_url('stok')) ?>" method="get" class="row g-2 w-100 align-items-end">
          <div class="col-md-4">
            <label class="form-label small mb-1">Produk</label>
            <select name="produk_id" class="form-select form-select-sm">
              <option value="">Semua Produk</option>
              <?php foreach ($products as $prod): ?>
                <?php $pid = (string) ($prod['id'] ?? ''); ?>
                <option value="<?= esc($pid) ?>" <?= $fProduk === $pid ? 'selected' : '' ?>>
                  <?= esc(($prod['kode_produk'] ?? '') . ' - ' . ($prod['nama_produk'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-1">Tipe</label>
            <select name="tipe" class="form-select form-select-sm">
              <option value="">Semua</option>
              <?php foreach (['IN', 'OUT', 'ADJUSTMENT', 'VOID_RETURN'] as $opt): ?>
                <option value="<?= esc($opt) ?>" <?= $fTipe === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-1">Dari</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($fFrom) ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-1">Sampai</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($fTo) ?>">
          </div>
          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Filter</button>
            <a href="<?= esc(site_url('stok')) ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Produk</th>
              <th>Tipe</th>
              <th class="text-end">Qty</th>
              <th class="text-center">Saldo</th>
              <th>Referensi &amp; Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($mutations === []): ?>
              <tr>
                <td colspan="6" class="text-center text-secondary py-5">Belum ada catatan kartu stok sesuai filter.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($mutations as $m): ?>
                <?php
                $tipe = (string) ($m['tipe'] ?? '');
                $qty  = (int) ($m['qty_perubahan'] ?? 0);
                $tCls = match ($tipe) {
                    'IN'          => 'badge-paid',
                    'OUT'         => 'badge-void',
                    'ADJUSTMENT'  => 'badge-low-stock',
                    'VOID_RETURN' => 'bg-blue-lt text-blue',
                    default       => 'bg-secondary-lt',
                };
                ?>
                <tr>
                  <td class="small text-secondary text-nowrap"><?= esc(format_tanggal_id($m['created_at'] ?? null)) ?></td>
                  <td>
                    <div class="fw-semibold small"><?= esc($m['nama_produk'] ?? '') ?></div>
                    <code class="small"><?= esc($m['kode_produk'] ?? '') ?></code>
                  </td>
                  <td><span class="badge <?= esc($tCls) ?>"><?= esc($tipe) ?></span></td>
                  <td class="text-end fw-bold <?= $qty >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= esc(($qty > 0 ? '+' : '') . (string) $qty) ?>
                  </td>
                  <td class="text-center small text-nowrap">
                    <?= esc((string) ($m['stok_sebelum'] ?? 0)) ?> &rarr; <strong><?= esc((string) ($m['stok_sesudah'] ?? 0)) ?></strong>
                  </td>
                  <td class="small">
                    <div><code><?= esc($m['referensi_kode'] ?? '-') ?></code> <span class="text-secondary">(<?= esc($m['user_nama'] ?? '-') ?>)</span></div>
                    <div class="text-secondary"><?= esc($m['keterangan'] ?? '') ?></div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="card-footer d-flex align-items-center justify-content-between">
          <div class="text-secondary small">
            Total <strong><?= esc((string) $total) ?></strong> mutasi (Halaman <?= esc((string) $page) ?> / <?= esc((string) $totalPages) ?>)
          </div>
          <ul class="pagination m-0">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= esc(site_url('stok?' . http_build_query([
                    'produk_id' => $fProduk,
                    'tipe'      => $fTipe,
                    'date_from' => $fFrom,
                    'date_to'   => $fTo,
                    'page'      => $p,
                ]))) ?>">
                  <?= esc((string) $p) ?>
                </a>
              </li>
            <?php endfor; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
