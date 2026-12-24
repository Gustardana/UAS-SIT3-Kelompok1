<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($pageTitle ?? 'Masuk') ?> | Sinar Niaga</title>
  <link rel="stylesheet" href="<?= esc(ui_asset_url('tabler_css')) ?>">
  <link rel="stylesheet" href="<?= esc(ui_asset_url('icons_css')) ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/css/custom.css')) ?>">
</head>
<body class="d-flex flex-column bg-white">
  <div class="page page-center login-split-page p-0">
    <?= $this->renderSection('content') ?>
  </div>

  <script src="<?= esc(ui_asset_url('tabler_js')) ?>"></script>
  <script src="<?= esc(ui_asset_url('sweetalert_js')) ?>"></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
