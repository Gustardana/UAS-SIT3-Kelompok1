# Laporan Pengujian Integrasi, Sistem, Fault Injection & Regresi (`TEST_REPORT.md`)

**Proyek:** Sistem Informasi Terintegrasi Dual-App CodeIgniter 4 (`gudang-api` :8080 & `kasir-web` :8081)  
**Tim Penyusun:** Kelompok 1 — Ketua: **Muhammad Gusti Rivaldi** (`23220006`), Anggota: **Reza Dwi Maulana** (`23220378`)  
**Tahap RAD:** Tahap 6 (Pengujian Integrasi, Sistem, Fault Injection & Regresi - Pendekatan *Big Bang Hibrida*)  
**Tanggal Pengujian:** 19 Desember 2026  
**Lingkungan Uji:** Windows 11, PHP `8.2.4`, Composer `2.10.2`, CodeIgniter `v4.7.7`, MariaDB `10.4.28` (`db_gudang`), PHPUnit `10.5.67`

---

## 1. Ringkasan Eksekutif Hasil Pengujian

| Kategori Pengujian | Total Kasus | Lulus (`PASS`) | Gagal (`FAIL`) | Blocker / Critical Bug |
| :--- | :---: | :---: | :---: | :---: |
| **A. End-to-End Smoke Test (`kasir-web` <-> `gudang-api`)** | 4 | 4 | 0 | 0 |
| **B. Black-Box Testing (BVA, Equivalence Partitioning & XSS)** | 8 | 8 | 0 | 0 |
| **C. Fault Injection & Resilience Testing** | 3 | 3 | 0 | 0 |
| **D. Automated Regression Testing (`php spark test`)** | 12 (361 assertions) | 12 | 0 | 0 |
| **Total Keseluruhan** | **27** | **27 (100%)** | **0** | **0** |

**Keputusan Quality Gate Tahap 6:** **PASS** (0 *critical/blocker bug*, seluruh skenario integrasi, batas nilai, keamanan XSS, *fault injection*, dan regresi PHPUnit berstatus 100% lulus).

---

## 2. Detail Hasil Pengujian

### 2.1 Suite A: End-to-End Smoke Test (`kasir-web :8081` <-> `gudang-api :8080`)

| ID | Skenario Uji | Input / Langkah Eksekusi | Hasil Diharapkan | Hasil Aktual (Bukti Pengujian) | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **E2E-01** | Admin tambah produk baru & logout | Login `admin@gudang.com` di `/login` -> `POST /produk/store` (`PRD-E2E-01`, `Kopi Robusta E2E`, `harga_beli: 12000`, `harga_jual: 20000`, `stok: 10`, `min_stok: 3`) -> `POST /logout` | Produk tersimpan di `db_gudang` (`stok=10`, `min_stok=3`), tampil di `/produk`, logout mengarahkan ke `/login` | `produk_id=16`, `stok=10`, `min_stok=3` terverifikasi di MySQL & HTML `/produk`, logout redirect ke `http://localhost:8081/login` | **PASS** |
| **E2E-02** | Kasir checkout 8 unit via POS Cart -> Struk 80mm | Login `kasir@gudang.com` -> buka `/pos` -> kirim `POST /pos/checkout` (`PRD-E2E-01`, `qty: 8`, `TUNAI`, `bayar: 200000`, header `Idempotency-Key` sesi POS) | Redirect ke `/transaksi/struk/{id}`, kontainer `struk-paper` 80mm menampilkan item, total `Rp 160.000`, kembalian `Rp 40.000` | HTTP `200` pada `/transaksi/struk/1`, HTML `struk-paper` memuat `Kopi Robusta E2E`, `Rp 160.000`, dan kembalian `Rp 40.000` | **PASS** |
| **E2E-03** | Verifikasi potong stok, buku besar mutasi & Low-Stock Webhook | Cek langsung tabel `produk`, `stok_mutasi`, dan `integration_logs` di `db_gudang` pasca checkout `E2E-02` | Stok `PRD-E2E-01` tersisa `2`, `stok_mutasi` mencatat `OUT (-8, 10 -> 2)`, `integration_logs` mencatat `OUTBOUND_WEBHOOK` karena `2 <= 3` | `produk.stok=2`, `stok_mutasi` mencatat `tipe=OUT`, `qty_perubahan=-8` (`10 -> 2`), `integration_logs` `#18` mencatat `OUTBOUND_WEBHOOK` (`[SIMULASI_OFFLINE] Low-Stock Alert: Kopi Robusta E2E (PRD-E2E-01) stok=2 <= min_stok=3`) | **PASS** |
| **E2E-04** | Supervisor pantau log & lakukan Void transaksi | Login `supervisor@gudang.com` -> buka `/logs` -> kirim `POST /transaksi/1/void` | Halaman `/logs` menampilkan `OUTBOUND_WEBHOOK`, status transaksi menjadi `VOID`, stok kembali `10`, dan `stok_mutasi` mencatat `VOID_RETURN (+8)` | `/logs` HTTP `200` menampilkan `OUTBOUND_WEBHOOK` `PRD-E2E-01`, `transaksi_header.status='VOID'`, `produk.stok=10`, `stok_mutasi` mencatat `VOID_RETURN` (`+8`, `2 -> 10`) | **PASS** |

---

### 2.2 Suite B: Black-Box Testing (Equivalence Partitioning, BVA & Keamanan XSS)

| ID | Kategori / Kelas Uji | Input Uji | Hasil Diharapkan | Hasil Aktual (Bukti Pengujian) | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-01** | BVA (Batas Bawah Invalid) | Checkout `qty = 0` | Ditolak `422 Unprocessable Entity` dengan error `items.0.qty`, stok tidak berubah | HTTP `422`, `message="Validasi payload checkout gagal."`, `errors["items.0.qty"]` terisi | **PASS** |
| **BB-02** | EP (Partisi Negatif) | Checkout `qty = -1` | Ditolak `422 Unprocessable Entity` dengan error `items.0.qty`, stok tidak berubah | HTTP `422`, `message="Validasi payload checkout gagal."`, `errors["items.0.qty"]` terisi | **PASS** |
| **BB-03** | BVA (Batas Tepat Habis) | Checkout `PRD-E2E-01` dengan `qty = stok` (`10 == 10`, `QRIS`) | Berhasil `201 Created`, stok berkurang tepat menjadi `0` | HTTP `201`, `produk.stok=0` (kemudian di-void kembali ke `10` untuk uji lanjutan) | **PASS** |
| **BB-04** | BVA (Batas Atas + 1) | Checkout `PRD-E2E-01` dengan `qty = stok + 1` (`11 > 10`) | Ditolak `409 Conflict` berisi detail `stok_tersedia: 10`, stok tetap utuh `10` | HTTP `409`, `errors.stok_tersedia=10`, `produk.stok` tetap `10`, pesan stok tidak mencukupi jelas | **PASS** |
| **BB-05** | EP (Pembayaran Kurang) | Checkout `PRD-E2E-01` (`qty = 2`, total `Rp 40.000`, `TUNAI`, `bayar = 30000`) | Ditolak `409 Conflict` (`kurang: 10000`), stok tetap utuh `10` | HTTP `409`, `errors.kurang=10000`, `produk.stok` tetap `10` | **PASS** |
| **BB-06** | Boundary Data Kosong (`0 data`) | Seluruh produk di-soft-delete sementara -> akses `GET /api/v1/produk`, `GET /produk`, dan `GET /pos` | API mengembalikan array kosong `[]`, halaman `/produk` & `/pos` menampilkan *empty state* bersih (HTTP `200`, tanpa error PHP) | API `total=0`, `/produk` HTTP `200` (*"Belum ada data produk sesuai filter."*), `/pos` HTTP `200` (*"Belum ada produk aktif tersedia"*) | **PASS** |
| **BB-07** | Boundary Data Tunggal (`1 data`) | Hanya tepat 1 produk aktif (`PRD-E2E-01`) -> akses `GET /api/v1/produk`, `GET /produk`, dan `GET /pos` | API mengembalikan 1 item, pagination bersih tanpa error, kedua halaman render HTTP `200` | API `total=1`, `/produk` HTTP `200` menampilkan `PRD-E2E-01`, `/pos` HTTP `200` menampilkan `PRD-E2E-01` | **PASS** |
| **BB-08** | Keamanan Anti-XSS | Admin menambahkan produk `PRD-XSS-01` bernama `Snack <script>alert(1)</script> Aman` -> cek output HTML `/produk` & `/pos` | Tag `<script>` mentah tidak boleh muncul di HTML; wajib ter-escape menjadi `&lt;script&gt;alert(1)&lt;/script&gt;` via `esc()` | `raw_script_found=NO`, `escaped_rendered=YES` pada halaman `/produk` maupun `/pos` | **PASS** |

---

### 2.3 Suite C: Fault Injection & Resilience Testing

| ID | Skenario Fault Injection | Kondisi / Gangguan Disuntikkan | Hasil Diharapkan | Hasil Aktual (Bukti Pengujian) | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **FI-01** | **Double Submit Checkout** | Mengirim `POST /pos/checkout` dua kali berturut-turut dengan `Idempotency-Key` identik (`fi-double-submit-kasir-001`, beli `3` unit `PRD-E2E-01`) | Hanya tercipta **1** transaksi di `transaksi_header` dan stok terpotong **1 kali** (`10 -> 7`), request kedua diarahkan ke struk transaksi yang sama | `trx_count=1`, `produk.stok` berubah `10 -> 7` (bukan `4`), kedua respons mengarah ke `/transaksi/struk/3` | **PASS** |
| **FI-02** | **Expired / Revoked Token** | Saat `supervisor` aktif login di `kasir-web`, seluruh baris `user_tokens` di-revoke langsung via SQL (`UPDATE user_tokens SET revoked_at = NOW()`) -> akses `/dashboard` & `/produk` | `ApiClient` mendeteksi HTTP `401`, otomatis membersihkan session lokal, dan `kasir-web` me-redirect ke `/login` | `GET /dashboard` mengembalikan `302 -> /login`; akses lanjutan `/produk` otomatis diarahkan ke `http://localhost:8081/login` | **PASS** |
| **FI-03** | **Server Down (`gudang-api` Mati)** | Saat `supervisor` sedang login aktif di `kasir-web`, proses server `gudang-api` dihentikan paksa -> akses `GET /dashboard`, `GET /produk`, dan kirim `POST /pos/checkout` | Aplikasi tidak crash (tanpa `Whoops!` / Fatal error PHP), topbar menampilkan `Gudang API: Offline`, dan muncul alert ramah *"Koneksi ke Server Gudang sedang terganggu. Silakan coba beberapa saat lagi."* | `GET /dashboard`: HTTP `200` (`2.22s`, Offline + Alert ramah); `GET /produk`: HTTP `200` (`6.58s`, Offline + Alert ramah); `POST /pos/checkout`: HTTP `303 -> /pos` HTTP `200` (Offline + Alert ramah); `no_php_crash=YES` | **PASS** |

---

## 3. Catatan Perbaikan & Optimasi Resilience Selama Tahap 6

Selama eksekusi *Fault Injection* (`FI-03`), ditemukan peluang peningkatan kinerja saat `gudang-api` tidak dapat dijangkau:
- **Temuan:** Halaman yang memanggil lebih dari satu endpoint secara berurutan (`DashboardController`, `PosController`, `ProdukController`, `StokController`) sebelumnya tetap memanggil endpoint kedua serta `healthCheck()` di `layoutData()` meskipun panggilan pertama sudah gagal `service_unavailable`, sehingga waktu tunggu saat server mati bertambah berlipat.
- **Perbaikan Diterapkan:** Menambahkan helper `BaseWebController::offlineHealth()` dan mekanisme *offline short-circuit* pada seluruh controller `kasir-web` (`DashboardController`, `PosController`, `ProdukController`, `StokController`, `KategoriController`, `TransaksiController`, `LogController`).
- **Dampak Terukur:** Waktu muat `/dashboard` saat `gudang-api` mati turun menjadi **`2.22 detik`** (dari ~8 detik) dan halaman `/produk` menjadi **`6.58 detik`** (hanya 1 siklus retry, tanpa panggilan sekunder yang sia-sia).

---

## 4. Hasil Regression Testing

Setelah perbaikan *offline short-circuit* diterapkan pada `kasir-web`, seluruh pengujian regresi dijalankan ulang secara menyeluruh:
1. **PHP Syntax Lint Controller `kasir-web`:** `11/11` controller (`0` error).
2. **Ulangi Live Smoke Test + Black-Box + Fault Injection (`E2E-01` s.d. `FI-02`):** `14/14 PASS` (`0` regresi).
3. **Automated Feature & Unit Tests (`gudang-api` — `php spark test --testdox`):**

```text
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.2.4
Configuration: D:\UAS-SIT3-Kelompok1\gudang-api\phpunit.dist.xml

............                                                      12 / 12 (100%)

Time: 00:02.184, Memory: 16.00 MB

Api Integration (Tests\Feature\ApiIntegration)
 ✔ Auth lifecycle
 ✔ Rbac enforcement
 ✔ Multi item checkout success and audit trail
 ✔ Idempotency replay does not deduct stock twice
 ✔ Atomic rollback when second item lacks stock
 ✔ Supervisor void restores stock and writes void return
 ✔ Negative validation and error contract responses

Example Database
 ✔ Model find all
 ✔ Soft delete leaves row

Example Session
 ✔ Session simple

Health
 ✔ Is defined app path
 ✔ Base url has been set

OK (12 tests, 361 assertions)
```
