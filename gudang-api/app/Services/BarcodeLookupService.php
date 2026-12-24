<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\IntegrationLogModel;
use Config\Database;
use Config\Services;
use Throwable;

class BarcodeLookupService
{
    /**
     * Mencari informasi barcode di database lokal terlebih dahulu, lalu bila belum terdaftar
     * (atau forceExternal=true) melakukan panggilan ke Open Food Facts External API v2
     * dengan pencatatan jejak ke integration_logs dan fallback aman saat offline.
     *
     * @return array<string, mixed>
     */
    public function lookup(string $rawBarcode, bool $forceExternal = false): array
    {
        $barcode = strtoupper(trim($rawBarcode));

        if (! preg_match('/^[A-Z0-9\-]{4,50}$/', $barcode)) {
            throw new ApiException(
                'Format kode barcode/SKU tidak valid.',
                422,
                ['kode' => 'Barcode harus terdiri dari 4 sampai 50 karakter alfanumerik atau tanda hubung.']
            );
        }

        $db = Database::connect();
        $localRow = $db->table('produk p')
            ->select('p.id, p.kode_produk, p.nama_produk, p.harga_beli, p.harga_jual, p.stok, p.min_stok, k.nama_kategori')
            ->join('kategori k', 'k.id = p.kategori_id', 'left')
            ->where('p.kode_produk', $barcode)
            ->where('p.deleted_at', null)
            ->get()
            ->getRowArray();

        $localProduct = null;
        if ($localRow) {
            $localProduct = [
                'id'            => (int) $localRow['id'],
                'kode_produk'   => (string) $localRow['kode_produk'],
                'nama_produk'   => (string) $localRow['nama_produk'],
                'nama_kategori' => (string) ($localRow['nama_kategori'] ?? ''),
                'harga_beli'    => (int) $localRow['harga_beli'],
                'harga_jual'    => (int) $localRow['harga_jual'],
                'stok'          => (int) $localRow['stok'],
                'min_stok'      => (int) $localRow['min_stok'],
            ];
        }

        // Jika sudah ada di database lokal dan tidak memaksa lookup eksternal, langsung kembalikan
        if ($localProduct !== null && ! $forceExternal) {
            return [
                'barcode'       => $barcode,
                'local_exists'  => true,
                'local_product' => $localProduct,
                'external'      => [
                    'source'  => 'Open Food Facts',
                    'queried' => false,
                    'found'   => false,
                    'offline' => false,
                    'product' => null,
                ],
            ];
        }

        $external = $this->queryOpenFoodFacts($barcode);

        return [
            'barcode'       => $barcode,
            'local_exists'  => $localProduct !== null,
            'local_product' => $localProduct,
            'external'      => $external,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryOpenFoodFacts(string $barcode): array
    {
        $baseUrl    = rtrim((string) env('OPENFOODFACTS_BASE_URL', 'https://world.openfoodfacts.org/api/v2/product'), '/');
        $timeout    = max(3, (int) env('OPENFOODFACTS_TIMEOUT', 10));
        $targetUrl  = "{$baseUrl}/{$barcode}.json";
        $queryUrl   = "{$targetUrl}?fields=code,product_name,product_name_id,brands,quantity,categories";
        $requestId  = Services::authContext()->getRequestId();
        $startedAt  = microtime(true);

        $httpStatus = 0;
        $found      = false;
        $offline    = false;
        $productOut = null;
        $logSummary = '';

        try {
            $client = Services::curlrequest([
                'timeout'         => $timeout,
                'connect_timeout' => min(6, $timeout),
                'http_errors'     => false,
            ], null, null, false);

            $response   = $client->request('GET', $queryUrl, [
                'headers' => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'SinarNiagaGudangAPI/1.0 (UAS-SIT3)',
                ],
            ]);
            $httpStatus = $response->getStatusCode();
            $decoded    = json_decode((string) $response->getBody(), true);

            if ($httpStatus === 200 && is_array($decoded) && (int) ($decoded['status'] ?? 0) === 1 && is_array($decoded['product'] ?? null)) {
                $p       = $decoded['product'];
                $rawName = trim((string) ($p['product_name_id'] ?? $p['product_name'] ?? ''));
                $brand   = trim((string) ($p['brands'] ?? ''));
                $qty     = trim((string) ($p['quantity'] ?? ''));
                $cats    = trim((string) ($p['categories'] ?? ''));

                // Susun nama saran yang bersih tanpa duplikasi merek
                $suggestedName = $rawName;
                $primaryBrand  = $brand !== '' ? trim(explode(',', $brand)[0]) : '';
                if ($primaryBrand !== '' && $suggestedName !== '' && stripos($suggestedName, $primaryBrand) === false && str_word_count($suggestedName) < 3) {
                    $suggestedName = "{$primaryBrand} {$suggestedName}";
                } elseif ($suggestedName === '' && $primaryBrand !== '') {
                    $suggestedName = $primaryBrand;
                }
                if ($qty !== '' && $suggestedName !== '' && stripos($suggestedName, $qty) === false) {
                    $suggestedName .= " {$qty}";
                }

                if ($suggestedName !== '') {
                    $found      = true;
                    $productOut = [
                        'nama_produk'    => substr($suggestedName, 0, 200),
                        'brand'          => $brand,
                        'kemasan'        => $qty,
                        'kategori_saran' => $cats !== '' ? trim(explode(',', $cats)[0]) : '',
                    ];
                    $logSummary = "[EXTERNAL_API: OpenFoodFacts] Ditemukan barcode {$barcode}: {$productOut['nama_produk']}";
                } else {
                    $logSummary = "[EXTERNAL_API: OpenFoodFacts] Barcode {$barcode} tanpa nama produk";
                }
            } else {
                $logSummary = "[EXTERNAL_API: OpenFoodFacts] Barcode {$barcode} tidak ditemukan (HTTP {$httpStatus})";
            }
        } catch (Throwable $e) {
            $offline    = true;
            $httpStatus = 0;
            $logSummary = "[EXTERNAL_API: OpenFoodFacts_OFFLINE] Gagal menghubungi API untuk barcode {$barcode}: " . substr($e->getMessage(), 0, 120);
            log_message('warning', 'BarcodeLookupService gagal: ' . $e->getMessage());
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        try {
            $logModel = new IntegrationLogModel();
            $logModel->insert([
                'request_id'  => $requestId,
                'direction'   => 'OUTBOUND_WEBHOOK',
                'endpoint'    => substr($targetUrl, 0, 255),
                'method'      => 'GET',
                'http_status' => $httpStatus,
                'duration_ms' => max(0, $durationMs),
                'summary'     => $logSummary,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'BarcodeLookupService gagal mencatat integration_logs: ' . $e->getMessage());
        }

        return [
            'source'  => 'Open Food Facts',
            'queried' => true,
            'found'   => $found,
            'offline' => $offline,
            'product' => $productOut,
        ];
    }
}
