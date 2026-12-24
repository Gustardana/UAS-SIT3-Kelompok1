<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$apiOnline = ! empty($apiHealth['online']);
$valErrors = (array) (session()->getFlashdata('validation_errors') ?? []);
?>

<div class="row g-0 flex-fill w-100 login-split-page">
  <div class="col-12 col-lg-6 col-xl-5 d-flex flex-column justify-content-center bg-white login-form-panel">
    <div class="container container-tight my-auto py-4 px-4 px-sm-5">
      <div class="d-flex align-items-center gap-3 mb-4">
        <span class="login-brand-mark" aria-hidden="true">
          <i class="bi bi-shop"></i>
        </span>
        <div>
          <div class="h3 mb-0 fw-bold text-dark">Sinar Niaga</div>
          <div class="text-secondary small">Sistem Kasir &amp; Inventaris</div>
        </div>
      </div>

      <h1 class="h2 fw-bold text-dark mb-1">Masuk ke Akun Anda</h1>
      <p class="text-secondary mb-4">
        Gunakan akun kasir, admin gudang, atau supervisor yang terdaftar.
      </p>

      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success" role="alert">
          <i class="bi bi-check-circle-fill me-1"></i>
          <?= esc(session()->getFlashdata('success')) ?>
        </div>
      <?php endif; ?>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger" role="alert">
          <i class="bi bi-exclamation-octagon-fill me-1"></i>
          <?= esc(session()->getFlashdata('error')) ?>
        </div>
      <?php endif; ?>

      <?php if (! $apiOnline): ?>
        <div class="alert alert-warning" role="alert">
          <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
              <strong>Server Gudang sedang tidak aktif.</strong>
              <div class="small">Pastikan layanan gudang sudah berjalan sebelum melakukan login.</div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <form action="<?= esc(site_url('login')) ?>" method="post" autocomplete="off" id="login-form" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label class="form-label fw-medium" for="email">Alamat Email</label>
          <input
            type="email"
            id="email"
            name="email"
            class="form-control login-input-lg <?= isset($valErrors['email']) ? 'is-invalid' : '' ?>"
            placeholder="nama@gudang.com"
            value="<?= esc(old('email', '')) ?>"
            required
            autofocus
          >
          <?php if (isset($valErrors['email'])): ?>
            <div class="invalid-feedback"><?= esc($valErrors['email']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-4">
          <label class="form-label fw-medium" for="password">Password</label>
          <div class="input-group input-group-flat">
            <input
              type="password"
              id="password"
              name="password"
              class="form-control login-input-lg <?= isset($valErrors['password']) ? 'is-invalid' : '' ?>"
              placeholder="Masukkan password"
              required
            >
            <span class="input-group-text">
              <button type="button" id="toggle-password" class="btn btn-link p-0 text-secondary" aria-label="Tampilkan atau sembunyikan password">
                <i class="bi bi-eye" id="toggle-password-icon"></i>
              </button>
            </span>
            <?php if (isset($valErrors['password'])): ?>
              <div class="invalid-feedback"><?= esc($valErrors['password']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-footer mt-2">
          <button type="submit" id="login-submit-btn" class="btn btn-primary w-100 login-input-lg fw-semibold">
            Masuk
          </button>
        </div>
      </form>

      <div class="text-secondary small mt-5 pt-3 border-top">
        &copy; <?= esc(date('Y')) ?> Sinar Niaga
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-6 col-xl-7 d-none d-lg-flex flex-column justify-content-end p-5 login-cover-panel">
    <img
      src="<?= esc(base_url('assets/img/login-store.jpg')) ?>"
      alt="Interior konter dan rak penyimpanan Toko Sinar Niaga"
      class="login-cover-image"
    >
    <div class="login-cover-scrim" aria-hidden="true"></div>
    <div class="login-cover-caption">
      <div class="h1 fw-bold mb-2 text-white">Sinar Niaga</div>
      <p class="mb-0 fs-3 text-white-50" style="color: rgba(255,255,255,0.88) !important;">
        Pencatatan transaksi kasir, pemantauan stok gudang, dan laporan harian dalam satu alur kerja.
      </p>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggleBtn = document.getElementById('toggle-password');
  const pwdInput  = document.getElementById('password');
  const icon      = document.getElementById('toggle-password-icon');
  const form      = document.getElementById('login-form');
  const submitBtn = document.getElementById('login-submit-btn');

  if (toggleBtn && pwdInput && icon) {
    toggleBtn.addEventListener('click', function () {
      const isHidden = pwdInput.type === 'password';
      pwdInput.type = isHidden ? 'text' : 'password';
      icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  }

  if (form && submitBtn) {
    form.addEventListener('submit', function () {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memeriksa akun...';
    });
  }
});
</script>
<?= $this->endSection() ?>
