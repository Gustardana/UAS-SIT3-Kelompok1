# Panduan Pengguna & Presentasi Demo (`USER_MANUAL.md`)

## 1. Data Identifikasi Dokumen

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Proyek** | Sistem Informasi Terintegrasi Gudang & POS Kasir (`gudang-api` & `kasir-web` — CodeIgniter 4) |
| **Mata Kuliah** | Sistem Informasi Terintegrasi |
| **Dosen Pengampu** | Pak Dahriansyah |
| **Penulis** | Kelompok 1 — Ketua: **Muhammad Gusti Rivaldi** (`23220006`), Anggota: **Reza Dwi Maulana** (`23220378`) |
| **Versi Dokumen** | `1.0.0` (Release Siap Demo UAS) |
| **Tanggal Penyusunan** | 19 Desember 2026 |
| **Target Pengumpulan** | 4 Januari 2027 |

---

## 2. Pengenalan Singkat & Akses Aplikasi

Aplikasi terdiri dari dua layanan CodeIgniter 4 yang wajib dijalankan bersamaan:
1. **`gudang-api` (`http://localhost:8080`):** REST Server & pemilik tunggal database MySQL `db_gudang`.
2. **`kasir-web` (`http://localhost:8081`):** Antarmuka web POS & manajemen inventaris (100% REST Client tanpa database lokal).

### Akun Demo Siap Pakai
| Peran | Email | Password |
| :--- | :--- | :--- |
| **Kasir** | `kasir@gudang.com` | `password123` |
| **Admin Gudang** | `admin@gudang.com` | `password123` |
| **Supervisor** | `supervisor@gudang.com` | `password123` |

---

## 3. Panduan Operasional Per Peran

### 3.1 Peran Kasir (`kasir@gudang.com`)
Fokus operasional: pelayanan transaksi POS multi-item, penerimaan pembayaran, dan pencetakan struk `80mm`.

1. **Login ke Sistem:**
   - Buka `http://localhost:8081/login`.
   - Pastikan indikator di bawah kartu login berstatus **Server Gudang Online**.
   - Masukkan `kasir@gudang.com` dan `password123`, lalu klik **Masuk ke Aplikasi**.
2. **Memantau Dashboard:**
   - Halaman **Dashboard** menampilkan omzet hari ini (`PAID`), jumlah transaksi, produk aktif, produk stok menipis, serta 5 transaksi terakhir.
   - Indikator status koneksi `Gudang API: Online (XX ms)` selalu tampil di pojok kanan atas (`topbar`).
3. **Proses Checkout POS Multi-Item (`/pos`):**
   - Klik menu **POS Kasir** di sidebar kiri.
   - Pada kolom kiri (**Katalog Produk**), cari produk berdasarkan kode SKU/nama atau saring berdasarkan kategori. Perhatikan badge stok (Hijau = aman, Kuning/Amber = menipis, Merah = habis).
   - Klik **+ Tambah** pada satu atau beberapa produk untuk memasukkannya ke **Keranjang Belanja** (kolom kanan), atau gunakan tombol **Scan Barcode** (mendukung *Kamera Live* laptop, *Foto Kamera HP*, maupun scanner USB + `Enter` di kotak pencarian) untuk menambah barang otomatis berdasarkan SKU/barcode.
   - Atur jumlah pembelian menggunakan tombol `-` / `+` (sistem membatasi qty sesuai stok tersedia) atau hapus item dengan tombol `x`.
   - Pilih **Metode Pembayaran** (`TUNAI`, `QRIS`, atau `TRANSFER`). Untuk `TUNAI`, isi **Nominal Bayar** dan kembalian akan dihitung otomatis. Untuk `QRIS`/`TRANSFER`, nominal bayar terisi otomatis pas sesuai total belanja.
   - Klik **Proses Checkout**. Sistem otomatis mengirimkan header `Idempotency-Key` (UUID unik) untuk mencegah transaksi ganda bila tombol terklik berulang atau terjadi gangguan jaringan.
4. **Cetak Struk `80mm` (`/transaksi/struk/{id}`):**
   - Setelah checkout sukses, aplikasi otomatis mengarahkan ke halaman Struk `80mm`.
   - Klik **Cetak Struk (80mm)** untuk mencetak lewat dialog printer browser (`window.print()`); navigasi dan tombol aksi otomatis disembunyikan saat mencetak (`d-print-none`).
5. **Riwayat Transaksi (`/transaksi`) & Logout:**
   - Gunakan menu **Riwayat Transaksi** untuk menyaring transaksi berdasarkan tanggal, status (`PAID`/`VOID`), atau kode transaksi, lalu klik **Struk** untuk mencetak ulang.
   - Klik tombol **Logout** di topbar setelah selesai bertugas agar Bearer Token langsung dicabut (`revoked_at`) di server.

---

### 3.2 Peran Admin Gudang (`admin@gudang.com`)
Fokus operasional: pengelolaan master kategori & produk, pemenuhan stok (restock/adjustment), audit kartu stok, dan pemantauan lalu lintas integrasi.

1. **Dashboard & Peringatan Stok Menipis (`/dashboard`):**
   - Periksa tabel **Peringatan Produk Stok Menipis (`stok <= min_stok`)** yang ditandai badge Amber.
   - Klik tombol **Restock** langsung pada baris produk untuk segera menambah stok.
2. **Master Kategori (`/kategori`):**
   - Klik **+ Tambah Kategori** untuk menambah kategori baru (kode unik dan nama kategori).
   - Klik **Ubah** untuk memperbarui nama/kode kategori, atau tombol hapus (ikon tempat sampah) untuk menghapus kategori yang tidak lagi digunakan oleh produk.
3. **Master Produk (`/produk`):**
   - Gunakan kolom pencarian SKU/nama, filter kategori, dan centang **Stok Menipis** untuk menemukan produk cepat.
   - Klik **+ Tambah Produk** untuk menambah SKU baru (jika `Stok Awal > 0`, sistem otomatis mencatat mutasi `IN` awal di Kartu Stok). Anda juga dapat mengetik/memindai barcode kemasan memakai tombol **Scan** atau **Cari** di samping kolom SKU agar nama produk terisi otomatis melalui **Open Food Facts API**.
   - Klik ikon **Pensil** untuk memperbarui nama, harga beli/jual, min. stok, atau status aktif.
   - Klik ikon **`+/-`** untuk melakukan **Restock (`IN`)** atau **Adjustment (`ADJUSTMENT`)** langsung dari tabel produk.
   - Klik ikon **Riwayat (Jam)** untuk melihat detail produk beserta **10 riwayat mutasi stok terakhir**.
   - Klik ikon **Tempat Sampah** untuk melakukan *Soft Delete* (produk disembunyikan dari POS, namun arsip struk lama tetap utuh).
4. **Kartu Stok & Restock (`/stok`):**
   - Gunakan formulir kiri untuk mencatat **Restock (`IN`)** (qty positif) atau **Adjustment (`ADJUSTMENT`)** (qty positif/negatif untuk stock opname).
   - Gunakan panel kanan untuk menyaring buku besar `stok_mutasi` berdasarkan produk, tipe (`IN`, `OUT`, `ADJUSTMENT`, `VOID_RETURN`), dan rentang tanggal.
5. **Monitor Log Integrasi (`/logs`):**
   - Pantau 50 catatan komunikasi terbaru antara `kasir-web` dan `gudang-api` (`INBOUND_API`) serta pengiriman notifikasi stok menipis ke Telegram/Simulasi (`OUTBOUND_WEBHOOK`), lengkap dengan kode HTTP, `duration_ms`, dan `request_id`.

---

### 3.3 Peran Supervisor (`supervisor@gudang.com`)
Fokus operasional: pengawasan menyeluruh (gabungan hak akses **Admin Gudang** + **Kasir**) ditambah kewenangan eksklusif **Void Transaksi**.

1. **Seluruh Fitur Operasional:**
   - Supervisor dapat mengakses seluruh menu sidebar: Dashboard, POS Kasir, Master Produk, Master Kategori, Kartu Stok & Restock, Riwayat Transaksi, dan Monitor Log Integrasi.
2. **Melakukan Void Transaksi (`/transaksi` atau `/transaksi/struk/{id}`):**
   - Buka menu **Riwayat Transaksi** dan cari transaksi berstatus **`PAID`** yang perlu dibatalkan.
   - Klik tombol merah **Void** (tombol ini hanya tampil bagi akun `supervisor`).
   - Pada dialog konfirmasi SweetAlert2, isi alasan pembatalan (opsional) lalu klik **Ya, Batalkan (VOID)**.
   - Server `gudang-api` secara atomik mengubah status menjadi **`VOID`**, mengembalikan seluruh stok produk pada transaksi tersebut, dan mencatat entri **`VOID_RETURN`** di Kartu Stok.

---

## 4. Daftar Kode Error & Solusi

| Kode Error / Kondisi | Penyebab Umum | Tampilan di `kasir-web` | Langkah Solusi |
| :--- | :--- | :--- | :--- |
| **`400 Bad Request`** | Payload JSON rusak atau header wajib `Idempotency-Key` kosong pada checkout. | Alert merah menampilkan pesan penolakan format request. | Muat ulang halaman `/pos` agar `Idempotency-Key` baru terbentuk, lalu ulangi checkout. |
| **`401 Unauthorized`** | Email/password salah saat login, token kedaluwarsa (`> 24 jam`), atau token sudah dicabut (`revoked_at`) di server. | Jika saat login: pesan *"Email atau password tidak valid."* Jika saat sedang aktif: sesi dibersihkan otomatis dan diarahkan ke `/login`. | Pastikan email & password benar (`password123` untuk akun demo), lalu login kembali untuk mendapatkan Bearer Token baru. |
| **`403 Forbidden`** | Peran pengguna tidak memiliki hak akses (mis. `kasir` mencoba membuka `/produk`, `/logs`, atau melakukan `Void`; atau akun berstatus nonaktif). | Redirect ke `/dashboard` dengan pesan *"Akses ditolak. Peran Anda tidak memiliki izin..."* | Gunakan akun dengan peran yang sesuai (`admin_gudang` untuk inventaris, `supervisor` untuk Void transaksi). |
| **`404 Not Found`** | Data produk, kategori, atau transaksi dengan ID tersebut tidak ditemukan atau produk sudah di-soft-delete. | Alert merah *"Data dengan ID ... tidak ditemukan."* | Kembali ke halaman daftar utama dan muat ulang daftar data terbaru dari server. |
| **`409 Conflict`** | Pelanggaran aturan bisnis: (1) stok produk kurang saat checkout, (2) nominal bayar `TUNAI` kurang dari total, (3) menghapus kategori yang masih dipakai produk, (4) adjustment membuat stok negatif, atau (5) Void ulang transaksi yang sudah `VOID`. | Alert merah spesifik berisi detail (mis. nama produk & sisa stok aktual); pada POS, keranjang tetap dipertahankan agar mudah dikoreksi. | Sesuaikan qty item sesuai sisa stok aktual / tambah nominal bayar / lakukan Restock (`IN`) terlebih dahulu / pindahkan produk sebelum menghapus kategori. |
| **`422 Unprocessable Entity`** | Validasi field input gagal (mis. `kode_produk` duplikat, email sudah terdaftar, `qty <= 0`, harga negatif, atau field wajib kosong). | Alert merah beserta rincian field yang bermasalah. | Perbaiki isian kolom yang ditandai sesuai pesan validasi, lalu kirim ulang formulir. |
| **`500 Internal Server Error`** | Gangguan internal server `gudang-api` atau database MySQL `db_gudang` bermasalah. | Alert ramah *"Koneksi ke Server Gudang sedang terganggu. Silakan coba beberapa saat lagi."* tanpa menampilkan error PHP mentah. | Pastikan layanan MySQL/MariaDB aktif, database `db_gudang` tersedia, dan cek log di `gudang-api/writable/logs/`. |
| **`Connection Timeout` / `Refused`** | Server `gudang-api` (`:8080`) belum dijalankan, terhenti, atau `API_BASE_URL` pada `kasir-web/.env` keliru. | Badge topbar berubah merah (**Gudang API: Offline**) dan muncul alert ramah tanpa crash. | Jalankan `php spark serve --port 8080` di folder `gudang-api/` dan pastikan `API_BASE_URL='http://localhost:8080/api/v1'` di `kasir-web/.env`. |

---

## 5. Skenario Demo 5 Menit (Presentasi UAS)

Gunakan alur berikut saat presentasi di depan **Pak Dahriansyah** agar seluruh kekuatan arsitektur integrasi terlihat ringkas, terukur, dan meyakinkan:

### Pra-Demo (30 Detik Sebelum Presentasi)
1. Reset data demo agar kondisi bersih:
   ```powershell
   cd gudang-api; php spark migrate:refresh; php spark db:seed DemoSeeder
   ```
2. Pastikan dua terminal berjalan bersamaan (`gudang-api` di `:8080`, `kasir-web` di `:8081`) dan `UI_USE_LOCAL_ASSETS=true` aktif (aman meski ruangan tanpa internet).
3. Buka browser pada `http://localhost:8081/login`.

### Urutan Klik Demo (5 Menit)

| Waktu | Tahap Demo | Aksi yang Dilakukan | Poin Arsitektur yang Ditekankan ke Dosen |
| :---: | :--- | :--- | :--- |
| **0:00 - 0:45** | **1. Login & Status Integrasi** | Tunjukkan halaman `/login` dengan indikator **Server Gudang Online (XX ms)** -> login sebagai **`kasir@gudang.com`** -> tunjukkan Dashboard KPI & tabel **Produk Stok Menipis** (`4` SKU awal) + konfirmasi `kasir-web` **0 database lokal**. | Pemisahan tegas REST Server (`:8080`) vs REST Client (`:8081`), Bearer Token auth, dan live health check `/api/v1/health`. |
| **0:45 - 1:45** | **2. POS Multi-Item Checkout & Struk 80mm** | Buka **POS Kasir** -> tambahkan 2 produk berbeda: `PRD-001` (qty `2`) dan `PRD-004` (`Sirup Gula Aren`, stok `3`, qty `1`) -> tunjukkan kalkulasi total & kembalian otomatis + UUID `Idempotency-Key` -> pilih `TUNAI`, isi bayar `Rp 200.000` -> klik **Proses Checkout** -> Struk `80mm` tampil -> klik **Cetak Struk** (tunjukkan preview print bersih). | Transaksi atomik multi-item (`DB Transaction` + `FOR UPDATE`), kalkulasi harga di sisi server, anti double-submit `Idempotency-Key`, dan struk termal siap cetak. |
| **1:45 - 2:45** | **3. Kartu Stok, Restock & Low-Stock Webhook** | Logout Kasir -> login sebagai **`admin@gudang.com`** -> tunjukkan menu inventaris muncul (RBAC) -> buka **Kartu Stok** (tunjukkan entri `OUT` otomatis) -> buka **Monitor Log Integrasi** -> soroti catatan `INBOUND_API` (`POST /api/v1/transaksi -> 201`) **dan** `OUTBOUND_WEBHOOK` (`[SIMULASI_OFFLINE] Low-Stock Alert: Sirup Gula Aren stok=2 <= min_stok=5`) -> lakukan Restock `+10` pada `PRD-004`. | Audit trail menyeluruh (`stok_mutasi` & `integration_logs`) serta integrasi *Low-Stock Webhook* yang aman di luar commit transaksi. |
| **2:45 - 3:45** | **4. RBAC & Void Transaksi (Supervisor)** | Logout Admin -> login sebagai **`supervisor@gudang.com`** -> buka **Riwayat Transaksi** -> tunjukkan tombol **Void** (hanya muncul bagi Supervisor) -> klik **Void** pada transaksi tadi -> isi alasan -> konfirmasi -> tunjukkan status berubah **`VOID`** dan cek di **Kartu Stok** bahwa stok `PRD-001` & `PRD-004` bertambah kembali lewat `VOID_RETURN`. | Penegakan RBAC berlapis (UI + `RoleFilter` API) dan integritas pengembalian stok atomik. |
| **3:45 - 4:30** | **5. Simulasi Server Down (Fault Resilience)** | Hentikan sementara terminal `gudang-api` (`Ctrl+C` pada port `8080`) -> muat ulang halaman **Dashboard** atau **Master Produk** di `kasir-web` (`:8081`) -> tunjukkan badge topbar berubah merah (**Gudang API: Offline**) dan muncul alert ramah tanpa error PHP/crash -> jalankan lagi `php spark serve --port 8080` -> refresh kembali menjadi **Online**. | Ketangguhan REST Client (`ApiClient` timeout/retry + *offline short-circuit* + graceful degradation). |
| **4:30 - 5:00** | **6. Bukti Automated Verification** | Pada terminal `gudang-api`, jalankan `php spark test --testdox` -> tunjukkan **`OK (12 tests, 361 assertions)`** (Auth, RBAC `403`, Checkout, Idempotency Replay, Atomic Rollback `409`, Void). | Verifikasi kontrak API otomatis & terukur (bukan sekadar uji manual). |

---

## 6. Checklist Persiapan H-2 & Feature Freeze

- **Feature Freeze (Minimal H-2 sebelum 4 Januari 2027):** Tidak menambah fitur baru; hanya perbaikan bug bila ditemukan serta pemolesan dokumentasi.
- **Mode Offline Demo:** Pastikan `UI_USE_LOCAL_ASSETS = true` pada `kasir-web/.env` agar UI Tabler & ikon tetap utuh tanpa internet.
- **Backup Repositori:** Simpan salinan bersih proyek ke repositori Git / penyimpanan eksternal (flashdisk / cloud) sebelum hari presentasi.
- **Reset Data Demo:** Jalankan `php spark migrate:refresh` diikuti `php spark db:seed DemoSeeder` di `gudang-api/` tepat sebelum sesi demo dimulai.
