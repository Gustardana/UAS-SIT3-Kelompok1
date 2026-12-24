<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$trx     = (array) ($transaksi ?? []);
$items   = (array) ($trx['items'] ?? []);
$isVoid  = ($trx['status'] ?? '') === 'VOID';
$role    = $currentUser['role'] ?? '';
$isSup   = $role === 'supervisor';
$isKasir = in_array($role, ['kasir', 'supervisor'], true);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
  <div class="d-flex gap-2">
    <?php if ($isKasir): ?>
      <a href="<?= esc(site_url('pos')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke POS
      </a>
    <?php endif; ?>
    <a href="<?= esc(site_url('transaksi')) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-receipt me-1"></i> Riwayat Transaksi
    </a>
  </div>

  <?php if ($trx !== []): ?>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak Struk (80mm)
      </button>

      <?php if ($isSup && ! $isVoid): ?>
        <form action="<?= esc(site_url('transaksi/' . (int) ($trx['id'] ?? 0) . '/void')) ?>" method="post" id="void-struk-form" class="m-0">
          <?= csrf_field() ?>
          <input type="hidden" name="alasan" id="void-alasan-input" value="">
          <button type="button" id="void-struk-btn" class="btn btn-danger">
            <i class="bi bi-x-octagon me-1"></i> Void Transaksi
          </button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php if ($trx === []): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="bi bi-receipt fs-1 text-secondary d-block mb-2"></i>
      <h3>Data transaksi tidak ditemukan</h3>
      <p class="text-secondary">Periksa koneksi Server Gudang atau ID transaksi yang diminta.</p>
    </div>
  </div>
<?php else: ?>
  <div class="struk-paper shadow-sm">
    <div class="text-center">
      <div class="fw-bold fs-5">TOKO SINAR NIAGA</div>
      <div>Struk Pembelian</div>
      <div><?= esc(format_tanggal_id($trx['tanggal'] ?? null)) ?></div>
    </div>

    <div class="struk-divider"></div>

    <div>No   : <strong><?= esc($trx['kode_transaksi'] ?? '-') ?></strong></div>
    <div>Kasir: <?= esc($trx['kasir_nama'] ?? '-') ?></div>
    <div>Bayar: <?= esc($trx['metode_bayar'] ?? '-') ?></div>
    <div>Status: <strong><?= esc($trx['status'] ?? '-') ?></strong></div>

    <?php if ($isVoid): ?>
      <div class="struk-void-stamp">*** TRANSAKSI VOID ***</div>
    <?php endif; ?>

    <div class="struk-divider"></div>

    <?php foreach ($items as $item): ?>
      <div class="mb-1">
        <div class="fw-bold"><?= esc($item['nama_produk_snapshot'] ?? '') ?></div>
        <div class="d-flex justify-content-between">
          <span><?= esc((string) ($item['qty'] ?? 0)) ?> x <?= esc(format_rupiah($item['harga_satuan'] ?? 0)) ?></span>
          <span><?= esc(format_rupiah($item['subtotal'] ?? 0)) ?></span>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="struk-divider"></div>

    <div class="d-flex justify-content-between">
      <span>TOTAL ITEM</span>
      <span><?= esc((string) ($trx['total_item'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between fw-bold">
      <span>TOTAL</span>
      <span><?= esc(format_rupiah($trx['total_harga'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>BAYAR (<?= esc($trx['metode_bayar'] ?? '') ?>)</span>
      <span><?= esc(format_rupiah($trx['bayar'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>KEMBALIAN</span>
      <span><?= esc(format_rupiah($trx['kembalian'] ?? 0)) ?></span>
    </div>

    <div class="struk-divider"></div>
    <div class="text-center">
      <div>Terima kasih atas kunjungan Anda</div>
      <div class="small">Simpan struk ini sebagai bukti pembayaran</div>
    </div>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($isSup && ! $isVoid && $trx !== []): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const voidBtn = document.getElementById('void-struk-btn');
  const form    = document.getElementById('void-struk-form');
  const alasan  = document.getElementById('void-alasan-input');

  if (voidBtn && form) {
    voidBtn.addEventListener('click', function () {
      Swal.fire({
        title: 'Batalkan Transaksi (VOID)?',
        text: 'Status transaksi akan diubah menjadi VOID dan seluruh stok produk akan dikembalikan otomatis.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Alasan pembatalan (opsional)',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Void Transaksi',
        cancelButtonText: 'Batal'
      }).then(function (result) {
        if (result.isConfirmed) {
          alasan.value = result.value || '';
          form.submit();
        }
      });
    });
  }
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
