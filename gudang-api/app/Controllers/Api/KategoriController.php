<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\KategoriModel;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class KategoriController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        try {
            $paging = $this->parsePagination(20, 100);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $search = trim((string) ($this->request->getGet('search') ?? ''));
        $db     = Database::connect();

        $countBuilder = $db->table('kategori k');
        if ($search !== '') {
            $countBuilder->groupStart()
                ->like('k.kode_kategori', $search)
                ->orLike('k.nama_kategori', $search)
                ->groupEnd();
        }
        $total = $countBuilder->countAllResults();

        $builder = $db->table('kategori k')
            ->select('k.id, k.kode_kategori, k.nama_kategori, k.created_at, k.updated_at, COUNT(p.id) AS jumlah_produk')
            ->join('produk p', 'p.kategori_id = k.id AND p.deleted_at IS NULL', 'left')
            ->groupBy('k.id');

        if ($search !== '') {
            $builder->groupStart()
                ->like('k.kode_kategori', $search)
                ->orLike('k.nama_kategori', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('k.nama_kategori', 'ASC')
            ->limit($paging['per_page'], $paging['offset'])
            ->get()
            ->getResultArray();

        $data = array_map(static fn (array $row): array => [
            'id'            => (int) $row['id'],
            'kode_kategori' => (string) $row['kode_kategori'],
            'nama_kategori' => (string) $row['nama_kategori'],
            'jumlah_produk' => (int) $row['jumlah_produk'],
            'created_at'    => (string) ($row['created_at'] ?? ''),
            'updated_at'    => (string) ($row['updated_at'] ?? ''),
        ], $rows);

        return $this->respondSuccess(
            $data,
            'Daftar kategori berhasil diambil.',
            200,
            $this->buildPaginationMeta($paging['page'], $paging['per_page'], $total)
        );
    }

    public function create(): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $kode = strtoupper(trim((string) ($payload['kode_kategori'] ?? '')));
        $nama = trim((string) ($payload['nama_kategori'] ?? ''));

        $errors = [];
        if ($kode === '' || strlen($kode) > 30) {
            $errors['kode_kategori'] = 'Kode kategori wajib diisi (maks 30 karakter).';
        }
        if ($nama === '' || strlen($nama) > 100) {
            $errors['nama_kategori'] = 'Nama kategori wajib diisi (maks 100 karakter).';
        }

        $model = new KategoriModel();
        if (! isset($errors['kode_kategori']) && $model->where('kode_kategori', $kode)->first()) {
            $errors['kode_kategori'] = 'Kode kategori sudah digunakan.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi data kategori gagal.');
        }

        $id      = (int) $model->insert(['kode_kategori' => $kode, 'nama_kategori' => $nama]);
        $created = $model->find($id);

        return $this->respondSuccess([
            'id'            => (int) $created['id'],
            'kode_kategori' => (string) $created['kode_kategori'],
            'nama_kategori' => (string) $created['nama_kategori'],
            'created_at'    => (string) $created['created_at'],
            'updated_at'    => (string) $created['updated_at'],
        ], 'Kategori berhasil ditambahkan.', 201);
    }

    public function update($id = null): ResponseInterface
    {
        $kategoriId = (int) $id;
        $model      = new KategoriModel();
        $existing   = $model->find($kategoriId);

        if (! $existing) {
            return $this->respondError("Kategori dengan ID {$kategoriId} tidak ditemukan.", 404);
        }

        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $kode = strtoupper(trim((string) ($payload['kode_kategori'] ?? $existing['kode_kategori'])));
        $nama = trim((string) ($payload['nama_kategori'] ?? $existing['nama_kategori']));

        $errors = [];
        if ($kode === '' || strlen($kode) > 30) {
            $errors['kode_kategori'] = 'Kode kategori wajib diisi (maks 30 karakter).';
        }
        if ($nama === '' || strlen($nama) > 100) {
            $errors['nama_kategori'] = 'Nama kategori wajib diisi (maks 100 karakter).';
        }

        if (
            ! isset($errors['kode_kategori'])
            && $model->where('kode_kategori', $kode)->where('id !=', $kategoriId)->first()
        ) {
            $errors['kode_kategori'] = 'Kode kategori sudah digunakan oleh kategori lain.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi pembaruan kategori gagal.');
        }

        $model->update($kategoriId, [
            'kode_kategori' => $kode,
            'nama_kategori' => $nama,
        ]);
        $updated = $model->find($kategoriId);

        return $this->respondSuccess([
            'id'            => (int) $updated['id'],
            'kode_kategori' => (string) $updated['kode_kategori'],
            'nama_kategori' => (string) $updated['nama_kategori'],
            'created_at'    => (string) $updated['created_at'],
            'updated_at'    => (string) $updated['updated_at'],
        ], 'Kategori berhasil diperbarui.', 200);
    }

    public function delete($id = null): ResponseInterface
    {
        $kategoriId = (int) $id;
        $model      = new KategoriModel();
        $existing   = $model->find($kategoriId);

        if (! $existing) {
            return $this->respondError("Kategori dengan ID {$kategoriId} tidak ditemukan.", 404);
        }

        $db           = Database::connect();
        $productCount = $db->table('produk')->where('kategori_id', $kategoriId)->countAllResults();

        if ($productCount > 0) {
            return $this->respondError(
                "Kategori tidak dapat dihapus karena masih digunakan oleh {$productCount} produk.",
                409,
                ['kategori_id' => 'Masih terdapat produk yang terhubung ke kategori ini.']
            );
        }

        $model->delete($kategoriId);

        return $this->respondSuccess(['id' => $kategoriId], 'Kategori berhasil dihapus.', 200);
    }
}
