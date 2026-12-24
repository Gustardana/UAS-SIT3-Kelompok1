<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$page       = (int) ($meta['page'] ?? 1);
$totalPages = (int) ($meta['total_pages'] ?? 1);
$total      = (int) ($meta['total'] ?? count($categories));
?>

<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form action="<?= esc(site_url('kategori')) ?>" method="get" class="d-flex gap-2">
      <div class="input-icon">
        <span class="input-icon-addon"><i class="bi bi-search"></i></span>
        <input type="text" name="search" class="form-control" placeholder="Cari kode / nama kategori..." value="<?= esc($search ?? '') ?>">
      </div>
      <button type="submit" class="btn btn-outline-primary">Cari</button>
      <?php if (! empty($search)): ?>
        <a href="<?= esc(site_url('kategori')) ?>" class="btn btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-tambah-kategori">
      <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </button>
  </div>

  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead>
        <tr>
          <th>Kode Kategori</th>
          <th>Nama Kategori</th>
          <th class="text-center">Jumlah Produk</th>
          <th>Diperbarui</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($categories === []): ?>
          <tr>
            <td colspan="5" class="text-center text-secondary py-5">
              Belum ada data kategori sesuai filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($categories as $kat): ?>
            <?php $kid = (int) ($kat['id'] ?? 0); ?>
            <tr>
              <td><code><?= esc($kat['kode_kategori'] ?? '') ?></code></td>
              <td class="fw-semibold"><?= esc($kat['nama_kategori'] ?? '') ?></td>
              <td class="text-center">
                <span class="badge bg-blue-lt"><?= esc((string) ($kat['jumlah_produk'] ?? 0)) ?> SKU</span>
              </td>
              <td class="text-secondary small"><?= esc(format_tanggal_id($kat['updated_at'] ?? null)) ?></td>
              <td class="text-end">
                <div class="btn-list justify-content-end flex-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary btn-edit-kategori"
                    data-id="<?= esc((string) $kid) ?>"
                    data-kode="<?= esc($kat['kode_kategori'] ?? '') ?>"
                    data-nama="<?= esc($kat['nama_kategori'] ?? '') ?>"
                    data-bs-toggle="modal"
                    data-bs-target="#modal-edit-kategori"
                  >
                    <i class="bi bi-pencil"></i> Ubah
                  </button>

                  <form action="<?= esc(site_url('kategori/delete/' . $kid)) ?>" method="post" class="m-0 form-delete-kategori">
                    <?= csrf_field() ?>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-kategori" data-nama="<?= esc($kat['nama_kategori'] ?? '') ?>">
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
        Total <strong><?= esc((string) $total) ?></strong> kategori (Halaman <?= esc((string) $page) ?> / <?= esc((string) $totalPages) ?>)
      </div>
      <ul class="pagination m-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= esc(site_url('kategori?' . http_build_query(['search' => $search ?? '', 'page' => $p]))) ?>">
              <?= esc((string) $p) ?>
            </a>
          </li>
        <?php endfor; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal modal-blur fade" id="modal-tambah-kategori" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="<?= esc(site_url('kategori/store')) ?>" method="post" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title">Tambah Kategori Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label" for="add-kode-kat">Kode Kategori</label>
          <input type="text" id="add-kode-kat" name="kode_kategori" class="form-control" maxlength="30" placeholder="Contoh: KAT-ATK" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="add-nama-kat">Nama Kategori</label>
          <input type="text" id="add-nama-kat" name="nama_kategori" class="form-control" maxlength="100" placeholder="Contoh: Alat Tulis Kantor" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Kategori</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Ubah Kategori -->
<div class="modal modal-blur fade" id="modal-edit-kategori" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="#" method="post" id="form-edit-kategori" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title">Ubah Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label" for="edit-kode-kat">Kode Kategori</label>
          <input type="text" id="edit-kode-kat" name="kode_kategori" class="form-control" maxlength="30" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="edit-nama-kat">Nama Kategori</label>
          <input type="text" id="edit-nama-kat" name="nama_kategori" class="form-control" maxlength="100" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const editForm = document.getElementById('form-edit-kategori');
  const editKode = document.getElementById('edit-kode-kat');
  const editNama = document.getElementById('edit-nama-kat');
  const baseUpdateUrl = '<?= esc(site_url('kategori/update')) ?>';

  document.querySelectorAll('.btn-edit-kategori').forEach(function (btn) {
    btn.addEventListener('click', function () {
      editForm.action = baseUpdateUrl + '/' + btn.dataset.id;
      editKode.value  = btn.dataset.kode || '';
      editNama.value  = btn.dataset.nama || '';
    });
  });

  document.querySelectorAll('.btn-delete-kategori').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const form = btn.closest('form');
      const nama = btn.dataset.nama || 'kategori ini';
      Swal.fire({
        title: 'Hapus Kategori?',
        text: 'Yakin ingin menghapus "' + nama + '"? Kategori yang masih memiliki produk akan ditolak server.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
      }).then(function (res) {
        if (res.isConfirmed && form) form.submit();
      });
    });
  });
});
</script>
<?= $this->endSection() ?>
