<?php
$role       = $currentUser['role'] ?? '';
$activeMenu = $activeMenu ?? '';
$isAdminSup = in_array($role, ['admin_gudang', 'supervisor'], true);
$isKasirSup = in_array($role, ['kasir', 'supervisor'], true);
?>
<aside class="navbar navbar-vertical navbar-expand-lg d-print-none app-sidebar" data-bs-theme="dark">
  <div class="container-fluid">
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>

    <h1 class="navbar-brand navbar-brand-autodark py-3">
      <a href="<?= esc(site_url('dashboard')) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white">
        <span class="d-inline-flex align-items-center justify-content-center rounded bg-success text-white" style="width:32px;height:32px;">
          <i class="bi bi-shop"></i>
        </span>
        <span>Sinar Niaga</span>
      </a>
    </h1>

    <div class="collapse navbar-collapse" id="sidebar-menu">
      <ul class="navbar-nav pt-lg-2">
        <li class="nav-section-label">Utama</li>
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= esc(site_url('dashboard')) ?>">
            <span class="nav-link-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="nav-link-title">Dashboard</span>
          </a>
        </li>

        <?php if ($isKasirSup): ?>
          <li class="nav-section-label">Operasional Kasir</li>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === 'pos' ? 'active' : '' ?>" href="<?= esc(site_url('pos')) ?>">
              <span class="nav-link-icon"><i class="bi bi-cart-check"></i></span>
              <span class="nav-link-title">POS Kasir</span>
            </a>
          </li>
        <?php endif; ?>

        <?php if ($isAdminSup): ?>
          <li class="nav-section-label">Inventaris Gudang</li>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === 'produk' ? 'active' : '' ?>" href="<?= esc(site_url('produk')) ?>">
              <span class="nav-link-icon"><i class="bi bi-box-seam"></i></span>
              <span class="nav-link-title">Master Produk</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>" href="<?= esc(site_url('kategori')) ?>">
              <span class="nav-link-icon"><i class="bi bi-tags"></i></span>
              <span class="nav-link-title">Master Kategori</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === 'stok' ? 'active' : '' ?>" href="<?= esc(site_url('stok')) ?>">
              <span class="nav-link-icon"><i class="bi bi-arrow-left-right"></i></span>
              <span class="nav-link-title">Kartu Stok &amp; Restock</span>
            </a>
          </li>
        <?php endif; ?>

        <li class="nav-section-label">Laporan &amp; Audit</li>
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'transaksi' ? 'active' : '' ?>" href="<?= esc(site_url('transaksi')) ?>">
            <span class="nav-link-icon"><i class="bi bi-receipt"></i></span>
            <span class="nav-link-title">Riwayat Transaksi</span>
          </a>
        </li>

        <?php if ($isAdminSup): ?>
          <li class="nav-item">
            <a class="nav-link <?= $activeMenu === 'logs' ? 'active' : '' ?>" href="<?= esc(site_url('logs')) ?>">
              <span class="nav-link-icon"><i class="bi bi-activity"></i></span>
              <span class="nav-link-title">Monitor Log Integrasi</span>
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</aside>
