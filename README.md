# Sistem Informasi Terintegrasi: `gudang-api` & `kasir-web` (Dual-App CodeIgniter 4)

Proyek UAS Mata Kuliah **Sistem Informasi Terintegrasi** (Dosen Pengampu: **Pak Dahriansyah**) oleh **Kelompok 1** (**Ketua:** Muhammad Gusti Rivaldi — `23220006`, **Anggota:** Reza Dwi Maulana — `23220378`) yang membangun ekosistem terintegrasi berbasis **dua aplikasi CodeIgniter 4 terpisah** dengan komunikasi eksklusif **RESTful API (JSON over HTTP)** serta integrasi **API Eksternal (Open Food Facts & Telegram Webhook)**.

---

## 1. Ringkasan Arsitektur Integrasi

```text
Browser Pengguna
      │
      ▼  HTTP HTML + CSRF + Session Terisolasi (kasir_web_session)
┌────────────────────────────────────────────────────────────────┐
│  kasir-web/ (CodeIgniter 4 REST Client & POS - Port 8081)      │
│  - ZERO local business database (tanpa koneksi MySQL)          │
│  - Tabler UI (Bootstrap 5, Vanilla JS, mode Offline Vendor)    │
│  - ApiClient (CURLRequest + Retry Aman + 401/409/500 Mapping)  │
└────────────────────────────────────────────────────────────────┘
      │
      ▼  REST JSON (/api/v1/*) + Authorization: Bearer + Idempotency-Key + X-Request-Id
┌────────────────────────────────────────────────────────────────┐
│  gudang-api/ (CodeIgniter 4 REST Server - Port 8080)           │
│  - Filters: CorsFilter -> ApiLoggerFilter -> Auth -> Role      │
│  - TransaksiService: Idempotency + DB Transaction + FOR UPDATE │
│  - Pemilik tunggal database MySQL `db_gudang` (8 tabel InnoDB) │
└────────────────────────────────────────────────────────────────┘
      │                                        │
      ▼                                        ▼ (Post-Commit try-catch jika stok <= min_stok)
 MySQL `db_gudang`                    Telegram Bot API / Outbound Webhook
 (8 Tabel, utf8mb4)                   (Fallback simulasi aman di `integration_logs`)
```

### Struktur Workspace
```text
UAS-SIT3-Kelompok1/
├── gudang-api/          # CI4 REST Server & Inventory Engine (Port 8080)
├── kasir-web/           # CI4 REST Client & POS Web App (Port 8081, Zero Local DB)
├── docs/
│   ├── ARCHITECTURE.md  # Arsitektur, RBAC Matrix, Mermaid Sequence & ERD 8 Tabel, Wireframe 5 Layar
│   ├── API_SPEC.md      # Kontrak lengkap 23 operasi endpoint /api/v1/*
│   ├── TEST_REPORT.md   # Laporan pengujian E2E, Black-Box (BVA/EP/XSS), Fault Injection & Regresi
│   ├── USER_MANUAL.md   # Panduan pengguna per peran, daftar error & skenario demo 5 menit
│   └── postman/         # Postman Collection v2.1 (39 request) & Environment JSON
└── README.md            # Dokumen ini
```

---

## 2. Prasyarat Sistem

Pastikan perangkat lokal telah terpasang:
- **PHP 8.1+** (teruji penuh pada **PHP 8.2.4**, XAMPP Windows)
- **Ekstensi PHP aktif:** `intl`, `mbstring`, `curl`, `mysqli`, `openssl`, `sqlite3`, `pdo_sqlite`, `json`
- **Composer 2.x**
- **MySQL 8.0+ / MariaDB 10.4+** (Engine `InnoDB`, charset `utf8mb4`)

Cek cepat prasyarat melalui terminal:
```powershell
php -v
composer --version
php -m | Select-String -Pattern "intl|mbstring|curl|mysqli|openssl"
```

---

## 3. Langkah Instalasi Dari Nol (Clean Setup)

Ikuti langkah berurutan berikut jika menyalin/clone repositori ke folder baru:

### Langkah 1: Buat Database `db_gudang` (MySQL / MariaDB)
Jalankan query SQL berikut di phpMyAdmin atau MySQL CLI:
```sql
CREATE DATABASE IF NOT EXISTS `db_gudang`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
```

### Langkah 2: Setup `gudang-api` (Port `8080`)
```powershell
cd gudang-api
composer install
Copy-Item .env.example .env
```
Sesuaikan kredensial database pada `gudang-api/.env` bila perlu (default XAMPP: `127.0.0.1`, user `root`, password kosong):
```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = db_gudang
database.default.username = root
database.default.password = ''
database.default.DBDriver = MySQLi
database.default.port = 3306

API_TOKEN_TTL_HOURS = 24
CORS_ALLOWED_ORIGINS = 'http://localhost:8081,http://127.0.0.1:8081'
TELEGRAM_BOT_TOKEN = ''
TELEGRAM_CHAT_ID = ''
WEBHOOK_TIMEOUT = 5
OPENFOODFACTS_BASE_URL = 'https://world.openfoodfacts.org/api/v2/product'
OPENFOODFACTS_TIMEOUT = 5
```
> **Catatan Telegram Webhook:** Jika `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` dibiarkan kosong, `WebhookService` tetap mencatat payload simulasi (`[SIMULASI_OFFLINE]`) ke tabel `integration_logs` (`direction = OUTBOUND_WEBHOOK`) setiap kali stok produk mencapai `stok <= min_stok` tanpa memerlukan koneksi internet.

Jalankan migrasi 8 tabel dan isi data demo:
```powershell
php spark migrate
php spark db:seed DemoSeeder
```

### Langkah 3: Setup `kasir-web` (Port `8081` - Tanpa Database Lokal)
Buka terminal baru dari root proyek:
```powershell
cd kasir-web
composer install
Copy-Item .env.example .env
```
Pastikan isi `kasir-web/.env` **tidak memiliki konfigurasi `database.*` aktif**:
```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8081/'

API_BASE_URL = 'http://localhost:8080/api/v1'
API_TIMEOUT = 10
API_CONNECT_TIMEOUT = 3
API_MAX_RETRIES = 2

# true = Mode Offline Demo (memuat aset Tabler/Icons/SweetAlert2 dari public/assets/vendor/)
UI_USE_LOCAL_ASSETS = true
```

---

## 4. Menjalankan Kedua Server Bersamaan

Buka **2 jendela terminal terpisah**:

**Terminal 1 (`gudang-api` - Port `8080`):**
```powershell
cd gudang-api
php spark serve --port 8080
```

**Terminal 2 (`kasir-web` - Port `8081`):**
```powershell
cd kasir-web
php spark serve --port 8081
```

Akses aplikasi melalui browser:
- **Aplikasi Kasir & Manajemen (UI):** `http://localhost:8081/login`
- **Health Check REST API:** `http://localhost:8080/api/v1/health`

---

## 5. Daftar 3 Akun Demo (`DemoSeeder`)

Seluruh akun demo menggunakan password yang sama: **`password123`** (tersimpan dengan `password_hash(..., PASSWORD_DEFAULT)`).

| Peran (`role`) | Email | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Supervisor** | `supervisor@gudang.com` | `password123` | Akses penuh: Dashboard, POS Kasir, Master Kategori & Produk, Kartu Stok/Restock, Riwayat Transaksi, **Void Transaksi**, dan Monitor Log Integrasi. |
| **Admin Gudang** | `admin@gudang.com` | `password123` | Dashboard, CRUD Kategori & Produk, Restock (`IN`) / Adjustment Stok, Kartu Stok, Riwayat Transaksi (lihat/cetak), dan Monitor Log Integrasi. |
| **Kasir** | `kasir@gudang.com` | `password123` | Dashboard, POS Kasir Multi-Item Cart & Checkout, Riwayat Transaksi, dan Cetak Struk `80mm`. |

Data awal yang dihasilkan `DemoSeeder`: **3 akun demo**, **4 kategori**, **15 produk** (dengan **4 produk berstatus `stok <= min_stok`** agar peringatan *Low-Stock* langsung terlihat pada Dashboard), dan **15 catatan mutasi stok awal**.

---

## 6. Perintah Automated Testing & Reset Data Demo

### Menjalankan Automated Test Suite (`gudang-api`)
Menguji 13 test case (405 assertions): Auth lifecycle, RBAC enforcement, multi-item checkout + audit trail, idempotency replay, atomic rollback `409`, void transaksi `supervisor`, validasi kontrak negatif, serta barcode lookup:
```powershell
cd gudang-api
php spark test --testdox
```

### Reset Cepat Data Demo Sebelum Presentasi
Gunakan perintah berikut untuk mengembalikan database `db_gudang` ke kondisi bersih siap demo dalam hitungan detik:

**Windows PowerShell:**
```powershell
cd gudang-api; php spark migrate:refresh; php spark db:seed DemoSeeder
```

**Bash / Git Bash / Linux / macOS:**
```bash
cd gudang-api && php spark migrate:refresh && php spark db:seed DemoSeeder
```

---

## 7. Mode Offline Demo, Scanner HP (USB) & Printer Thermal 58mm

Seluruh library frontend (`@tabler/core@1.0.0-beta20`, `bootstrap-icons@1.11.3` + font `.woff2`/`.woff`, `sweetalert2@11`, dan `html5-qrcode@2.3.8`) telah dibundel secara lokal di `kasir-web/public/assets/vendor/`.
- **Mode Offline 100%:** Saat `UI_USE_LOCAL_ASSETS=true` pada `kasir-web/.env` (default rilis ini), seluruh CSS, ikon, font, modal SweetAlert2, gambar login, dan mesin dekode barcode dimuat 100% dari localhost (`:8081`) tanpa bergantung pada internet.
- **Scanner Barcode & Remote Scanner HP (USB Live):** Pada *Tambah Produk* dan *POS Kasir*, tersedia pemindai **Kamera Laptop**, **Dari Foto**, serta fitur bawaan **Scanner HP (USB)** (`/scanner`, pairing 6-digit PIN via CI4 File Cache + Chrome `chrome://inspect/#devices` Port Forwarding `8081`) sehingga kamera belakang HP menjadi scanner live otomatis (*BEEP!* + getar) yang langsung mengirim barcode ke layar laptop tanpa aplikasi pihak ketiga. Pada *Tambah Produk*, barcode otomatis dicari ke **Open Food Facts API** (`GET /api/v1/produk/barcode/{kode}`) dengan fallback input manual bila offline.
- **Cetak Struk Thermal 58mm (ESC/POS 1-Klik):** Halaman struk (`/transaksi/struk/{id}`) dilengkapi tombol **`Cetak Struk Thermal`** (Web Serial API mengingat port COM Bluetooth `POS58BT`/`RPP02N` atau USB secara otomatis tanpa driver Windows), **`Bluetooth (BLE)`** (Web Bluetooth), serta **`Cetak Browser`** (`window.print()`). Panduan langkah demi langkah perangkat fisik tersedia pada [`docs/USER_MANUAL.md`](./docs/USER_MANUAL.md).

---

## 8. Indeks Dokumentasi Lengkap

- **Arsitektur, ERD 8 Tabel, RBAC & Wireframe:** [`docs/ARCHITECTURE.md`](./docs/ARCHITECTURE.md)
- **Kontrak REST API v1 (23 Operasi):** [`docs/API_SPEC.md`](./docs/API_SPEC.md)
- **Koleksi Postman v2.1 & Environment:** [`docs/postman/Gudang-API.postman_collection.json`](./docs/postman/Gudang-API.postman_collection.json) & [`docs/postman/Lokal_Gudang.postman_environment.json`](./docs/postman/Lokal_Gudang.postman_environment.json)
- **Laporan Pengujian Integrasi & Fault Injection:** [`docs/TEST_REPORT.md`](./docs/TEST_REPORT.md)
- **Panduan Pengguna, Setup Hardware & Skenario Demo 5 Menit:** [`docs/USER_MANUAL.md`](./docs/USER_MANUAL.md)
