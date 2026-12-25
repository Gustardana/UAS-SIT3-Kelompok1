<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
  <title><?= esc($pageTitle ?? 'Dashboard') ?> | Sinar Niaga</title>
  <link rel="stylesheet" href="<?= esc(ui_asset_url('tabler_css')) ?>">
  <link rel="stylesheet" href="<?= esc(ui_asset_url('icons_css')) ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/css/custom.css')) ?>">
</head>
<body>
  <div class="page">
    <?= $this->include('layouts/sidebar') ?>

    <div class="page-wrapper">
      <?= $this->include('layouts/topbar') ?>

      <div class="page-body">
        <div class="container-xl">
          <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible d-print-none" role="alert">
              <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div><?= esc(session()->getFlashdata('success')) ?></div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible d-print-none" role="alert">
              <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-octagon-fill me-2"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <?php if (session()->getFlashdata('warning')): ?>
            <div class="alert alert-warning alert-dismissible d-print-none" role="alert">
              <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?= esc(session()->getFlashdata('warning')) ?></div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <?php if (! empty($apiError)): ?>
            <div class="alert alert-danger d-print-none" role="alert">
              <div class="d-flex align-items-center">
                <i class="bi bi-wifi-off me-2"></i>
                <div>
                  <strong>Server Gudang Tidak Terjangkau:</strong>
                  <?= esc($apiError) ?>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?= $this->renderSection('content') ?>
        </div>
      </div>

      <footer class="footer footer-transparent d-print-none py-3">
        <div class="container-xl">
          <div class="row text-center align-items-center flex-row-reverse">
            <div class="col-lg-auto ms-lg-auto text-secondary small">
              Sinar Niaga &middot; Sistem Kasir &amp; Inventaris
            </div>
            <div class="col-12 col-lg-auto mt-2 mt-lg-0 text-secondary small">
              &copy; <?= esc(date('Y')) ?> Sinar Niaga
            </div>
          </div>
        </div>
      </footer>
    </div>
  </div>

  <script src="<?= esc(ui_asset_url('tabler_js')) ?>"></script>
  <script src="<?= esc(ui_asset_url('sweetalert_js')) ?>"></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
