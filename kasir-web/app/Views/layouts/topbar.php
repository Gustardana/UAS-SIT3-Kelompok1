<?php
$apiOnline  = ! empty($apiHealth['online']);
$apiLatency = (int) ($apiHealth['latency_ms'] ?? 0);
$userNama   = $currentUser['nama'] ?? 'Pengguna';
$userRole   = $currentUser['role'] ?? '';
?>
<header class="navbar navbar-expand-md d-print-none bg-white border-bottom">
  <div class="container-xl">
    <div class="d-flex align-items-center">
      <h2 class="page-title mb-0 fs-3 fw-bold text-dark">
        <?= esc($pageTitle ?? 'Dashboard') ?>
      </h2>
    </div>

    <div class="navbar-nav flex-row order-md-last align-items-center gap-3">
      <div class="api-status-pill" title="<?= esc($apiHealth['message'] ?? '') ?>">
        <?php if ($apiOnline): ?>
          <span class="status-dot status-dot-animated bg-green"></span>
          <span class="text-success">Server Gudang Online</span>
          <span class="text-secondary small d-none d-sm-inline">(<?= esc((string) $apiLatency) ?> ms)</span>
        <?php else: ?>
          <span class="status-dot bg-red"></span>
          <span class="text-danger">Server Gudang Offline</span>
        <?php endif; ?>
      </div>

      <div class="d-flex align-items-center gap-2">
        <div class="text-end d-none d-md-block">
          <div class="fw-semibold small lh-sm text-dark"><?= esc($userNama) ?></div>
          <span class="badge <?= esc(role_badge_class($userRole)) ?> mt-1">
            <?= esc(role_label($userRole)) ?>
          </span>
        </div>

        <form action="<?= esc(site_url('logout')) ?>" method="post" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline-danger btn-sm" title="Keluar dari sesi">
            <i class="bi bi-box-arrow-right me-1"></i>
            <span class="d-none d-sm-inline">Logout</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
