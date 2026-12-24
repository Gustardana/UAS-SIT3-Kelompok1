<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isSup      = ($currentUser['role'] ?? '') === 'supervisor';
$page       = (int) ($meta['page'] ?? 1);
$totalPages = (int) ($meta['total_pages'] ?? 1);
$total      = (int) ($meta['total'] ?? count($transactions));
$fFrom      = (string) ($filters['date_from'] ?? '');
$fTo        = (string) ($filters['date_to'] ?? '');
$fStatus    = (string) ($filters['status'] ?? '');
$fSearch    = (string) ($filters['search'] ?? '');
?>

<div class="card">
  <div class="card-header">
    <form action="<?= esc(site_url('transaksi')) ?>" method="get" class="row g-2 w-100 align-items-end">
      <div class="col-md-3">
        <label class="form-label small mb-1">Cari Kode Transaksi</label>
        <input type="text" name="search" class="form-control form-control-sm" placeholder="TRX-..." value="<?= esc($fSearch) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Dari Tanggal</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($fFrom) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Sampai Tanggal</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($fTo) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">Semua Status</option>
          <option value="PAID" <?= $fStatus === 'PAID' ? 'selected' : '' ?>>PAID</option>
          <option value="VOID" <?= $fStatus === 'VOID' ? 'selected' : '' ?>>VOID</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <a href="<?= esc(site_url('transaksi')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr>
          <th>Kode Transaksi</th>
          <th>Tanggal</th>
          <th>Kasir</th>
          <th class="text-center">Item</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th class="text-center">Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($transactions === []): ?>
          <tr>
            <td colspan="8" class="text-center text-secondary py-5">
              Belum ada riwayat transaksi sesuai filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($transactions as $trx): ?>
            <?php
            $tid    = (int) ($trx['id'] ?? 0);
            $isVoid = ($trx['status'] ?? '') === 'VOID';
            ?>
            <tr>
              <td><code><?= esc($trx['kode_transaksi'] ?? '') ?></code></td>
              <td class="small text-secondary"><?= esc(format_tanggal_id($trx['tanggal'] ?? null)) ?></td>
              <td><?= esc($trx['kasir_nama'] ?? '-') ?></td>
              <td class="text-center"><?= esc((string) ($trx['total_item'] ?? 0)) ?></td>
              <td><span class="badge bg-secondary-lt"><?= esc($trx['metode_bayar'] ?? '-') ?></span></td>
              <td class="text-end fw-semibold"><?= esc(format_rupiah($trx['total_harga'] ?? 0)) ?></td>
              <td class="text-center">
                <span class="badge <?= $isVoid ? 'badge-void' : 'badge-paid' ?>">
                  <?= esc($trx['status'] ?? '-') ?>
                </span>
              </td>
              <td class="text-end">
                <div class="btn-list justify-content-end flex-nowrap">
                  <a href="<?= esc(site_url('transaksi/struk/' . $tid)) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-printer me-1"></i> Struk
                  </a>

                  <?php if ($isSup && ! $isVoid): ?>
                    <form action="<?= esc(site_url('transaksi/' . $tid . '/void')) ?>" method="post" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="alasan" value="">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger btn-void-trx"
                        data-kode="<?= esc($trx['kode_transaksi'] ?? '') ?>"
                      >
                        <i class="bi bi-x-octagon me-1"></i> Void
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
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
        Total <strong><?= esc((string) $total) ?></strong> transaksi (Halaman <?= esc((string) $page) ?> / <?= esc((string) $totalPages) ?>)
      </div>
      <ul class="pagination m-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= esc(site_url('transaksi?' . http_build_query([
                'date_from' => $fFrom,
                'date_to'   => $fTo,
                'status'    => $fStatus,
                'search'    => $fSearch,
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($isSup): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.btn-void-trx').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const form   = btn.closest('form');
      const alasan = form ? form.querySelector('input[name="alasan"]') : null;
      const kode   = btn.dataset.kode || 'transaksi ini';

      Swal.fire({
        title: 'Void Transaksi ' + kode + '?',
        text: 'Status transaksi berubah menjadi VOID dan seluruh stok produk akan dikembalikan otomatis.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Alasan pembatalan (opsional)',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Batalkan (VOID)',
        cancelButtonText: 'Batal'
      }).then(function (result) {
        if (result.isConfirmed && form) {
          if (alasan) alasan.value = result.value || '';
          form.submit();
        }
      });
    });
  });
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
