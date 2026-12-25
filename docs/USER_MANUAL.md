# Panduan Pengguna & Presentasi Demo (`USER_MANUAL.md`)

## 1. Data Identifikasi Dokumen

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Proyek** | Sistem Informasi Terintegrasi Gudang & POS Kasir (`gudang-api` & `kasir-web` — CodeIgniter 4) |
| **Mata Kuliah** | Sistem Informasi Terintegrasi |
| **Dosen Pengampu** | Pak Dahriansyah |
| **Penulis** | Kelompok 1 — Ketua: **Muhammad Gusti Rivaldi** (`23220006`), Anggota: **Reza Dwi Maulana** (`23220378`) |
| **Versi Dokumen** | `1.1.0` (Release Siap Demo UAS + Scanner HP USB & Thermal 58mm) |
| **Tanggal Penyusunan** | 25 Desember 2026 |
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
Fokus operasional: pelayanan transaksi POS multi-item, scan barcode langsung (webcam laptop maupun **Scanner HP Live via USB**), penerimaan pembayaran, dan pencetakan struk **Thermal 58mm (ESC/POS)** maupun **Browser/80mm**.

1. **Login ke Sistem:**
   - Buka `http://localhost:8081/login`.
   - Masukkan `kasir@gudang.com` dan `password123`, lalu klik **Masuk**. *(Bila Server Gudang belum aktif, peringatan ramah akan otomatis tampil sebelum login.)*
2. **Memantau Dashboard:**
   - Halaman **Dashboard** menampilkan omzet hari ini (`PAID`), jumlah transaksi, produk aktif, produk stok menipis, serta 5 transaksi terakhir.
   - Indikator status koneksi `Server Gudang Online (XX ms)` selalu tampil di pojok kanan atas (`topbar`).
3. **Proses Checkout POS Multi-Item (`/pos`):**
   - Klik menu **POS Kasir** di sidebar kiri.
   - Pada kolom kiri (**Katalog Produk**), cari produk berdasarkan kode SKU/nama atau saring berdasarkan kategori. Perhatikan badge stok (Hijau = aman, Kuning/Amber = menipis, Merah = habis).
   - Tambahkan item ke **Keranjang Belanja** (kolom kanan) dengan salah satu cara:
     - Klik **+ Tambah** pada kartu produk,
     - Ketik/tembak kode SKU lalu tekan `Enter` pada kotak pencarian, atau
     - Klik **Scan Barcode** → pilih **Kamera Laptop**, **Scanner HP (USB)** *(menampilkan kode pairing 6 digit untuk menghubungkan kamera HP secara live)*, atau **Dari Foto**.
   - Atur jumlah pembelian menggunakan tombol `-` / `+` (sistem membatasi qty sesuai stok tersedia) atau hapus item dengan tombol `x`.
   - Pilih **Metode Pembayaran** (`TUNAI`, `QRIS`, atau `TRANSFER`). Untuk `TUNAI`, isi **Nominal Bayar** dan kembalian akan dihitung otomatis. Untuk `QRIS`/`TRANSFER`, nominal bayar terisi otomatis pas sesuai total belanja.
   - Klik **Proses Checkout**. Sistem otomatis mengirimkan header `Idempotency-Key` (UUID unik) untuk mencegah transaksi ganda bila tombol terklik berulang atau terjadi gangguan jaringan.
4. **Cetak Struk Thermal 58mm & Browser (`/transaksi/struk/{id}`):**
   - Setelah checkout sukses, aplikasi otomatis mengarahkan ke halaman Struk Transaksi.
   - **Cetak Struk Thermal (1-Klik via Bluetooth COM / USB):** Klik **`Cetak Struk Thermal`** untuk mengirim byte ESC/POS 58mm (32 kolom) langsung ke printer thermal (seperti `POS58BT` / `RPP02N`) tanpa perlu install driver printer Windows. Cukup pilih port COM Bluetooth sekali di awal; cetak berikutnya langsung keluar dalam 1 klik *(gunakan tombol ikon gerigi ⚙️ di sebelahnya untuk mengganti port COM)*.
   - **Bluetooth (BLE) / Cetak Browser:** Tersedia tombol **`Bluetooth (BLE)`** (Web Bluetooth langsung) dan **`Cetak Browser`** (`window.print()`, navigasi otomatis tersembunyi melalui `d-print-none`).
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

## 5. Panduan Setup Perangkat Fisik (Scanner HP USB & Printer Thermal 58mm)

Bagian ini opsional namun sangat direkomendasikan saat presentasi UAS agar alur kasir terlihat seperti sistem ritel nyata (**100% lokal, tanpa hosting, tanpa aplikasi pihak ketiga, dan tanpa install driver printer**).

### 5.1 Menghubungkan HP Android sebagai Live Barcode Scanner (via Kabel USB)
1. **Di HP Android (cukup sekali):** Aktifkan *Developer Options* (ketuk *Build Number* 7x di Tentang Ponsel) → nyalakan **USB Debugging**.
2. **Colok kabel USB data** dari HP ke laptop → ketuk **Izinkan / Allow** jika muncul popup izin USB Debugging di layar HP.
3. **Di Google Chrome laptop:**
   - Buka tab baru dan ketik **`chrome://inspect/#devices`**.
   - Pastikan nama HP muncul di daftar *Remote Target*.
   - Klik tombol **`Port forwarding...`** → isi **Port:** `8081` dan **IP address & port:** `localhost:8081` → centang **`Enable port forwarding`** → klik **`Done`**.
   - **PENTING:** **Jangan tutup tab `chrome://inspect/#devices`** selama HP digunakan sebagai scanner (jika tab ditutup, port forwarding berhenti).
4. **Pairing ke Layar Laptop:**
   - Di laptop (`POS Kasir` → **Scan Barcode** atau `Produk` → **Tambah Produk** → ikon Barcode), klik tombol **`Scanner HP (USB)`** → muncul **6 digit Kode Pairing** (berlaku 2 jam).
   - Di Chrome HP, buka **`http://localhost:8081/scanner`** → masukkan **6 digit Kode Pairing** → klik **`Hubungkan & Mulai Scan Live`** → izinkan akses kamera.
   - Modal di laptop boleh ditutup; indikator hijau **`Scanner HP: XXX XXX`** tetap aktif di sudut Keranjang POS. Setiap barcode yang diarahkan ke kamera HP akan berbunyi ***BEEP!*** dan langsung masuk otomatis ke layar laptop.

### 5.2 Menghubungkan Printer Thermal Bluetooth 58mm (`POS58BT` / `RPP02N`)
1. Nyalakan printer thermal (pastikan kertas 58mm terpasang dengan posisi thermal menghadap ke head cetak).
2. Di Windows laptop: buka **Settings → Bluetooth & devices → Add device → Bluetooth** → pilih **`POS58BT`** / **`RPP02N`** → masukkan PIN **`0000`** *(atau `1234`)* hingga status **Paired**.
   *(Catatan: keterangan **"Driver is unavailable"** di Windows Bluetooth adalah normal dan **tidak perlu** menginstall driver apa pun—Windows sudah otomatis membuatkan port Bluetooth Serial `COM`.)*
3. **Izin 1x di Chrome (sebelum maju presentasi):**
   - Buka salah satu halaman struk (`/transaksi/struk/1`) di Chrome → klik **`Cetak Struk Thermal`** → pilih **`Standard Serial over Bluetooth link (COM...)`** *(bila ada 2 port COM, pilih port Outgoing; jika gagal, klik ikon gerigi ⚙️ di samping tombol cetak untuk memilih port satunya)* → klik **Connect**.
   - Setelah sekali izin tersebut, Chrome mengingat port printer secara otomatis sehingga seluruh cetak berikutnya cukup **1 klik tanpa popup**!

---

## 6. Skenario Demo 5 Menit (Presentasi UAS)

Gunakan alur berikut saat presentasi di depan **Pak Dahriansyah** agar seluruh kekuatan arsitektur integrasi dan perangkat keras terlihat ringkas, terukur, dan meyakinkan:

### Pra-Demo (2 Menit Sebelum Giliran Presentasi)
1. Nyalakan **MySQL** di XAMPP Control Panel, lalu reset data demo agar kondisi bersih:
   ```powershell
   cd gudang-api; php spark migrate:refresh; php spark db:seed DemoSeeder
   ```
2. Jalankan 2 terminal bersamaan:
   - Terminal 1: `cd gudang-api; php spark serve --port 8080`
   - Terminal 2: `cd kasir-web; php spark serve --port 8081`
3. Pastikan `UI_USE_LOCAL_ASSETS=true` aktif pada `kasir-web/.env` (100% aman walau ruangan tanpa internet).
4. Siapkan hardware demo:
   - Tab `chrome://inspect/#devices` terbuka dengan Port Forwarding `8081 -> localhost:8081` (lampu hijau aktif) + HP sudah membuka `http://localhost:8081/scanner`.
   - Printer thermal `POS58BT` / `RPP02N` menyala dengan kertas 58mm siap cetak (sudah pernah 1x diizinkan di Chrome).
   - Siapkan 1 produk fisik nyata ber-barcode di tangan (misal snack/minuman atau barang pribadi seperti Wireless Pointer).
5. Buka tab utama browser pada `http://localhost:8081/login`.

### Urutan Klik Demo (5 Menit)

| Waktu | Tahap Demo | Aksi yang Dilakukan | Poin Arsitektur yang Ditekankan ke Dosen |
| :---: | :--- | :--- | :--- |
| **0:00 - 0:45** | **1. Arsitektur Dual-App & Login** | Tunjukkan halaman `/login` Sinar Niaga -> login sebagai **`admin@gudang.com`** (`password123`) -> tunjukkan Dashboard KPI, indikator hijau **Server Gudang Online (XX ms)**, serta tabel **Produk Stok Menipis** (`4` SKU awal) sambil menegaskan bahwa `kasir-web` memiliki **0 database lokal**. | Pemisahan tegas REST Server (`:8080`) vs REST Client (`:8081`), Bearer Token auth, dan live health check `/api/v1/health`. |
| **0:45 - 1:45** | **2. Master Produk + Scanner HP Live + API Eksternal** | Buka **Produk → Tambah Produk** → klik ikon **Barcode** → klik **`Scanner HP (USB)`** → masukkan PIN di HP → **scan barang fisik pakai kamera HP** (*BEEP!*) → tunjukkan kode otomatis terisi di laptop dan lookup otomatis ke **Open Food Facts API** *(isi nama manual jika bukan produk makanan)* → isi harga, **`Stok Awal = 10`**, **`Min. Stok = 3`** → **Simpan**. | Integrasi **API Eksternal (Open Food Facts)** + fitur **Remote Scanner HP Live** tanpa aplikasi pihak ketiga dan tanpa database lokal di `kasir-web`. |
| **1:45 - 3:00** | **3. POS Kasir + Scan HP + Cetak Struk Thermal 58mm** | Logout Admin → login sebagai **`kasir@gudang.com`** → buka **POS Kasir** → klik **Scan Barcode → `Scanner HP (USB)`** → hubungkan HP lalu tutup modal → **scan barang fisik tadi pakai kamera HP** (*BEEP!*, barang langsung masuk keranjang di laptop!) → naikkan qty menjadi **`8`** (agar sisa stok `2 <= 3`) → pilih `TUNAI`, isi bayar lebih besar dari total → klik **Proses Checkout** → masuk halaman Struk → klik **`Cetak Struk Thermal`** (**kertas struk 58mm langsung keluar dari printer!**). | Transaksi atomik multi-item (`DB Transaction` + `FOR UPDATE`), kalkulasi total di sisi server, anti double-submit `Idempotency-Key`, dan cetak fisik **ESC/POS 58mm** langsung dari browser tanpa driver. |
| **3:00 - 4:00** | **4. Log Integrasi, Low-Stock Webhook & Void (Supervisor)** | Logout Kasir → login sebagai **`supervisor@gudang.com`** → buka **Monitor Log Integrasi** → soroti `INBOUND_API`, log lookup **Open Food Facts**, dan **`OUTBOUND_WEBHOOK`** (*Low-Stock Alert* karena sisa stok `2 <= 3`) → buka **Riwayat Transaksi** → klik **Void** pada transaksi tadi → konfirmasi → cek **Kartu Stok** bahwa stok kembali menjadi **`10`** lewat mutasi **`VOID_RETURN (+8)`**. | Penegakan RBAC 3 peran berlapis (UI + `RoleFilter`), audit trail menyeluruh (`stok_mutasi` & `integration_logs`), *Outbound Webhook* pasca-commit, dan pengembalian stok atomik. |
| **4:00 - 4:35** | **5. Simulasi Server Down (Fault Resilience)** | Hentikan sementara terminal `gudang-api` (`Ctrl+C` pada `:8080`) → refresh **Dashboard / Produk** di `kasir-web` (`:8081`) → tunjukkan indikator topbar berubah merah (**Server Gudang Offline**) dengan alert ramah tanpa error PHP mentah → nyalakan kembali `:8080` → refresh kembali **Online**. | Ketangguhan REST Client (`ApiClient` timeout/retry + *offline short-circuit* + graceful degradation). |
| **4:35 - 5:00** | **6. Bukti Automated Test & Postman** | Di terminal `gudang-api`, jalankan `php spark test --testdox` → tunjukkan **`OK (13 tests, 405 assertions)`** (Auth, RBAC `403`, Checkout, Idempotency Replay, Atomic Rollback `409`, Void, Barcode Lookup) + tunjukkan sekilas koleksi Postman di `docs/postman/`. | Verifikasi kontrak API otomatis & terukur (bukan sekadar pengujian manual). |

---

## 7. Checklist Persiapan H-2 & Feature Freeze

- **Feature Freeze (Minimal H-2 sebelum 4 Januari 2027):** Tidak menambah fitur baru; hanya perbaikan bug bila ditemukan serta pemolesan dokumentasi.
- **Mode Offline Demo:** Pastikan `UI_USE_LOCAL_ASSETS = true` pada `kasir-web/.env` agar UI Tabler, ikon, SweetAlert2, dan mesin scanner `html5-qrcode` tetap utuh 100% tanpa internet.
- **Cek Hardware H-1:** Uji ulang kabel USB data (HP Android + `chrome://inspect/#devices`), baterai & gulungan kertas 58mm printer `POS58BT`/`RPP02N`, serta bawa 1–2 barang fisik ber-barcode jelas.
- **Backup Repositori:** Pastikan seluruh perubahan sudah ter-push ke GitHub (`https://github.com/Gustardana/UAS-SIT3-Kelompok1`) dan simpan salinan cadangan di flashdisk sebelum hari presentasi.
- **Reset Data Demo:** Jalankan `php spark migrate:refresh` diikuti `php spark db:seed DemoSeeder` di `gudang-api/` tepat sebelum sesi demo dimulai.
