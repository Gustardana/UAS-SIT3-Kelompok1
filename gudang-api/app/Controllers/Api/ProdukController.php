<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\KategoriModel;
use App\Models\ProdukModel;
use App\Services\BarcodeLookupService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class ProdukController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        try {
            $paging = $this->parsePagination(10, 100);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $search     = trim((string) ($this->request->getGet('search') ?? ''));
        $kategoriId = $this->request->getGet('kategori_id');
        $lowStock   = $this->request->getGet('low_stock');
        $isActive   = $this->request->getGet('is_active');

        $filterErrors = [];
        if ($kategoriId !== null && $kategoriId !== '' && filter_var($kategoriId, FILTER_VALIDATE_INT) === false) {
            $filterErrors['kategori_id'] = 'kategori_id harus berupa bilangan bulat.';
        }
        if ($lowStock !== null && $lowStock !== '' && ! in_array((string) $lowStock, ['0', '1'], true)) {
            $filterErrors['low_stock'] = 'low_stock hanya menerima nilai 0 atau 1.';
        }
        if ($isActive !== null && $isActive !== '' && ! in_array((string) $isActive, ['0', '1'], true)) {
            $filterErrors['is_active'] = 'is_active hanya menerima nilai 0 atau 1.';
        }
        if ($filterErrors !== []) {
            return $this->respondValidationError($filterErrors, 'Parameter filter produk tidak valid.');
        }

        $db = Database::connect();

        $applyFilters = static function ($builder) use ($search, $kategoriId, $lowStock, $isActive): void {
            $builder->where('p.deleted_at', null);

            if ($search !== '') {
                $builder->groupStart()
                    ->like('p.kode_produk', $search)
                    ->orLike('p.nama_produk', $search)
                    ->groupEnd();
            }
            if ($kategoriId !== null && $kategoriId !== '') {
                $builder->where('p.kategori_id', (int) $kategoriId);
            }
            if ((string) $lowStock === '1') {
                $builder->where('p.stok <= p.min_stok', null, false);
            }
            if ($isActive !== null && $isActive !== '') {
                $builder->where('p.is_active', (int) $isActive);
            }
        };

        $countBuilder = $db->table('produk p');
        $applyFilters($countBuilder);
        $total = $countBuilder->countAllResults();

        $listBuilder = $db->table('produk p')
            ->select('p.*, k.nama_kategori')
            ->join('kategori k', 'k.id = p.kategori_id', 'left');
        $applyFilters($listBuilder);

        $rows = $listBuilder
            ->orderBy('p.id', 'DESC')
            ->limit($paging['per_page'], $paging['offset'])
            ->get()
            ->getResultArray();

        $data = array_map(fn (array $row): array => $this->formatProduk($row), $rows);

        return $this->respondSuccess(
            $data,
            'Daftar produk berhasil diambil.',
            200,
            $this->buildPaginationMeta($paging['page'], $paging['per_page'], $total)
        );
    }

    public function show($id = null): ResponseInterface
    {
        $produkId = (int) $id;
        $db       = Database::connect();

        $produk = $db->table('produk p')
            ->select('p.*, k.nama_kategori')
            ->join('kategori k', 'k.id = p.kategori_id', 'left')
            ->where('p.id', $produkId)
            ->where('p.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $produk) {
            return $this->respondError("Produk dengan ID {$produkId} tidak ditemukan.", 404);
        }

        $mutasiRows = $db->table('stok_mutasi sm')
            ->select('sm.*, u.nama AS user_nama')
            ->join('users u', 'u.id = sm.user_id', 'left')
            ->where('sm.produk_id', $produkId)
            ->orderBy('sm.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $riwayat = array_map(static fn (array $m): array => [
            'id'             => (int) $m['id'],
            'tipe'           => (string) $m['tipe'],
            'qty_perubahan'  => (int) $m['qty_perubahan'],
            'stok_sebelum'   => (int) $m['stok_sebelum'],
            'stok_sesudah'   => (int) $m['stok_sesudah'],
            'referensi_kode' => (string) ($m['referensi_kode'] ?? ''),
            'keterangan'     => (string) ($m['keterangan'] ?? ''),
            'user_nama'      => (string) ($m['user_nama'] ?? ''),
            'created_at'     => (string) ($m['created_at'] ?? ''),
        ], $mutasiRows);

        $data                   = $this->formatProduk($produk);
        $data['riwayat_mutasi'] = $riwayat;

        return $this->respondSuccess($data, 'Detail produk berhasil diambil.', 200);
    }

    public function lookupBarcode($kode = null): ResponseInterface
    {
        $forceExternal = (string) ($this->request->getGet('force_external') ?? '') === '1';

        try {
            $service = new BarcodeLookupService();
            $result  = $service->lookup((string) $kode, $forceExternal);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        if ($result['local_exists'] && ! $forceExternal) {
            $msg = 'Produk dengan barcode ini sudah terdaftar di gudang.';
        } elseif (! empty($result['external']['found'])) {
            $msg = 'Data produk ditemukan melalui Open Food Facts.';
        } elseif (! empty($result['external']['offline'])) {
            $msg = 'Layanan Open Food Facts sedang tidak terjangkau. Silakan isi data produk secara manual.';
        } else {
            $msg = 'Barcode belum terdaftar di gudang maupun Open Food Facts. Silakan isi manual.';
        }

        return $this->respondSuccess($result, $msg, 200);
    }

    public function create(): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $errors = [];

        $kategoriIdRaw = $payload['kategori_id'] ?? null;
        $kategoriId    = (! is_bool($kategoriIdRaw) && filter_var($kategoriIdRaw, FILTER_VALIDATE_INT) !== false)
            ? (int) $kategoriIdRaw
            : 0;

        $kode = strtoupper(trim((string) ($payload['kode_produk'] ?? '')));
        $nama = trim((string) ($payload['nama_produk'] ?? ''));

        $hargaBeli = $this->parseNonNegativeInt($payload['harga_beli'] ?? null);
        $hargaJual = $this->parseNonNegativeInt($payload['harga_jual'] ?? null);
        $stok      = array_key_exists('stok', $payload) ? $this->parseNonNegativeInt($payload['stok']) : 0;
        $minStok   = array_key_exists('min_stok', $payload) ? $this->parseNonNegativeInt($payload['min_stok']) : 5;
        $isActive  = array_key_exists('is_active', $payload) ? $this->parseFlag($payload['is_active']) : 1;

        if ($kategoriId < 1 || ! (new KategoriModel())->find($kategoriId)) {
            $errors['kategori_id'] = 'Kategori yang dipilih tidak ditemukan.';
        }
        if ($kode === '' || strlen($kode) > 50) {
            $errors['kode_produk'] = 'Kode produk wajib diisi (maks 50 karakter).';
        }
        if ($nama === '' || strlen($nama) > 200) {
            $errors['nama_produk'] = 'Nama produk wajib diisi (maks 200 karakter).';
        }
        if ($hargaBeli === null) {
            $errors['harga_beli'] = 'Harga beli harus berupa angka >= 0.';
        }
        if ($hargaJual === null) {
            $errors['harga_jual'] = 'Harga jual harus berupa angka >= 0.';
        }
        if ($stok === null) {
            $errors['stok'] = 'Stok awal tidak boleh negatif.';
        }
        if ($minStok === null) {
            $errors['min_stok'] = 'Minimum stok harus berupa angka >= 0.';
        }
        if ($isActive === null) {
            $errors['is_active'] = 'Status aktif harus 0 atau 1.';
        }

        $db = Database::connect();
        if (! isset($errors['kode_produk']) && $db->table('produk')->where('kode_produk', $kode)->countAllResults() > 0) {
            $errors['kode_produk'] = 'Kode produk sudah terdaftar.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi data produk gagal.');
        }

        $now  = date('Y-m-d H:i:s');
        $user = $this->currentUser();

        $db->transBegin();
        try {
            $db->table('produk')->insert([
                'kategori_id' => $kategoriId,
                'kode_produk' => $kode,
                'nama_produk' => $nama,
                'harga_beli'  => $hargaBeli,
                'harga_jual'  => $hargaJual,
                'stok'        => $stok,
                'min_stok'    => $minStok,
                'is_active'   => $isActive,
                'created_at'  => $now,
                'updated_at'  => $now,
                'deleted_at'  => null,
            ]);
            $produkId = (int) $db->insertID();

            if ($stok > 0) {
                $db->table('stok_mutasi')->insert([
                    'produk_id'      => $produkId,
                    'user_id'        => (int) $user['id'],
                    'tipe'           => 'IN',
                    'qty_perubahan'  => $stok,
                    'stok_sebelum'   => 0,
                    'stok_sesudah'   => $stok,
                    'referensi_kode' => 'INIT-' . $kode,
                    'keterangan'     => 'Stok awal produk',
                    'created_at'     => $now,
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->respondError('Gagal menyimpan produk baru.', 500);
            }

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'ProdukController::create error: ' . $e->getMessage());

            return $this->respondError('Terjadi kesalahan saat menyimpan produk.', 500);
        }

        $created = $db->table('produk p')
            ->select('p.*, k.nama_kategori')
            ->join('kategori k', 'k.id = p.kategori_id', 'left')
            ->where('p.id', $produkId)
            ->get()
            ->getRowArray();

        return $this->respondSuccess($this->formatProduk($created), 'Produk berhasil ditambahkan.', 201);
    }

    public function update($id = null): ResponseInterface
    {
        $produkId    = (int) $id;
        $produkModel = new ProdukModel();
        $existing    = $produkModel->find($produkId);

        if (! $existing) {
            return $this->respondError("Produk dengan ID {$produkId} tidak ditemukan.", 404);
        }

        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $errors = [];

        $kategoriIdRaw = array_key_exists('kategori_id', $payload) ? $payload['kategori_id'] : $existing['kategori_id'];
        $kategoriId    = (! is_bool($kategoriIdRaw) && filter_var($kategoriIdRaw, FILTER_VALIDATE_INT) !== false)
            ? (int) $kategoriIdRaw
            : 0;

        $kode      = strtoupper(trim((string) ($payload['kode_produk'] ?? $existing['kode_produk'])));
        $nama      = trim((string) ($payload['nama_produk'] ?? $existing['nama_produk']));
        $hargaBeli = array_key_exists('harga_beli', $payload) ? $this->parseNonNegativeInt($payload['harga_beli']) : (int) $existing['harga_beli'];
        $hargaJual = array_key_exists('harga_jual', $payload) ? $this->parseNonNegativeInt($payload['harga_jual']) : (int) $existing['harga_jual'];
        $minStok   = array_key_exists('min_stok', $payload) ? $this->parseNonNegativeInt($payload['min_stok']) : (int) $existing['min_stok'];
        $isActive  = array_key_exists('is_active', $payload) ? $this->parseFlag($payload['is_active']) : (int) $existing['is_active'];

        if ($kategoriId < 1 || ! (new KategoriModel())->find($kategoriId)) {
            $errors['kategori_id'] = 'Kategori yang dipilih tidak ditemukan.';
        }
        if ($kode === '' || strlen($kode) > 50) {
            $errors['kode_produk'] = 'Kode produk wajib diisi (maks 50 karakter).';
        }
        if ($nama === '' || strlen($nama) > 200) {
            $errors['nama_produk'] = 'Nama produk wajib diisi (maks 200 karakter).';
        }
        if ($hargaBeli === null) {
            $errors['harga_beli'] = 'Harga beli harus berupa angka >= 0.';
        }
        if ($hargaJual === null) {
            $errors['harga_jual'] = 'Harga jual harus berupa angka >= 0.';
        }
        if ($minStok === null) {
            $errors['min_stok'] = 'Minimum stok harus berupa angka >= 0.';
        }
        if ($isActive === null) {
            $errors['is_active'] = 'Status aktif harus 0 atau 1.';
        }

        $db = Database::connect();
        if (
            ! isset($errors['kode_produk'])
            && $db->table('produk')->where('kode_produk', $kode)->where('id !=', $produkId)->countAllResults() > 0
        ) {
            $errors['kode_produk'] = 'Kode produk sudah digunakan oleh produk lain.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi pembaruan produk gagal.');
        }

        $produkModel->update($produkId, [
            'kategori_id' => $kategoriId,
            'kode_produk' => $kode,
            'nama_produk' => $nama,
            'harga_beli'  => $hargaBeli,
            'harga_jual'  => $hargaJual,
            'min_stok'    => $minStok,
            'is_active'   => $isActive,
        ]);

        $updated = $db->table('produk p')
            ->select('p.*, k.nama_kategori')
            ->join('kategori k', 'k.id = p.kategori_id', 'left')
            ->where('p.id', $produkId)
            ->get()
            ->getRowArray();

        return $this->respondSuccess($this->formatProduk($updated), 'Produk berhasil diperbarui.', 200);
    }

    public function delete($id = null): ResponseInterface
    {
        $produkId    = (int) $id;
        $produkModel = new ProdukModel();
        $existing    = $produkModel->find($produkId);

        if (! $existing) {
            return $this->respondError("Produk dengan ID {$produkId} tidak ditemukan atau sudah dihapus.", 404);
        }

        $produkModel->delete($produkId);
        $deletedRow = $produkModel->withDeleted()->find($produkId);

        return $this->respondSuccess([
            'id'         => $produkId,
            'deleted_at' => (string) ($deletedRow['deleted_at'] ?? date('Y-m-d H:i:s')),
        ], 'Produk berhasil dihapus (soft delete).', 200);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function formatProduk(array $row): array
    {
        $stok    = (int) $row['stok'];
        $minStok = (int) $row['min_stok'];

        return [
            'id'            => (int) $row['id'],
            'kategori_id'   => (int) $row['kategori_id'],
            'nama_kategori' => (string) ($row['nama_kategori'] ?? ''),
            'kode_produk'   => (string) $row['kode_produk'],
            'nama_produk'   => (string) $row['nama_produk'],
            'harga_beli'    => (int) $row['harga_beli'],
            'harga_jual'    => (int) $row['harga_jual'],
            'stok'          => $stok,
            'min_stok'      => $minStok,
            'is_low_stock'  => $stok <= $minStok,
            'is_active'     => (int) $row['is_active'],
            'created_at'    => (string) ($row['created_at'] ?? ''),
            'updated_at'    => (string) ($row['updated_at'] ?? ''),
        ];
    }

    private function parseNonNegativeInt(mixed $value): ?int
    {
        if (is_bool($value) || $value === null || $value === '') {
            return null;
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return null;
        }
        $intVal = (int) $value;

        return $intVal >= 0 ? $intVal : null;
    }

    private function parseFlag(mixed $value): ?int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        if (in_array((string) $value, ['0', '1'], true)) {
            return (int) $value;
        }

        return null;
    }
}
