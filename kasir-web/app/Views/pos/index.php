<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row row-cards g-3">
  <!-- KOLOM KIRI: KATALOG PRODUK (col-lg-7) -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">
        <div class="row g-2 w-100 align-items-center">
          <div class="col-md-5">
            <div class="input-icon">
              <span class="input-icon-addon"><i class="bi bi-search"></i></span>
              <input type="text" id="pos-search" class="form-control" placeholder="Cari / scan SKU lalu Enter...">
            </div>
          </div>
          <div class="col-md-4">
            <select id="pos-category-filter" class="form-select" aria-label="Filter kategori produk">
              <option value="">Semua Kategori</option>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= esc((string) ($kat['id'] ?? '')) ?>">
                  <?= esc($kat['nama_kategori'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <button type="button" id="btn-open-pos-scanner" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#modal-pos-scanner">
              <i class="bi bi-upc-scan me-1"></i> Scan Barcode
            </button>
          </div>
        </div>
      </div>

      <div class="card-body">
        <?php if ($products === []): ?>
          <div class="empty py-5">
            <div class="empty-icon"><i class="bi bi-box-seam fs-1 text-secondary"></i></div>
            <p class="empty-title">Belum ada produk aktif tersedia</p>
            <p class="empty-subtitle text-secondary">
              Pastikan Server Gudang aktif dan terdapat produk aktif di master data.
            </p>
          </div>
        <?php else: ?>
          <div class="row row-cards g-2" id="pos-product-grid">
            <?php foreach ($products as $prod): ?>
              <?php
              $pid       = (int) ($prod['id'] ?? 0);
              $stok      = (int) ($prod['stok'] ?? 0);
              $minStok   = (int) ($prod['min_stok'] ?? 0);
              $hargaJual = (int) ($prod['harga_jual'] ?? 0);
              $isOut     = $stok <= 0;
              $isLow     = $stok > 0 && $stok <= $minStok;
              $badgeCls  = $isOut ? 'badge-stock-empty' : ($isLow ? 'badge-low-stock' : 'badge-stock-ok');
              ?>
              <div
                class="col-sm-6 pos-product-item"
                data-kategori="<?= esc((string) ($prod['kategori_id'] ?? '')) ?>"
                data-search="<?= esc(strtolower(($prod['kode_produk'] ?? '') . ' ' . ($prod['nama_produk'] ?? ''))) ?>"
              >
                <div class="card pos-product-card h-100 <?= $isOut ? 'is-out-of-stock' : '' ?>">
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <code class="small"><?= esc($prod['kode_produk'] ?? '') ?></code>
                        <span class="badge <?= esc($badgeCls) ?>">
                          Stok: <?= esc((string) $stok) ?>
                        </span>
                      </div>
                      <div class="fw-semibold text-dark mb-1"><?= esc($prod['nama_produk'] ?? '') ?></div>
                      <div class="small text-secondary mb-2"><?= esc($prod['nama_kategori'] ?? '-') ?></div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                      <span class="fw-bold text-primary"><?= esc(format_rupiah($hargaJual)) ?></span>
                      <button
                        type="button"
                        class="btn btn-sm <?= $isOut ? 'btn-secondary' : 'btn-primary' ?> pos-add-btn"
                        data-id="<?= esc((string) $pid) ?>"
                        data-kode="<?= esc($prod['kode_produk'] ?? '') ?>"
                        data-nama="<?= esc($prod['nama_produk'] ?? '') ?>"
                        data-harga="<?= esc((string) $hargaJual) ?>"
                        data-stok="<?= esc((string) $stok) ?>"
                        <?= $isOut ? 'disabled' : '' ?>
                      >
                        <i class="bi bi-plus-lg me-1"></i><?= $isOut ? 'Habis' : 'Tambah' ?>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div id="pos-no-match" class="text-center text-secondary py-4 d-none">
            Tidak ada produk yang cocok dengan pencarian Anda.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- KOLOM KANAN: KERANJANG BELANJA STICKY (col-lg-5) -->
  <div class="col-lg-5">
    <div class="card pos-cart-sticky shadow-sm">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">
          <i class="bi bi-cart3 me-1 text-primary"></i> Keranjang Belanja
        </h3>
        <div class="d-flex align-items-center gap-2">
          <span id="pos-hp-live-badge" class="badge bg-green-lt text-green d-none" title="Scanner HP terhubung">
            <span class="status-dot status-dot-animated bg-green me-1"></span>Scanner HP: <span id="pos-hp-live-pin">------</span>
          </span>
          <button type="button" id="pos-clear-cart" class="btn btn-sm btn-outline-danger d-none">
            <i class="bi bi-trash me-1"></i> Kosongkan
          </button>
        </div>
      </div>

      <div class="card-body">
        <div id="pos-cart-empty" class="text-center text-secondary py-4">
          <i class="bi bi-bag fs-1 d-block mb-2 opacity-50"></i>
          <div>Keranjang masih kosong.</div>
          <div class="small">Pilih produk dari katalog di sebelah kiri.</div>
        </div>

        <div id="pos-cart-list" class="d-none"></div>

        <hr class="my-3">

        <form action="<?= esc(site_url('pos/checkout')) ?>" method="post" id="pos-checkout-form">
          <?= csrf_field() ?>
          <input type="hidden" name="items_json" id="pos-items-json" value="[]">
          <input type="hidden" name="idempotency_key" id="pos-idempotency-key" value="<?= esc($idempotencyKey ?? '') ?>">

          <div class="d-flex justify-content-between mb-1 small text-secondary">
            <span>Total Item</span>
            <strong id="pos-total-item">0</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold fs-4">Total Belanja</span>
            <span class="fw-bold fs-2 text-primary" id="pos-total-harga">Rp 0</span>
          </div>

          <div class="mb-3">
            <label class="form-label" for="pos-metode-bayar">Metode Pembayaran</label>
            <select name="metode_bayar" id="pos-metode-bayar" class="form-select">
              <option value="TUNAI" <?= ($oldMetodeBayar ?? 'TUNAI') === 'TUNAI' ? 'selected' : '' ?>>TUNAI</option>
              <option value="QRIS" <?= ($oldMetodeBayar ?? '') === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
              <option value="TRANSFER" <?= ($oldMetodeBayar ?? '') === 'TRANSFER' ? 'selected' : '' ?>>TRANSFER</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="pos-bayar">Nominal Bayar (Rp)</label>
            <input
              type="number"
              name="bayar"
              id="pos-bayar"
              class="form-control"
              min="0"
              step="500"
              placeholder="Masukkan nominal pembayaran"
              value="<?= esc($oldBayar ?? '') ?>"
              required
            >
          </div>

          <div class="d-flex justify-content-between align-items-center p-2 rounded bg-light border mb-3">
            <span class="small fw-semibold text-secondary">Kembalian</span>
            <span class="fw-bold fs-4" id="pos-kembalian">Rp 0</span>
          </div>

          <button type="submit" id="pos-submit-btn" class="btn btn-primary w-100 py-2" disabled>
            <i class="bi bi-check2-circle me-1"></i> Proses Checkout
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Modal Scan Barcode POS (Kamera Live / Foto Kamera HP) -->
<div class="modal modal-blur fade" id="modal-pos-scanner" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="bi bi-upc-scan me-1 text-primary"></i> Scan Barcode Produk ke Keranjang
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex flex-wrap gap-2 mb-3">
          <button type="button" id="btn-pos-start-cam" class="btn btn-sm btn-primary">
            <i class="bi bi-camera-video me-1"></i> Kamera Laptop
          </button>
          <button type="button" id="btn-pos-stop-cam" class="btn btn-sm btn-outline-danger d-none">
            <i class="bi bi-stop-circle me-1"></i> Stop Kamera
          </button>
          <button type="button" id="btn-pos-pair-hp" class="btn btn-sm btn-outline-success">
            <i class="bi bi-phone me-1"></i> Scanner HP (USB)
          </button>
          <label class="btn btn-sm btn-outline-secondary mb-0">
            <i class="bi bi-image me-1"></i> Dari Foto
            <input type="file" id="pos-barcode-file" accept="image/*" capture="environment" class="d-none">
          </label>
        </div>

        <div id="pos-hp-pair-box" class="alert alert-success py-2 px-3 small mb-3 d-none">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <strong><i class="bi bi-phone-vibrate me-1"></i> Mode Scanner HP Aktif</strong>
            <span id="pos-hp-conn-state" class="badge bg-warning-lt text-warning">Menunggu HP...</span>
          </div>
          <div>Buka di Chrome HP (USB): <code id="pos-hp-url">http://localhost:8081/scanner</code></div>
          <div class="mt-1">Kode Pairing: <span id="pos-hp-pin-display" class="badge bg-dark text-white fs-5 font-monospace px-2">------</span></div>
          <div class="text-secondary mt-1">Modal ini boleh ditutup—scan dari HP tetap otomatis masuk ke keranjang POS.</div>
        </div>

        <div id="pos-qr-reader" class="bg-light rounded border" style="min-height: 180px;"></div>
        <div id="pos-scanner-status" class="small text-secondary mt-2">
          Gunakan <strong>Kamera Laptop</strong> atau klik <strong>Scanner HP (USB)</strong> agar kamera HP menjadi scanner live otomatis.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(ui_asset_url('html5_qrcode_js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const cart = new Map();

  const searchInput     = document.getElementById('pos-search');
  const categoryFilter  = document.getElementById('pos-category-filter');
  const productItems    = Array.from(document.querySelectorAll('.pos-product-item'));
  const noMatchBox      = document.getElementById('pos-no-match');
  const addButtons      = Array.from(document.querySelectorAll('.pos-add-btn'));

  const cartEmptyEl     = document.getElementById('pos-cart-empty');
  const cartListEl      = document.getElementById('pos-cart-list');
  const clearCartBtn    = document.getElementById('pos-clear-cart');
  const totalItemEl     = document.getElementById('pos-total-item');
  const totalHargaEl    = document.getElementById('pos-total-harga');
  const metodeSelect    = document.getElementById('pos-metode-bayar');
  const bayarInput      = document.getElementById('pos-bayar');
  const kembalianEl     = document.getElementById('pos-kembalian');
  const itemsJsonInput  = document.getElementById('pos-items-json');
  const submitBtn       = document.getElementById('pos-submit-btn');
  const checkoutForm    = document.getElementById('pos-checkout-form');

  const productCatalog = new Map();
  addButtons.forEach(function (btn) {
    const id = parseInt(btn.dataset.id, 10);
    productCatalog.set(id, {
      produk_id: id,
      kode: btn.dataset.kode || '',
      nama: btn.dataset.nama || '',
      harga: parseInt(btn.dataset.harga || '0', 10),
      stok: parseInt(btn.dataset.stok || '0', 10)
    });
  });

  function formatRupiah(angka) {
    const num = Number(angka) || 0;
    const neg = num < 0;
    return (neg ? '-Rp ' : 'Rp ') + Math.abs(num).toLocaleString('id-ID');
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function filterCatalog() {
    const q   = (searchInput ? searchInput.value : '').trim().toLowerCase();
    const kat = categoryFilter ? categoryFilter.value : '';
    let visible = 0;

    productItems.forEach(function (el) {
      const matchText = q === '' || (el.dataset.search || '').includes(q);
      const matchKat  = kat === '' || el.dataset.kategori === kat;
      const show      = matchText && matchKat;
      el.classList.toggle('d-none', !show);
      if (show) visible++;
    });

    if (noMatchBox) {
      noMatchBox.classList.toggle('d-none', visible > 0 || productItems.length === 0);
    }
  }

  if (searchInput) searchInput.addEventListener('input', filterCatalog);
  if (categoryFilter) categoryFilter.addEventListener('change', filterCatalog);

  function calculateTotals() {
    let totalItem  = 0;
    let totalHarga = 0;
    const payload  = [];

    cart.forEach(function (item) {
      totalItem  += item.qty;
      totalHarga += item.harga * item.qty;
      payload.push({ produk_id: item.produk_id, qty: item.qty });
    });

    totalItemEl.textContent  = String(totalItem);
    totalHargaEl.textContent = formatRupiah(totalHarga);
    itemsJsonInput.value     = JSON.stringify(payload);

    if (metodeSelect.value !== 'TUNAI') {
      bayarInput.value = totalHarga > 0 ? String(totalHarga) : '0';
      bayarInput.readOnly = true;
    } else {
      bayarInput.readOnly = false;
    }

    const bayar     = parseInt(bayarInput.value || '0', 10);
    const kembalian = bayar - totalHarga;

    if (totalHarga === 0) {
      kembalianEl.textContent = 'Rp 0';
      kembalianEl.className   = 'fw-bold fs-4 text-secondary';
      submitBtn.disabled      = true;
    } else if (kembalian < 0) {
      kembalianEl.textContent = 'Kurang ' + formatRupiah(Math.abs(kembalian));
      kembalianEl.className   = 'fw-bold fs-4 text-danger-accent';
      submitBtn.disabled      = true;
    } else {
      kembalianEl.textContent = formatRupiah(kembalian);
      kembalianEl.className   = 'fw-bold fs-4 text-success';
      submitBtn.disabled      = false;
    }
  }

  function renderCart() {
    if (cart.size === 0) {
      cartEmptyEl.classList.remove('d-none');
      cartListEl.classList.add('d-none');
      clearCartBtn.classList.add('d-none');
      cartListEl.innerHTML = '';
      calculateTotals();
      return;
    }

    cartEmptyEl.classList.add('d-none');
    cartListEl.classList.remove('d-none');
    clearCartBtn.classList.remove('d-none');

    let html = '';
    cart.forEach(function (item) {
      const subtotal = item.harga * item.qty;
      html += '<div class="border rounded p-2 mb-2 bg-white">'
        + '<div class="d-flex justify-content-between align-items-start gap-2">'
        + '<div><div class="fw-semibold small">' + escapeHtml(item.nama) + '</div>'
        + '<div class="text-secondary small">' + formatRupiah(item.harga) + ' / unit (maks ' + item.stok + ')</div></div>'
        + '<button type="button" class="btn btn-sm btn-ghost-danger p-1 pos-remove-item" data-id="' + item.produk_id + '" aria-label="Hapus item"><i class="bi bi-x-lg"></i></button>'
        + '</div>'
        + '<div class="d-flex justify-content-between align-items-center mt-2">'
        + '<div class="btn-group btn-group-sm" role="group">'
        + '<button type="button" class="btn btn-outline-secondary pos-qty-btn pos-dec-item" data-id="' + item.produk_id + '">-</button>'
        + '<span class="btn btn-outline-secondary disabled text-dark fw-semibold px-3">' + item.qty + '</span>'
        + '<button type="button" class="btn btn-outline-secondary pos-qty-btn pos-inc-item" data-id="' + item.produk_id + '">+</button>'
        + '</div>'
        + '<div class="fw-bold text-primary">' + formatRupiah(subtotal) + '</div>'
        + '</div></div>';
    });

    cartListEl.innerHTML = html;

    cartListEl.querySelectorAll('.pos-dec-item').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = parseInt(btn.dataset.id, 10);
        const item = cart.get(id);
        if (!item) return;
        if (item.qty <= 1) {
          cart.delete(id);
        } else {
          item.qty -= 1;
        }
        renderCart();
      });
    });

    cartListEl.querySelectorAll('.pos-inc-item').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = parseInt(btn.dataset.id, 10);
        const item = cart.get(id);
        if (!item) return;
        if (item.qty >= item.stok) {
          Swal.fire({ icon: 'warning', title: 'Batas Stok', text: 'Qty sudah mencapai stok tersedia (' + item.stok + ').' });
          return;
        }
        item.qty += 1;
        renderCart();
      });
    });

    cartListEl.querySelectorAll('.pos-remove-item').forEach(function (btn) {
      btn.addEventListener('click', function () {
        cart.delete(parseInt(btn.dataset.id, 10));
        renderCart();
      });
    });

    calculateTotals();
  }

  function addProductToCartById(id) {
    const prod = productCatalog.get(id);
    if (!prod) return false;
    if (prod.stok <= 0) {
      Swal.fire({ icon: 'warning', title: 'Stok Habis', text: 'Stok produk ' + prod.nama + ' sedang kosong.' });
      return false;
    }

    const existing = cart.get(id);
    if (existing) {
      if (existing.qty >= prod.stok) {
        Swal.fire({ icon: 'warning', title: 'Stok Terbatas', text: 'Stok produk ' + prod.nama + ' tersisa ' + prod.stok + ' unit.' });
        return false;
      }
      existing.qty += 1;
    } else {
      cart.set(id, { ...prod, qty: 1 });
    }
    renderCart();
    return true;
  }

  function addProductByBarcode(rawCode) {
    const code = (rawCode || '').trim().toUpperCase();
    if (code === '') return false;

    let matched = null;
    productCatalog.forEach(function (prod) {
      if ((prod.kode || '').toUpperCase() === code) {
        matched = prod;
      }
    });

    if (!matched) {
      Swal.fire({
        icon: 'info',
        title: 'Produk Tidak Ditemukan',
        text: 'Kode/Barcode "' + code + '" belum terdaftar pada katalog produk aktif.'
      });
      return false;
    }

    if (addProductToCartById(matched.produk_id)) {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Ditambahkan: ' + matched.nama,
        showConfirmButton: false,
        timer: 1400
      });
      return true;
    }
    return false;
  }

  addButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      addProductToCartById(parseInt(btn.dataset.id, 10));
    });
  });

  // Dukungan USB Barcode Scanner / ketik kode SKU + Enter
  if (searchInput) {
    searchInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        const val = searchInput.value.trim();
        if (val !== '') {
          let exactMatch = null;
          productCatalog.forEach(function (prod) {
            if ((prod.kode || '').toUpperCase() === val.toUpperCase()) {
              exactMatch = prod;
            }
          });
          if (exactMatch) {
            e.preventDefault();
            addProductByBarcode(val);
            searchInput.value = '';
            filterCatalog();
          }
        }
      }
    });
  }

  // Modal Scanner Barcode Kamera (Live + Foto HP) untuk POS
  const posScanModalEl = document.getElementById('modal-pos-scanner');
  const posStartCamBtn = document.getElementById('btn-pos-start-cam');
  const posStopCamBtn  = document.getElementById('btn-pos-stop-cam');
  const posFileInput   = document.getElementById('pos-barcode-file');
  const posScanStatus  = document.getElementById('pos-scanner-status');

  let posScanner   = null;
  let posCamActive = false;

  async function stopPosCamera() {
    if (posScanner && posCamActive) {
      try {
        await posScanner.stop();
      } catch (e) {
        // Abaikan bila sudah berhenti
      }
      posCamActive = false;
    }
    if (posStartCamBtn) posStartCamBtn.classList.remove('d-none');
    if (posStopCamBtn) posStopCamBtn.classList.add('d-none');
  }

  async function startPosCamera() {
    if (typeof Html5Qrcode === 'undefined') {
      posScanStatus.textContent = 'Library scanner tidak termuat.';
      return;
    }
    if (!posScanner) {
      posScanner = new Html5Qrcode('pos-qr-reader');
    }
    posScanStatus.textContent = 'Mengaktifkan kamera...';
    try {
      await posScanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 130 } },
        async function (decodedText) {
          const code = decodedText.trim();
          await stopPosCamera();
          const modalInst = bootstrap.Modal.getInstance(posScanModalEl);
          if (modalInst) modalInst.hide();
          addProductByBarcode(code);
        },
        function () {}
      );
      posCamActive = true;
      posStartCamBtn.classList.add('d-none');
      posStopCamBtn.classList.remove('d-none');
      posScanStatus.textContent = 'Arahkan barcode produk ke area kamera.';
    } catch (err) {
      posScanStatus.textContent = 'Kamera live tidak tersedia (bila memakai HP lewat HTTP LAN, gunakan tombol "Foto Kamera HP").';
    }
  }

  if (posStartCamBtn) posStartCamBtn.addEventListener('click', startPosCamera);
  if (posStopCamBtn) {
    posStopCamBtn.addEventListener('click', function () {
      stopPosCamera();
      posScanStatus.textContent = 'Kamera dihentikan.';
    });
  }

  if (posFileInput) {
    posFileInput.addEventListener('change', async function () {
      const file = posFileInput.files && posFileInput.files[0];
      if (!file || typeof Html5Qrcode === 'undefined') return;
      await stopPosCamera();
      if (!posScanner) {
        posScanner = new Html5Qrcode('pos-qr-reader');
      }
      posScanStatus.textContent = 'Membaca barcode dari foto...';
      try {
        const decodedText = await posScanner.scanFile(file, false);
        const code = decodedText.trim();
        const modalInst = bootstrap.Modal.getInstance(posScanModalEl);
        if (modalInst) modalInst.hide();
        addProductByBarcode(code);
      } catch (err) {
        posScanStatus.textContent = 'Barcode tidak terbaca pada foto. Pastikan foto tajam dan pencahayaan cukup.';
      } finally {
        posFileInput.value = '';
      }
    });
  }

  if (posScanModalEl) {
    posScanModalEl.addEventListener('hidden.bs.modal', function () {
      stopPosCamera();
    });
  }

  // Remote Scanner HP (USB Chrome Port Forwarding -> Polling ringan ke Keranjang POS)
  const csrfToken       = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const pairHpBtn       = document.getElementById('btn-pos-pair-hp');
  const hpPairBox       = document.getElementById('pos-hp-pair-box');
  const hpPinDisplay    = document.getElementById('pos-hp-pin-display');
  const hpUrlEl         = document.getElementById('pos-hp-url');
  const hpConnState     = document.getElementById('pos-hp-conn-state');
  const hpLiveBadge     = document.getElementById('pos-hp-live-badge');
  const hpLivePin       = document.getElementById('pos-hp-live-pin');
  const pairEndpoint    = '<?= esc(site_url('scanner/pair')) ?>';
  const pollEndpoint    = '<?= esc(site_url('scanner/poll')) ?>';

  let hpPollTimer  = null;
  let hpPollActive = false;
  let hpLastSeq    = 0;

  async function runPosHpPoll() {
    if (!hpPollActive) return;
    try {
      const resp = await fetch(pollEndpoint + '?after=' + hpLastSeq, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      });
      if (resp.ok) {
        const json = await resp.json();
        if (json && json.ok) {
          if (hpConnState) {
            if (json.connected) {
              hpConnState.className = 'badge bg-success text-white';
              hpConnState.textContent = 'HP Terhubung';
            } else {
              hpConnState.className = 'badge bg-warning-lt text-warning';
              hpConnState.textContent = 'Menunggu HP...';
            }
          }

          if (Array.isArray(json.events) && json.events.length > 0) {
            json.events.forEach(function (ev) {
              const seq = parseInt(ev.seq || '0', 10);
              if (seq > hpLastSeq) {
                hpLastSeq = seq;
                addProductByBarcode(ev.code || '');
              }
            });
          }
        }
      }
    } catch (e) {}

    if (hpPollActive) {
      hpPollTimer = setTimeout(runPosHpPoll, 1000);
    }
  }

  function startPosHpPolling() {
    if (hpPollTimer) clearTimeout(hpPollTimer);
    hpPollActive = true;
    hpPollTimer = setTimeout(runPosHpPoll, 1000);
  }

  if (pairHpBtn) {
    pairHpBtn.addEventListener('click', async function () {
      pairHpBtn.disabled = true;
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
          hpLastSeq = parseInt(json.latest_seq || '0', 10);
          const formatted = json.pin.slice(0, 3) + ' ' + json.pin.slice(3);
          if (hpPinDisplay) hpPinDisplay.textContent = formatted;
          if (hpLivePin) hpLivePin.textContent = formatted;
          if (hpUrlEl && json.scanner_url) hpUrlEl.textContent = json.scanner_url;
          if (hpPairBox) hpPairBox.classList.remove('d-none');
          if (hpLiveBadge) hpLiveBadge.classList.remove('d-none');
          startPosHpPolling();
        }
      } catch (e) {
        posScanStatus.textContent = 'Gagal mengaktifkan kode pairing scanner HP.';
      } finally {
        pairHpBtn.disabled = false;
      }
    });
  }

  clearCartBtn.addEventListener('click', function () {
    cart.clear();
    renderCart();
  });

  metodeSelect.addEventListener('change', calculateTotals);
  bayarInput.addEventListener('input', calculateTotals);

  checkoutForm.addEventListener('submit', function (e) {
    if (cart.size === 0) {
      e.preventDefault();
      return;
    }
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses Checkout...';
  });

  // Pulihkan keranjang bila terjadi error checkout sebelumnya (mis. 409/offline)
  try {
    const backup = <?= $cartBackupJson ?: '[]' ?>;
    if (Array.isArray(backup)) {
      backup.forEach(function (entry) {
        const pid = parseInt(entry.produk_id, 10);
        const qty = parseInt(entry.qty, 10);
        const prod = productCatalog.get(pid);
        if (prod && qty > 0) {
          cart.set(pid, { ...prod, qty: Math.min(qty, Math.max(1, prod.stok)) });
        }
      });
    }
  } catch (err) {
    // Abaikan backup rusak
  }

  renderCart();
});
</script>
<?= $this->endSection() ?>
