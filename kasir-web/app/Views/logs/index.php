<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$fDir    = (string) ($filters['direction'] ?? '');
$fStatus = (string) ($filters['http_status'] ?? '');
?>

<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form action="<?= esc(site_url('logs')) ?>" method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <select name="direction" class="form-select form-select-sm" style="width:auto;" aria-label="Filter arah log">
        <option value="">Semua Arah</option>
        <option value="INBOUND_API" <?= $fDir === 'INBOUND_API' ? 'selected' : '' ?>>INBOUND_API</option>
        <option value="OUTBOUND_WEBHOOK" <?= $fDir === 'OUTBOUND_WEBHOOK' ? 'selected' : '' ?>>OUTBOUND_WEBHOOK</option>
      </select>

      <input
        type="number"
        name="http_status"
        class="form-control form-control-sm"
        style="width:140px;"
        placeholder="HTTP Status (mis. 201)"
        value="<?= esc($fStatus) ?>"
      >

      <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
      <?php if ($fDir !== '' || $fStatus !== ''): ?>
        <a href="<?= esc(site_url('logs')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= esc(site_url('logs')) ?>" class="btn btn-sm btn-primary">
      <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang 50 Terbaru
    </a>
  </div>

  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Arah</th>
          <th>Method &amp; Endpoint</th>
          <th class="text-center">HTTP</th>
          <th class="text-end">Durasi</th>
          <th>Ringkasan &amp; Request ID</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($logs === []): ?>
          <tr>
            <td colspan="6" class="text-center text-secondary py-5">
              Belum ada log integrasi tercatat.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($logs as $log): ?>
            <?php
            $dir       = (string) ($log['direction'] ?? '');
            $httpCode  = (int) ($log['http_status'] ?? 0);
            $dirBadge  = $dir === 'OUTBOUND_WEBHOOK' ? 'badge-low-stock' : 'bg-blue-lt text-blue';
            $httpBadge = ($httpCode >= 200 && $httpCode < 300)
                ? 'badge-paid'
                : (($httpCode >= 400 && $httpCode < 500) ? 'badge-low-stock' : 'badge-void');
            ?>
            <tr>
              <td class="small text-secondary text-nowrap"><?= esc(format_tanggal_id($log['created_at'] ?? null)) ?></td>
              <td>
                <span class="badge <?= esc($dirBadge) ?>"><?= esc($dir) ?></span>
              </td>
              <td class="small">
                <span class="badge bg-secondary-lt me-1"><?= esc($log['method'] ?? '') ?></span>
                <code><?= esc($log['endpoint'] ?? '') ?></code>
              </td>
              <td class="text-center">
                <span class="badge <?= esc($httpBadge) ?>"><?= esc((string) $httpCode) ?></span>
              </td>
              <td class="text-end small text-nowrap"><?= esc((string) ($log['duration_ms'] ?? 0)) ?> ms</td>
              <td class="small">
                <div><?= esc($log['summary'] ?? '-') ?></div>
                <div class="text-secondary" style="font-size:0.75rem;">req_id: <code><?= esc($log['request_id'] ?? '-') ?></code></div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card-footer text-secondary small">
    Menampilkan maksimal 50 aktivitas sinkronisasi server dan notifikasi stok terbaru.
  </div>
</div>
<?= $this->endSection() ?>
