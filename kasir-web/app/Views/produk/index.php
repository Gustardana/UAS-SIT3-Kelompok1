<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$page       = (int) ($meta['page'] ?? 1);
$totalPages = (int) ($meta['total_pages'] ?? 1);
$total      = (int) ($meta['total'] ?? count($products));
$fSearch    = (string) ($filters['search'] ?? '');
$fKat       = (string) ($filters['kategori_id'] ?? '');
$fLow       = (string) ($filters['low_stock'] ?? '');
?>

<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form action="<?= esc(site_url('produk')) ?>" method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <div class="input-icon">
        <span class="input-icon-addon"><i class="bi bi-search"></i></span>
        <input type="text" name="search" class="form-control" placeholder="Cari SKU / nama produk..." value="<?= esc($fSearch) ?>">
      </div>

      <select name="kategori_id" class="form-select" style="width:auto;" aria-label="Filter kategori">
        <option value="">Semua Kategori</option>
        <?php foreach ($categories as $kat): ?>
          <option value="<?= esc((string) ($kat['id'] ?? '')) ?>" <?= $fKat === (string) ($kat['id'] ?? '') ? 'selected' : '' ?>>
            <?= esc($kat['nama_kategori'] ?? '') ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label class="form-check form-check-inline mb-0 ms-1">
        <input type="checkbox" name="low_stock" value="1" class="form-check-input" <?= $fLow === '1' ? 'checked' : '' ?>>
        <span class="form-check-label small fw-semibold">Stok Menipis</span>
      </label>

      <button type="submit" class="btn btn-outline-primary">Filter</button>
      <?php if ($fSearch !== '' || $fKat !== '' || $fLow === '1'): ?>
        <a href="<?= esc(site_url('produk')) ?>" class="btn btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <div class="d-flex gap-2">
      <a href="<?= esc(site_url('stok')) ?>" class="btn btn-outline-primary">
        <i class="bi bi-arrow-left-right me-1"></i> Kartu Stok
      </a>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-tambah-produk">
        <i class="bi bi-plus-lg me-1"></i> Tambah Produk
      </button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr>
          <th>SKU</th>
          <th>Nama Produk</th>
          <th>Kategori</th>
          <th class="text-end">Harga Beli</th>
          <th class="text-end">Harga Jual</th>
          <th class="text-center">Stok / Min</th>
          <th class="text-center">Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($products === []): ?>
          <tr>
            <td colspan="8" class="text-center text-secondary py-5">
              Belum ada data produk sesuai filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($products as $prod): ?>
            <?php
            $pid      = (int) ($prod['id'] ?? 0);
            $stok     = (int) ($prod['stok'] ?? 0);
            $minStok  = (int) ($prod['min_stok'] ?? 0);
            $isOut    = $stok <= 0;
            $isLow    = $stok > 0 && $stok <= $minStok;
            $stokCls  = $isOut ? 'badge-stock-empty' : ($isLow ? 'badge-low-stock' : 'badge-stock-ok');
            $isActive = (int) ($prod['is_active'] ?? 1) === 1;
            ?>
            <tr>
              <td><code><?= esc($prod['kode_produk'] ?? '') ?></code></td>
              <td class="fw-semibold">
                <a href="<?= esc(site_url('produk/' . $pid)) ?>" class="text-reset">
                  <?= esc($prod['nama_produk'] ?? '') ?>
                </a>
              </td>
              <td class="text-secondary"><?= esc($prod['nama_kategori'] ?? '-') ?></td>
              <td class="text-end text-secondary"><?= esc(format_rupiah($prod['harga_beli'] ?? 0)) ?></td>
              <td class="text-end fw-semibold"><?= esc(format_rupiah($prod['harga_jual'] ?? 0)) ?></td>
              <td class="text-center">
                <span class="badge <?= esc($stokCls) ?>">
                  <?= esc((string) $stok) ?> / <?= esc((string) $minStok) ?>
                </span>
              </td>
              <td class="text-center">
                <span class="badge <?= $isActive ? 'badge-paid' : 'bg-secondary-lt' ?>">
                  <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td class="text-end">
                <div class="btn-list justify-content-end flex-nowrap">
                  <a href="<?= esc(site_url('produk/' . $pid)) ?>" class="btn btn-sm btn-outline-secondary" title="Detail & 10 Mutasi">
                    <i class="bi bi-clock-history"></i>
                  </a>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-success btn-restock-produk"
                    title="Restock / Adjustment"
                    data-id="<?= esc((string) $pid) ?>"
                    data-label="<?= esc(($prod['kode_produk'] ?? '') . ' - ' . ($prod['nama_produk'] ?? '') . ' (Stok: ' . $stok . ')') ?>"
                    data-bs-toggle="modal"
                    data-bs-target="#modal-restock-produk"
                  >
                    <i class="bi bi-plus-slash-minus"></i>
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary btn-edit-produk"
                    title="Ubah Produk"
                    data-id="<?= esc((string) $pid) ?>"
                    data-kategori="<?= esc((string) ($prod['kategori_id'] ?? '')) ?>"
                    data-kode="<?= esc($prod['kode_produk'] ?? '') ?>"
                    data-nama="<?= esc($prod['nama_produk'] ?? '') ?>"
                    data-beli="<?= esc((string) ($prod['harga_beli'] ?? 0)) ?>"
                    data-jual="<?= esc((string) ($prod['harga_jual'] ?? 0)) ?>"
                    data-min="<?= esc((string) $minStok) ?>"
                    data-active="<?= esc((string) ($prod['is_active'] ?? 1)) ?>"
                    data-bs-toggle="modal"
                    data-bs-target="#modal-edit-produk"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form action="<?= esc(site_url('produk/delete/' . $pid)) ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-produk" data-nama="<?= esc($prod['nama_produk'] ?? '') ?>" title="Soft Delete">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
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
        Menampilkan halaman <strong><?= esc((string) $page) ?></strong> dari <strong><?= esc((string) $totalPages) ?></strong> (Total <?= esc((string) $total) ?> produk)
      </div>
      <ul class="pagination m-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= esc(site_url('produk?' . http_build_query([
                'search'      => $fSearch,
                'kategori_id' => $fKat,
                'low_stock'   => $fLow,
                'page'        => $p,
            ]))) ?>">
              <?= esc((string) $p) ?>
            </a>
          </li>
        <?php endfor; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Produk -->
<div class="modal modal-blur fade" id="modal-tambah-produk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form action="<?= esc(site_url('produk/store')) ?>" method="post" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title">Tambah Produk Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label" for="add-kode-prd">Kode SKU / Barcode</label>
            <div class="input-group">
              <input type="text" id="add-kode-prd" name="kode_produk" class="form-control" maxlength="50" placeholder="PRD-016 atau Barcode" required>
              <button type="button" id="btn-lookup-barcode" class="btn btn-outline-primary" title="Cari info produk dari Open Food Facts">
                <i class="bi bi-search"></i>
              </button>
              <button type="button" id="btn-toggle-produk-scanner" class="btn btn-outline-secondary" title="Scan barcode via kamera">
                <i class="bi bi-upc-scan"></i>
              </button>
            </div>
          </div>
          <div class="col-md-7">
            <label class="form-label" for="add-nama-prd">Nama Produk</label>
            <input type="text" id="add-nama-prd" name="nama_produk" class="form-control" maxlength="200" placeholder="Otomatis terisi saat barcode ditemukan" required>
          </div>

          <div class="col-12 d-none" id="barcode-lookup-feedback"></div>

          <div class="col-12 d-none" id="produk-scanner-box">
            <div class="border rounded p-3 bg-light">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="fw-semibold small">
                  <i class="bi bi-upc-scan me-1 text-primary"></i> Scanner Barcode (Kamera Laptop / Scanner HP USB)
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <button type="button" id="btn-start-produk-cam" class="btn btn-sm btn-primary">
                    <i class="bi bi-camera-video me-1"></i> Kamera Laptop
                  </button>
                  <button type="button" id="btn-stop-produk-cam" class="btn btn-sm btn-outline-danger d-none">
                    <i class="bi bi-stop-circle me-1"></i> Stop Kamera
                  </button>
                  <button type="button" id="btn-pair-produk-hp" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-phone me-1"></i> Scanner HP (USB)
                  </button>
                  <label class="btn btn-sm btn-outline-secondary mb-0">
                    <i class="bi bi-image me-1"></i> Dari Foto
                    <input type="file" id="produk-barcode-file" accept="image/*" capture="environment" class="d-none">
                  </label>
                </div>
              </div>
              <div id="produk-hp-pair-box" class="alert alert-success py-2 px-3 small mb-2 d-none">
                <div class="d-flex justify-content-between align-items-center">
                  <span>Buka di Chrome HP (USB): <code id="produk-hp-url">http://localhost:8081/scanner</code> | Kode Pairing: <strong id="produk-hp-pin" class="font-monospace">------</strong></span>
                  <span id="produk-hp-conn" class="badge bg-warning-lt text-warning">Menunggu HP...</span>
                </div>
              </div>
              <div id="produk-qr-reader" class="bg-white rounded border" style="min-height: 120px;"></div>
              <div id="produk-scanner-status" class="small text-secondary mt-2">
                Gunakan <strong>Kamera Laptop</strong> atau klik <strong>Scanner HP (USB)</strong> agar scan dari HP otomatis mengisi kode &amp; nama produk.
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-kat-prd">Kategori</label>
            <select id="add-kat-prd" name="kategori_id" class="form-select" required>
              <option value="">Pilih Kategori...</option>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= esc((string) ($kat['id'] ?? '')) ?>"><?= esc($kat['nama_kategori'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="add-stok-prd">Stok Awal</label>
            <input type="number" id="add-stok-prd" name="stok" class="form-control" min="0" value="0" required>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="add-min-prd">Batas Min. Stok</label>
            <input type="number" id="add-min-prd" name="min_stok" class="form-control" min="0" value="5" required>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="add-beli-prd">Harga Beli (Rp)</label>
            <input type="number" id="add-beli-prd" name="harga_beli" class="form-control" min="0" required>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="add-jual-prd">Harga Jual (Rp)</label>
            <input type="number" id="add-jual-prd" name="harga_jual" class="form-control" min="0" required>
          </div>
          <div class="col-md-2">
            <label class="form-label" for="add-active-prd">Status</label>
            <select id="add-active-prd" name="is_active" class="form-select">
              <option value="1" selected>Aktif</option>
              <option value="0">Nonaktif</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Produk</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Produk -->
<div class="modal modal-blur fade" id="modal-edit-produk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form action="#" method="post" id="form-edit-produk" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title">Ubah Informasi Produk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="edit-kode-prd">Kode SKU</label>
            <input type="text" id="edit-kode-prd" name="kode_produk" class="form-control" maxlength="50" required>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="edit-nama-prd">Nama Produk</label>
            <input type="text" id="edit-nama-prd" name="nama_produk" class="form-control" maxlength="200" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-kat-prd">Kategori</label>
            <select id="edit-kat-prd" name="kategori_id" class="form-select" required>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= esc((string) ($kat['id'] ?? '')) ?>"><?= esc($kat['nama_kategori'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="edit-min-prd">Batas Min. Stok</label>
            <input type="number" id="edit-min-prd" name="min_stok" class="form-control" min="0" required>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="edit-active-prd">Status</label>
            <select id="edit-active-prd" name="is_active" class="form-select">
              <option value="1">Aktif</option>
              <option value="0">Nonaktif</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-beli-prd">Harga Beli (Rp)</label>
            <input type="number" id="edit-beli-prd" name="harga_beli" class="form-control" min="0" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-jual-prd">Harga Jual (Rp)</label>
            <input type="number" id="edit-jual-prd" name="harga_jual" class="form-control" min="0" required>
          </div>
          <div class="col-12 small text-secondary">
            Catatan: Untuk mengubah jumlah stok, gunakan fitur <strong>Restock / Adjustment</strong> agar tercatat pada Kartu Stok.
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Restock / Adjustment Cepat -->
<div class="modal modal-blur fade" id="modal-restock-produk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="<?= esc(site_url('stok/store')) ?>" method="post" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect_to" value="/produk">
      <input type="hidden" name="produk_id" id="restock-produk-id" value="">
      <div class="modal-header">
        <h5 class="modal-title">Restock / Adjustment Stok</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Produk Terpilih</label>
          <input type="text" id="restock-produk-label" class="form-control bg-light" readonly>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label" for="restock-tipe">Tipe Mutasi</label>
            <select id="restock-tipe" name="tipe" class="form-select" required>
              <option value="IN">IN (Restock Masuk)</option>
              <option value="ADJUSTMENT">ADJUSTMENT (Koreksi +/-)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="restock-qty">Qty Perubahan</label>
            <input type="number" id="restock-qty" name="qty_perubahan" class="form-control" placeholder="Contoh: 10 atau -2" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="restock-ref">Kode Referensi (Opsional)</label>
          <input type="text" id="restock-ref" name="referensi_kode" class="form-control" maxlength="64" placeholder="Otomatis jika dikosongkan">
        </div>
        <div class="mb-0">
          <label class="form-label" for="restock-ket">Keterangan</label>
          <input type="text" id="restock-ket" name="keterangan" class="form-control" maxlength="255" placeholder="Contoh: Restock supplier">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Mutasi Stok</button>
      </div>
    </form>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(ui_asset_url('html5_qrcode_js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const editForm   = document.getElementById('form-edit-produk');
  const baseUpdUrl = '<?= esc(site_url('produk/update')) ?>';
  const lookupBase = '<?= esc(site_url('produk/barcode')) ?>';

  document.querySelectorAll('.btn-edit-produk').forEach(function (btn) {
    btn.addEventListener('click', function () {
      editForm.action = baseUpdUrl + '/' + btn.dataset.id;
      document.getElementById('edit-kode-prd').value   = btn.dataset.kode || '';
      document.getElementById('edit-nama-prd').value   = btn.dataset.nama || '';
      document.getElementById('edit-kat-prd').value    = btn.dataset.kategori || '';
      document.getElementById('edit-beli-prd').value   = btn.dataset.beli || '0';
      document.getElementById('edit-jual-prd').value   = btn.dataset.jual || '0';
      document.getElementById('edit-min-prd').value    = btn.dataset.min || '5';
      document.getElementById('edit-active-prd').value = btn.dataset.active || '1';
    });
  });

  document.querySelectorAll('.btn-restock-produk').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('restock-produk-id').value    = btn.dataset.id || '';
      document.getElementById('restock-produk-label').value = btn.dataset.label || '';
      document.getElementById('restock-qty').value          = '';
    });
  });

  document.querySelectorAll('.btn-delete-produk').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const form = btn.closest('form');
      const nama = btn.dataset.nama || 'produk ini';
      Swal.fire({
        title: 'Hapus Produk (Soft Delete)?',
        text: 'Produk "' + nama + '" akan disembunyikan dari POS, namun riwayat transaksi lama tetap aman.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Hapus Produk',
        cancelButtonText: 'Batal'
      }).then(function (res) {
        if (res.isConfirmed && form) form.submit();
      });
    });
  });

  // Barcode Lookup (Open Food Facts) & Scanner Kamera pada Modal Tambah Produk
  const addModalEl    = document.getElementById('modal-tambah-produk');
  const kodeInput     = document.getElementById('add-kode-prd');
  const namaInput     = document.getElementById('add-nama-prd');
  const lookupBtn     = document.getElementById('btn-lookup-barcode');
  const feedbackEl    = document.getElementById('barcode-lookup-feedback');
  const toggleScanBtn = document.getElementById('btn-toggle-produk-scanner');
  const scannerBox    = document.getElementById('produk-scanner-box');
  const startCamBtn   = document.getElementById('btn-start-produk-cam');
  const stopCamBtn    = document.getElementById('btn-stop-produk-cam');
  const fileScanInput = document.getElementById('produk-barcode-file');
  const scannerStatus = document.getElementById('produk-scanner-status');

  let produkScanner   = null;
  let produkCamActive = false;

  function showFeedback(type, text) {
    if (!feedbackEl) return;
    feedbackEl.className = 'col-12 alert alert-' + type + ' py-2 px-3 mb-0 small';
    feedbackEl.textContent = text;
  }

  async function stopProdukCamera() {
    if (produkScanner && produkCamActive) {
      try {
        await produkScanner.stop();
      } catch (e) {
        // Abaikan bila sudah berhenti
      }
      produkCamActive = false;
    }
    if (startCamBtn) startCamBtn.classList.remove('d-none');
    if (stopCamBtn) stopCamBtn.classList.add('d-none');
  }

  async function lookupBarcode(code) {
    const clean = (code || '').trim();
    if (clean.length < 4) {
      showFeedback('warning', 'Masukkan minimal 4 karakter kode barcode/SKU untuk pencarian.');
      return;
    }

    if (lookupBtn) {
      lookupBtn.disabled = true;
      lookupBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    }
    showFeedback('info', 'Mencari data barcode "' + clean + '"...');

    try {
      const resp = await fetch(lookupBase + '/' + encodeURIComponent(clean), {
        headers: { 'Accept': 'application/json' }
      });
      const json = await resp.json();

      if (resp.status === 401 || json.require_relogin) {
        window.location.href = '<?= esc(site_url('login')) ?>';
        return;
      }

      if (!json.ok) {
        showFeedback('danger', json.message || 'Gagal memeriksa barcode.');
        return;
      }

      const data = json.data || {};
      if (data.local_exists && data.local_product) {
        showFeedback(
          'warning',
          'Kode ' + data.barcode + ' sudah terdaftar di gudang sebagai "' + data.local_product.nama_produk + '" (stok: ' + data.local_product.stok + ').'
        );
        return;
      }

      if (data.external && data.external.found && data.external.product) {
        const ext = data.external.product;
        if (namaInput && ext.nama_produk) {
          namaInput.value = ext.nama_produk;
        }
        const extra = ext.kategori_saran ? ' | Saran kategori: ' + ext.kategori_saran : '';
        showFeedback('success', 'Ditemukan via Open Food Facts: "' + ext.nama_produk + '"' + extra + '.');
      } else if (data.external && data.external.offline) {
        showFeedback('warning', json.message || 'Layanan Open Food Facts sedang offline. Silakan isi nama produk manual.');
      } else {
        showFeedback('secondary', json.message || 'Barcode belum ditemukan di Open Food Facts. Silakan isi nama produk secara manual.');
      }
    } catch (err) {
      showFeedback('danger', 'Tidak dapat menghubungi server untuk mencari barcode.');
    } finally {
      if (lookupBtn) {
        lookupBtn.disabled = false;
        lookupBtn.innerHTML = '<i class="bi bi-search"></i>';
      }
    }
  }

  if (lookupBtn && kodeInput) {
    lookupBtn.addEventListener('click', function () {
      lookupBarcode(kodeInput.value);
    });
    kodeInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        lookupBarcode(kodeInput.value);
      }
    });
  }

  if (toggleScanBtn && scannerBox) {
    toggleScanBtn.addEventListener('click', function () {
      const opening = scannerBox.classList.contains('d-none');
      scannerBox.classList.toggle('d-none');
      if (!opening) {
        stopProdukCamera();
      }
    });
  }

  if (startCamBtn) {
    startCamBtn.addEventListener('click', async function () {
      if (typeof Html5Qrcode === 'undefined') {
        scannerStatus.textContent = 'Library scanner tidak termuat.';
        return;
      }
      if (!produkScanner) {
        produkScanner = new Html5Qrcode('produk-qr-reader');
      }
      scannerStatus.textContent = 'Mengaktifkan kamera...';
      try {
        await produkScanner.start(
          { facingMode: 'environment' },
          { fps: 10, qrbox: { width: 240, height: 120 } },
          async function (decodedText) {
            const code = decodedText.trim();
            kodeInput.value = code;
            scannerStatus.textContent = 'Barcode terbaca: ' + code;
            await stopProdukCamera();
            scannerBox.classList.add('d-none');
            lookupBarcode(code);
          },
          function () {}
        );
        produkCamActive = true;
        startCamBtn.classList.add('d-none');
        stopCamBtn.classList.remove('d-none');
        scannerStatus.textContent = 'Arahkan barcode kemasan ke kotak kamera.';
      } catch (err) {
        scannerStatus.textContent = 'Kamera live tidak dapat dibuka (bila memakai HP lewat HTTP LAN, gunakan tombol "Foto Kamera HP").';
      }
    });
  }

  if (stopCamBtn) {
    stopCamBtn.addEventListener('click', function () {
      stopProdukCamera();
      scannerStatus.textContent = 'Kamera dihentikan.';
    });
  }

  if (fileScanInput) {
    fileScanInput.addEventListener('change', async function () {
      const file = fileScanInput.files && fileScanInput.files[0];
      if (!file || typeof Html5Qrcode === 'undefined') return;
      await stopProdukCamera();
      if (!produkScanner) {
        produkScanner = new Html5Qrcode('produk-qr-reader');
      }
      scannerStatus.textContent = 'Membaca barcode dari foto...';
      try {
        const decodedText = await produkScanner.scanFile(file, false);
        const code = decodedText.trim();
        kodeInput.value = code;
        scannerStatus.textContent = 'Barcode terbaca dari foto: ' + code;
        scannerBox.classList.add('d-none');
        lookupBarcode(code);
      } catch (err) {
        scannerStatus.textContent = 'Barcode tidak terbaca pada foto. Pastikan foto tajam, terang, dan barcode tidak terpotong.';
      } finally {
        fileScanInput.value = '';
      }
    });
  }

  // Remote Scanner HP (USB) untuk Modal Tambah Produk
  const csrfToken      = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const pairProdukBtn  = document.getElementById('btn-pair-produk-hp');
  const produkHpBox    = document.getElementById('produk-hp-pair-box');
  const produkHpUrl    = document.getElementById('produk-hp-url');
  const produkHpPin    = document.getElementById('produk-hp-pin');
  const produkHpConn   = document.getElementById('produk-hp-conn');
  const pairEndpoint   = '<?= esc(site_url('scanner/pair')) ?>';
  const pollEndpoint   = '<?= esc(site_url('scanner/poll')) ?>';

  let produkHpTimer  = null;
  let produkHpActive = false;
  let produkHpSeq    = 0;

  function stopProdukHpPolling() {
    produkHpActive = false;
    if (produkHpTimer) {
      clearTimeout(produkHpTimer);
      produkHpTimer = null;
    }
  }

  async function runProdukHpPoll() {
    if (!produkHpActive) return;
    try {
      const resp = await fetch(pollEndpoint + '?after=' + produkHpSeq, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      });
      if (resp.ok) {
        const json = await resp.json();
        if (json && json.ok) {
          if (produkHpConn) {
            if (json.connected) {
              produkHpConn.className = 'badge bg-success text-white';
              produkHpConn.textContent = 'HP Terhubung';
            } else {
              produkHpConn.className = 'badge bg-warning-lt text-warning';
              produkHpConn.textContent = 'Menunggu HP...';
            }
          }

          if (Array.isArray(json.events) && json.events.length > 0) {
            const latest = json.events[json.events.length - 1];
            const seq = parseInt(latest.seq || '0', 10);
            if (seq > produkHpSeq) {
              produkHpSeq = seq;
              const code = (latest.code || '').trim();
              if (code !== '') {
                kodeInput.value = code;
                scannerStatus.textContent = 'Barcode diterima dari HP: ' + code;
                lookupBarcode(code);
              }
            }
          }
        }
      }
    } catch (e) {}

    if (produkHpActive) {
      produkHpTimer = setTimeout(runProdukHpPoll, 1000);
    }
  }

  function startProdukHpPolling() {
    stopProdukHpPolling();
    produkHpActive = true;
    produkHpTimer = setTimeout(runProdukHpPoll, 1000);
  }

  if (pairProdukBtn) {
    pairProdukBtn.addEventListener('click', async function () {
      pairProdukBtn.disabled = true;
      try {
        const resp = await fetch(pairEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: '{}'
        });
        const json = await resp.json();
        if (json.ok && json.pin) {
          produkHpSeq = parseInt(json.latest_seq || '0', 10);
          if (produkHpPin) produkHpPin.textContent = json.pin.slice(0, 3) + ' ' + json.pin.slice(3);
          if (produkHpUrl && json.scanner_url) produkHpUrl.textContent = json.scanner_url;
          if (produkHpBox) produkHpBox.classList.remove('d-none');
          startProdukHpPolling();
        }
      } catch (e) {
        scannerStatus.textContent = 'Gagal mengaktifkan kode pairing scanner HP.';
      } finally {
        pairProdukBtn.disabled = false;
      }
    });
  }

  if (addModalEl) {
    addModalEl.addEventListener('hidden.bs.modal', function () {
      stopProdukCamera();
      stopProdukHpPolling();
      if (scannerBox) scannerBox.classList.add('d-none');
    });
  }
});
</script>
<?= $this->endSection() ?>
