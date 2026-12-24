<?php

namespace Tests\Feature;

use App\Database\Seeds\DemoSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

/**
 * Automated Contract & Integration Verification Suite untuk gudang-api (/api/v1/*).
 *
 * @internal
 */
final class ApiIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    private function apiRequest(
        string $method,
        string $uri,
        ?array $body = null,
        ?string $token = null,
        array $extraHeaders = []
    ): TestResponse {
        $headers = array_merge(['Accept' => 'application/json'], $extraHeaders);
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $this->withHeaders($headers);

        if ($body !== null) {
            $this->withBodyFormat('json');

            return $this->call(strtolower($method), $uri, $body);
        }

        $this->withBody('');

        return $this->call(strtolower($method), $uri);
    }

    private function loginAs(string $email, string $password = 'password123'): string
    {
        $response = $this->apiRequest('POST', '/api/v1/auth/login', [
            'email'    => $email,
            'password' => $password,
        ]);

        $response->assertStatus(200);
        $json = json_decode($response->getJSON(), true);
        $this->assertNotEmpty($json['data']['token'] ?? null);

        return (string) $json['data']['token'];
    }

    private function assertJsonEnvelope(TestResponse $response, int $expectedCode, bool $expectedStatus): array
    {
        $response->assertStatus($expectedCode);
        $rawBody = (string) $response->response()->getBody();
        $this->assertStringNotContainsString('<!DOCTYPE html', $rawBody);
        $this->assertStringNotContainsString('<html', $rawBody);

        $json = json_decode($rawBody, true);
        $this->assertIsArray($json, 'Response body wajib JSON valid: ' . $rawBody);

        foreach (['code', 'status', 'message', 'data', 'errors', 'meta'] as $key) {
            $this->assertArrayHasKey($key, $json);
        }

        $this->assertSame($expectedCode, $json['code']);
        $this->assertSame($expectedStatus, $json['status']);
        $this->assertNotEmpty($json['message']);

        return $json;
    }

    /**
     * Test 1: Auth Lifecycle
     * Login valid (200), login salah (401), akses tanpa token (401), logout memutus token (401).
     */
    public function testAuthLifecycle(): void
    {
        // Login valid
        $loginRes  = $this->apiRequest('POST', '/api/v1/auth/login', [
            'email'    => 'kasir@gudang.com',
            'password' => 'password123',
        ]);
        $loginJson = $this->assertJsonEnvelope($loginRes, 200, true);
        $token     = (string) $loginJson['data']['token'];
        $this->assertSame(100, strlen($token));
        $this->assertSame('kasir', $loginJson['data']['user']['role']);

        // Login password salah -> 401
        $badLogin = $this->apiRequest('POST', '/api/v1/auth/login', [
            'email'    => 'kasir@gudang.com',
            'password' => 'salah-banget',
        ]);
        $this->assertJsonEnvelope($badLogin, 401, false);

        // Akses endpoint terproteksi tanpa token -> 401
        $noTokenRes = $this->apiRequest('GET', '/api/v1/auth/me');
        $this->assertJsonEnvelope($noTokenRes, 401, false);

        // Akses /auth/me dengan token valid -> 200
        $meRes  = $this->apiRequest('GET', '/api/v1/auth/me', null, $token);
        $meJson = $this->assertJsonEnvelope($meRes, 200, true);
        $this->assertSame('kasir@gudang.com', $meJson['data']['email']);

        // Logout -> 200 & revoke token
        $logoutRes  = $this->apiRequest('POST', '/api/v1/auth/logout', [], $token);
        $logoutJson = $this->assertJsonEnvelope($logoutRes, 200, true);
        $this->assertNotEmpty($logoutJson['data']['revoked_at']);

        // Akses ulang dengan token yang sudah di-logout -> 401
        $afterLogoutRes = $this->apiRequest('GET', '/api/v1/auth/me', null, $token);
        $this->assertJsonEnvelope($afterLogoutRes, 401, false);
    }

    /**
     * Test 2: RBAC Enforcement
     * Akun kasir mencoba POST /api/v1/produk atau POST /api/v1/transaksi/{id}/void wajib ditolak (403).
     * Akun admin_gudang mencoba checkout / void wajib ditolak (403).
     */
    public function testRbacEnforcement(): void
    {
        $kasirToken = $this->loginAs('kasir@gudang.com');
        $adminToken = $this->loginAs('admin@gudang.com');

        // Kasir dilarang membuat produk
        $createProdRes = $this->apiRequest('POST', '/api/v1/produk', [
            'kategori_id' => 1,
            'kode_produk' => 'PRD-FORBID',
            'nama_produk' => 'Produk Ilegal Kasir',
            'harga_beli'  => 5000,
            'harga_jual'  => 8000,
            'stok'        => 10,
        ], $kasirToken);
        $this->assertJsonEnvelope($createProdRes, 403, false);

        // Kasir dilarang melakukan void transaksi
        $kasirVoidRes = $this->apiRequest('POST', '/api/v1/transaksi/1/void', [
            'alasan' => 'Coba void sebagai kasir',
        ], $kasirToken);
        $this->assertJsonEnvelope($kasirVoidRes, 403, false);

        // Kasir dilarang melihat log integrasi & mutasi stok manual
        $this->assertJsonEnvelope($this->apiRequest('GET', '/api/v1/logs/integration', null, $kasirToken), 403, false);
        $this->assertJsonEnvelope($this->apiRequest('POST', '/api/v1/stok/mutasi', [
            'produk_id'     => 1,
            'tipe'          => 'IN',
            'qty_perubahan' => 5,
        ], $kasirToken), 403, false);

        // Admin gudang dilarang checkout POS & dilarang void transaksi
        $adminCheckoutRes = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'TUNAI',
            'bayar'        => 100000,
            'items'        => [['produk_id' => 1, 'qty' => 1]],
        ], $adminToken, ['Idempotency-Key' => 'admin-forbid-checkout-001']);
        $this->assertJsonEnvelope($adminCheckoutRes, 403, false);

        $adminVoidRes = $this->apiRequest('POST', '/api/v1/transaksi/1/void', [], $adminToken);
        $this->assertJsonEnvelope($adminVoidRes, 403, false);
    }

    /**
     * Test 3: Multi-Item Checkout Sukses (201)
     * Stok berkurang tepat, stok_mutasi (OUT) tercatat, integration_logs (INBOUND_API & OUTBOUND_WEBHOOK) tercatat.
     */
    public function testMultiItemCheckoutSuccessAndAuditTrail(): void
    {
        $kasirToken = $this->loginAs('kasir@gudang.com');

        $produkA = $this->db->table('produk')->where('kode_produk', 'PRD-001')->get()->getRowArray();
        $produkB = $this->db->table('produk')->where('kode_produk', 'PRD-004')->get()->getRowArray();
        $stokABefore = (int) $produkA['stok'];
        $stokBBefore = (int) $produkB['stok'];

        $expectedTotal = ((int) $produkA['harga_jual'] * 2) + ((int) $produkB['harga_jual'] * 1);

        $res = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'TUNAI',
            'bayar'        => $expectedTotal + 42000,
            'items'        => [
                ['produk_id' => (int) $produkA['id'], 'qty' => 2],
                ['produk_id' => (int) $produkB['id'], 'qty' => 1],
            ],
        ], $kasirToken, ['Idempotency-Key' => 'checkout-multi-item-001']);

        $json = $this->assertJsonEnvelope($res, 201, true);
        $trx  = $json['data'];

        $this->assertSame('PAID', $trx['status']);
        $this->assertSame(3, $trx['total_item']);
        $this->assertSame($expectedTotal, $trx['total_harga']);
        $this->assertSame(42000, $trx['kembalian']);
        $this->assertCount(2, $trx['items']);

        // Verifikasi pengurangan stok tepat
        $produkAAfter = $this->db->table('produk')->where('id', (int) $produkA['id'])->get()->getRowArray();
        $produkBAfter = $this->db->table('produk')->where('id', (int) $produkB['id'])->get()->getRowArray();
        $this->assertSame($stokABefore - 2, (int) $produkAAfter['stok']);
        $this->assertSame($stokBBefore - 1, (int) $produkBAfter['stok']);

        // Verifikasi buku besar stok_mutasi (OUT)
        $mutasiOut = $this->db->table('stok_mutasi')
            ->where('referensi_kode', $trx['kode_transaksi'])
            ->where('tipe', 'OUT')
            ->get()
            ->getResultArray();
        $this->assertCount(2, $mutasiOut);

        // Verifikasi integration_logs mencatat INBOUND_API dan OUTBOUND_WEBHOOK (PRD-004 low-stock)
        $inboundCount = $this->db->table('integration_logs')
            ->where('direction', 'INBOUND_API')
            ->where('endpoint', '/api/v1/transaksi')
            ->where('http_status', 201)
            ->countAllResults();
        $this->assertGreaterThanOrEqual(1, $inboundCount);

        $webhookCount = $this->db->table('integration_logs')
            ->where('direction', 'OUTBOUND_WEBHOOK')
            ->like('summary', 'PRD-004')
            ->countAllResults();
        $this->assertGreaterThanOrEqual(1, $webhookCount);
    }

    /**
     * Test 4: Idempotency Replay Test
     * Mengirim ulang checkout dengan Idempotency-Key sama mengembalikan 200 ("Idempotent replay")
     * dan tidak memotong stok kedua kali.
     */
    public function testIdempotencyReplayDoesNotDeductStockTwice(): void
    {
        $kasirToken = $this->loginAs('kasir@gudang.com');

        $produk     = $this->db->table('produk')->where('kode_produk', 'PRD-001')->get()->getRowArray();
        $stokBefore = (int) $produk['stok'];
        $idemKey    = 'idem-replay-test-uuid-001';
        $payload    = [
            'metode_bayar' => 'QRIS',
            'items'        => [
                ['produk_id' => (int) $produk['id'], 'qty' => 3],
            ],
        ];

        // Request pertama -> 201 Created
        $firstRes  = $this->apiRequest('POST', '/api/v1/transaksi', $payload, $kasirToken, ['Idempotency-Key' => $idemKey]);
        $firstJson = $this->assertJsonEnvelope($firstRes, 201, true);

        // Request kedua dengan Idempotency-Key identik -> 200 OK Idempotent replay
        $secondRes  = $this->apiRequest('POST', '/api/v1/transaksi', $payload, $kasirToken, ['Idempotency-Key' => $idemKey]);
        $secondJson = $this->assertJsonEnvelope($secondRes, 200, true);

        $this->assertSame('Idempotent replay', $secondJson['message']);
        $this->assertTrue($secondJson['meta']['idempotent_replay'] ?? false);
        $this->assertSame($firstJson['data']['id'], $secondJson['data']['id']);
        $this->assertSame($firstJson['data']['kode_transaksi'], $secondJson['data']['kode_transaksi']);

        // Stok hanya terpotong 1 kali (3 unit, bukan 6 unit)
        $produkAfter = $this->db->table('produk')->where('id', (int) $produk['id'])->get()->getRowArray();
        $this->assertSame($stokBefore - 3, (int) $produkAfter['stok']);

        $trxCount = $this->db->table('transaksi_header')->where('idempotency_key', $idemKey)->countAllResults();
        $this->assertSame(1, $trxCount);
    }

    /**
     * Test 5: Atomic Rollback Test
     * Keranjang berisi 2 produk (produk A stok cukup, produk B stok kurang) wajib gagal (409)
     * dan stok produk A tetap utuh (tidak ikut terpotong).
     */
    public function testAtomicRollbackWhenSecondItemLacksStock(): void
    {
        $kasirToken = $this->loginAs('kasir@gudang.com');

        $produkA      = $this->db->table('produk')->where('kode_produk', 'PRD-001')->get()->getRowArray();
        $produkB      = $this->db->table('produk')->where('kode_produk', 'PRD-004')->get()->getRowArray();
        $stokABefore  = (int) $produkA['stok'];
        $stokBBefore  = (int) $produkB['stok'];
        $trxBefore    = $this->db->table('transaksi_header')->countAllResults();
        $mutasiBefore = $this->db->table('stok_mutasi')->countAllResults();

        $res = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'TUNAI',
            'bayar'        => 10000000,
            'items'        => [
                ['produk_id' => (int) $produkA['id'], 'qty' => 5], // stok cukup
                ['produk_id' => (int) $produkB['id'], 'qty' => $stokBBefore + 50], // stok kurang!
            ],
        ], $kasirToken, ['Idempotency-Key' => 'atomic-rollback-test-001']);

        $json = $this->assertJsonEnvelope($res, 409, false);
        $this->assertSame((int) $produkB['id'], $json['errors']['produk_id']);
        $this->assertSame($stokBBefore, $json['errors']['stok_tersedia']);

        // Stok produk A wajib tetap utuh (tidak ikut terpotong)
        $produkAAfter = $this->db->table('produk')->where('id', (int) $produkA['id'])->get()->getRowArray();
        $produkBAfter = $this->db->table('produk')->where('id', (int) $produkB['id'])->get()->getRowArray();
        $this->assertSame($stokABefore, (int) $produkAAfter['stok']);
        $this->assertSame($stokBBefore, (int) $produkBAfter['stok']);

        // Tidak ada transaksi maupun mutasi tersimpan
        $this->assertSame($trxBefore, $this->db->table('transaksi_header')->countAllResults());
        $this->assertSame($mutasiBefore, $this->db->table('stok_mutasi')->countAllResults());
    }

    /**
     * Test 6: Void Transaksi oleh Supervisor
     * Mengubah status PAID -> VOID, mengembalikan stok seluruh item, dan mencatat VOID_RETURN di stok_mutasi.
     */
    public function testSupervisorVoidRestoresStockAndWritesVoidReturn(): void
    {
        $kasirToken      = $this->loginAs('kasir@gudang.com');
        $supervisorToken = $this->loginAs('supervisor@gudang.com');

        $produkA     = $this->db->table('produk')->where('kode_produk', 'PRD-001')->get()->getRowArray();
        $produkB     = $this->db->table('produk')->where('kode_produk', 'PRD-002')->get()->getRowArray();
        $stokABefore = (int) $produkA['stok'];
        $stokBBefore = (int) $produkB['stok'];

        // Checkout oleh kasir
        $checkoutRes  = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'TRANSFER',
            'items'        => [
                ['produk_id' => (int) $produkA['id'], 'qty' => 4],
                ['produk_id' => (int) $produkB['id'], 'qty' => 3],
            ],
        ], $kasirToken, ['Idempotency-Key' => 'void-flow-test-001']);
        $checkoutJson = $this->assertJsonEnvelope($checkoutRes, 201, true);
        $trxId        = (int) $checkoutJson['data']['id'];
        $kodeTrx      = (string) $checkoutJson['data']['kode_transaksi'];

        // Pastikan stok benar-benar berkurang dulu
        $this->assertSame($stokABefore - 4, (int) $this->db->table('produk')->where('id', (int) $produkA['id'])->get()->getRowArray()['stok']);
        $this->assertSame($stokBBefore - 3, (int) $this->db->table('produk')->where('id', (int) $produkB['id'])->get()->getRowArray()['stok']);

        // Void oleh supervisor -> 200 OK
        $voidRes  = $this->apiRequest('POST', "/api/v1/transaksi/{$trxId}/void", [
            'alasan' => 'Pelanggan membatalkan pesanan',
        ], $supervisorToken);
        $voidJson = $this->assertJsonEnvelope($voidRes, 200, true);
        $this->assertSame('VOID', $voidJson['data']['status']);
        $this->assertCount(2, $voidJson['data']['returned_items']);

        // Verifikasi stok kembali persis seperti sebelum checkout
        $this->assertSame($stokABefore, (int) $this->db->table('produk')->where('id', (int) $produkA['id'])->get()->getRowArray()['stok']);
        $this->assertSame($stokBBefore, (int) $this->db->table('produk')->where('id', (int) $produkB['id'])->get()->getRowArray()['stok']);

        // Verifikasi catatan VOID_RETURN di stok_mutasi
        $voidReturns = $this->db->table('stok_mutasi')
            ->where('referensi_kode', $kodeTrx)
            ->where('tipe', 'VOID_RETURN')
            ->get()
            ->getResultArray();
        $this->assertCount(2, $voidReturns);

        // Void kedua kali wajib ditolak 409 Conflict
        $doubleVoidRes = $this->apiRequest('POST', "/api/v1/transaksi/{$trxId}/void", [], $supervisorToken);
        $this->assertJsonEnvelope($doubleVoidRes, 409, false);
    }

    /**
     * Test 7: Skenario Negatif & Validasi Kontrak (400, 404, 409, 422) tanpa HTML stack trace.
     */
    public function testNegativeValidationAndErrorContractResponses(): void
    {
        $kasirToken = $this->loginAs('kasir@gudang.com');
        $adminToken = $this->loginAs('admin@gudang.com');

        // 400: Checkout tanpa header Idempotency-Key
        $noIdemRes = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'TUNAI',
            'bayar'        => 100000,
            'items'        => [['produk_id' => 1, 'qty' => 1]],
        ], $kasirToken);
        $this->assertJsonEnvelope($noIdemRes, 400, false);

        // 422: Checkout dengan qty = 0 dan metode bayar tidak valid
        $badPayloadRes  = $this->apiRequest('POST', '/api/v1/transaksi', [
            'metode_bayar' => 'CRYPTO',
            'bayar'        => 100000,
            'items'        => [['produk_id' => 1, 'qty' => 0]],
        ], $kasirToken, ['Idempotency-Key' => 'bad-payload-422-001']);
        $badPayloadJson = $this->assertJsonEnvelope($badPayloadRes, 422, false);
        $this->assertArrayHasKey('metode_bayar', $badPayloadJson['errors']);
        $this->assertArrayHasKey('items.0.qty', $badPayloadJson['errors']);

        // 404: Produk tidak ditemukan
        $notFoundRes = $this->apiRequest('GET', '/api/v1/produk/999999', null, $kasirToken);
        $this->assertJsonEnvelope($notFoundRes, 404, false);

        // 409: Hapus kategori yang masih memiliki produk (ON DELETE RESTRICT)
        $kat = $this->db->table('kategori')->where('kode_kategori', 'KAT-MNM')->get()->getRowArray();
        $delKatRes = $this->apiRequest('DELETE', '/api/v1/kategori/' . (int) $kat['id'], null, $adminToken);
        $this->assertJsonEnvelope($delKatRes, 409, false);
    }

    /**
     * Test 8: Barcode Lookup Endpoint (Lokal, Validasi 422, dan Auth 401).
     */
    public function testBarcodeLookupLocalDetectionAndValidation(): void
    {
        $adminToken = $this->loginAs('admin@gudang.com');

        // 401: Tanpa token ditolak
        $unauthRes = $this->apiRequest('GET', '/api/v1/produk/barcode/PRD-001');
        $this->assertJsonEnvelope($unauthRes, 401, false);

        // 200: Produk sudah terdaftar di gudang terdeteksi secara lokal
        $localRes  = $this->apiRequest('GET', '/api/v1/produk/barcode/PRD-001', null, $adminToken);
        $localJson = $this->assertJsonEnvelope($localRes, 200, true);
        $this->assertTrue($localJson['data']['local_exists']);
        $this->assertSame('PRD-001', $localJson['data']['local_product']['kode_produk']);

        // 422: Format barcode terlalu pendek (< 4 karakter)
        $invalidRes  = $this->apiRequest('GET', '/api/v1/produk/barcode/AB', null, $adminToken);
        $invalidJson = $this->assertJsonEnvelope($invalidRes, 422, false);
        $this->assertArrayHasKey('kode', $invalidJson['errors']);
    }
}
