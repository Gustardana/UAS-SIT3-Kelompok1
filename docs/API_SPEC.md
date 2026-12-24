# Spesifikasi Kontrak REST API v1 (`gudang-api`)

Dokumen ini mengunci kontrak komunikasi HTTP/JSON antara **`gudang-api`** (CodeIgniter 4 REST Server pada `http://localhost:8080`) dan **`kasir-web`** (CodeIgniter 4 REST Client pada `http://localhost:8081`), serta pengujian otomatis PHPUnit dan Postman Collection pada Tahap 4.

---

## 1. Konvensi Global API

- **Base URL Lokal:** `http://localhost:8080/api/v1`
- **Format Data:** `application/json` (UTF-8)
- **Zona Waktu Respons:** `Asia/Jakarta` (`YYYY-MM-DD HH:mm:ss`)
- **Mekanisme Autentikasi:** Bearer Token acak 100 karakter hex (`bin2hex(random_bytes(50))`) tersimpan di `user_tokens`, berlaku `+24 jam` (`expired_at`), dapat dicabut lewat logout (`revoked_at`).

### 1.1 Header Standar

| Header | Wajib | Berlaku Pada | Keterangan |
| :--- | :---: | :--- | :--- |
| `Accept` | Ya | Semua endpoint | `application/json` |
| `Content-Type` | Ya | Semua `POST`, `PUT` | `application/json` |
| `Authorization` | Ya | Endpoint terautentikasi | `Bearer <auth_key_100_char>` |
| `Idempotency-Key` | Ya | `POST /api/v1/transaksi` | UUID v4 unik per sesi checkout (maks 64 karakter) |
| `X-Request-Id` | Opsional | Semua endpoint | ID korelasi dari klien; jika kosong, server membangkitkan otomatis dan menyimpannya di `integration_logs.request_id` |

### 1.2 Format JSON Envelope Seragam

Seluruh respons sukses maupun error dari `gudang-api` wajib menggunakan struktur baku berikut, dengan kode status HTTP yang selalu sinkron dengan nilai properti `"code"`:

```json
{
  "code": 200,
  "status": true,
  "message": "Pesan ringkas yang jelas",
  "data": {},
  "errors": null,
  "meta": null
}
```

Untuk endpoint daftar yang mendukung pagination, properti `meta` menggunakan format baku:

```json
{
  "page": 1,
  "per_page": 10,
  "total": 15,
  "total_pages": 2
}
```

### 1.3 Standar Kode Status HTTP Nyata

| HTTP Status | `status` | Penggunaan Baku |
| :---: | :---: | :--- |
| `200 OK` | `true` | Permintaan `GET`, `PUT`, `DELETE`, `POST /auth/login`, `POST /auth/logout`, `POST /transaksi/{id}/void`, dan `POST /transaksi` *Idempotent Replay* berhasil. |
| `201 Created` | `true` | Resource baru berhasil dibuat (`register`, tambah `kategori`, tambah `produk`, `stok/mutasi`, checkout `transaksi` baru). |
| `400 Bad Request` | `false` | Payload JSON rusak/tidak valid atau header wajib (`Idempotency-Key`) tidak disertakan. |
| `401 Unauthorized` | `false` | Kredensial login salah, header `Authorization` hilang/format salah, token tidak dikenal, token sudah `revoked_at`, atau sudah melewati `expired_at`. |
| `403 Forbidden` | `false` | Token valid, namun peran (`role`) pengguna tidak diizinkan mengakses endpoint atau akun berstatus nonaktif (`is_active = 0`). |
| `404 Not Found` | `false` | Resource dengan `{id}` yang diminta tidak ditemukan atau sudah di-soft-delete. |
| `409 Conflict` | `false` | Pelanggaran aturan bisnis/integritas: stok produk tidak mencukupi, bayar kurang dari total (TUNAI), kategori masih dipakai produk, adjustment membuat stok negatif, atau transaksi sudah `VOID`. |
| `422 Unprocessable Entity` | `false` | Gagal validasi input field; detail kesalahan per field dikembalikan di properti `errors`. |
| `500 Internal Server Error` | `false` | Kegagalan tak terduga di sisi server/database (tanpa membocorkan *stack trace* HTML atau kredensial). |

**Contoh Global `500 Internal Server Error`:**
```json
{
  "code": 500,
  "status": false,
  "message": "Terjadi kesalahan internal pada server gudang.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

## 2. Daftar Indeks Seluruh Endpoint `/api/v1/*`

| No | Method | Endpoint | Auth / Role Diizinkan | Header Khusus | Status Sukses | Status Error Utama |
| :---: | :---: | :--- | :--- | :--- | :---: | :--- |
| 1 | `GET` | `/api/v1/health` | Public | - | `200` | `500` |
| 2 | `POST` | `/api/v1/auth/register` | Public | - | `201` | `400`, `422` |
| 3 | `POST` | `/api/v1/auth/login` | Public | - | `200` | `400`, `401`, `403`, `422` |
| 4 | `GET` | `/api/v1/auth/me` | Authenticated (Semua Role) | `Authorization` | `200` | `401` |
| 5 | `POST` | `/api/v1/auth/logout` | Authenticated (Semua Role) | `Authorization` | `200` | `401` |
| 6 | `GET` | `/api/v1/kategori` | Authenticated (Semua Role) | `Authorization` | `200` | `401` |
| 7 | `POST` | `/api/v1/kategori` | `admin_gudang`, `supervisor` | `Authorization` | `201` | `400`, `401`, `403`, `422` |
| 8 | `PUT` | `/api/v1/kategori/{id}` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `400`, `401`, `403`, `404`, `422` |
| 9 | `DELETE` | `/api/v1/kategori/{id}` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `401`, `403`, `404`, `409` |
| 10 | `GET` | `/api/v1/produk` | Authenticated (Semua Role) | `Authorization` | `200` | `401`, `422` |
| 11 | `GET` | `/api/v1/produk/{id}` | Authenticated (Semua Role) | `Authorization` | `200` | `401`, `404` |
| 11b | `GET` | `/api/v1/produk/barcode/{kode}` | Authenticated (Semua Role) | `Authorization` | `200` | `401`, `422` |
| 12 | `POST` | `/api/v1/produk` | `admin_gudang`, `supervisor` | `Authorization` | `201` | `400`, `401`, `403`, `422` |
| 13 | `PUT` | `/api/v1/produk/{id}` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `400`, `401`, `403`, `404`, `422` |
| 14 | `DELETE` | `/api/v1/produk/{id}` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `401`, `403`, `404` |
| 15 | `GET` | `/api/v1/stok/mutasi` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `401`, `403` |
| 16 | `POST` | `/api/v1/stok/mutasi` | `admin_gudang`, `supervisor` | `Authorization` | `201` | `400`, `401`, `403`, `404`, `409`, `422` |
| 17 | `GET` | `/api/v1/transaksi` | Authenticated (Semua Role) | `Authorization` | `200` | `401` |
| 18 | `GET` | `/api/v1/transaksi/{id}` | Authenticated (Semua Role) | `Authorization` | `200` | `401`, `404` |
| 19 | `POST` | `/api/v1/transaksi` | `kasir`, `supervisor` | `Authorization`, `Idempotency-Key` | `201`, `200` | `400`, `401`, `403`, `404`, `409`, `422` |
| 20 | `POST` | `/api/v1/transaksi/{id}/void` | `supervisor` | `Authorization` | `200` | `401`, `403`, `404`, `409` |
| 21 | `GET` | `/api/v1/dashboard/summary` | Authenticated (Semua Role) | `Authorization` | `200` | `401` |
| 22 | `GET` | `/api/v1/logs/integration` | `admin_gudang`, `supervisor` | `Authorization` | `200` | `401`, `403` |

---

## 3. Grup 1: System & Health Check

### 3.1 `GET /api/v1/health`
Memeriksa kesiapan server `gudang-api` dan konektivitas database MySQL `db_gudang`. Dipanggil oleh `kasir-web` untuk menampilkan indikator Online/Offline dan *latency* (ms).

- **Auth / Role:** Public (tanpa token)
- **Header Wajib:** `Accept: application/json`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Server gudang-api beroperasi normal.",
  "data": {
    "service": "gudang-api",
    "version": "1.0.0",
    "database": "connected",
    "timestamp": "2026-12-19 14:00:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `500 Internal Server Error` (Database gagal terkoneksi):**
```json
{
  "code": 500,
  "status": false,
  "message": "Koneksi database db_gudang bermasalah.",
  "data": {
    "service": "gudang-api",
    "database": "disconnected"
  },
  "errors": null,
  "meta": null
}
```

---

## 4. Grup 2: Autentikasi & Manajemen Token

### 4.1 `POST /api/v1/auth/register`
Mendaftarkan akun pengguna baru. Peran default selalu ditetapkan sebagai `kasir` di sisi server demi keamanan (mencegah eskalasi privilege dari request publik).

- **Auth / Role:** Public
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`

**Request Body:**
```json
{
  "nama": "Siti Rahma",
  "email": "siti.kasir@gudang.com",
  "password": "password123"
}
```

**Response `201 Created`:**
```json
{
  "code": 201,
  "status": true,
  "message": "Registrasi akun berhasil.",
  "data": {
    "id": 4,
    "nama": "Siti Rahma",
    "email": "siti.kasir@gudang.com",
    "role": "kasir",
    "is_active": 1,
    "created_at": "2026-12-19 14:01:12"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request` (Payload bukan JSON valid):**
```json
{
  "code": 400,
  "status": false,
  "message": "Format JSON request tidak valid.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity` (Email duplikat / password terlalu pendek):**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi data registrasi gagal.",
  "data": null,
  "errors": {
    "email": "Email sudah terdaftar.",
    "password": "Password minimal terdiri dari 8 karakter."
  },
  "meta": null
}
```

---

### 4.2 `POST /api/v1/auth/login`
Memverifikasi kredensial pengguna (`password_verify`) dan menerbitkan Bearer Token 100 karakter hex dengan masa aktif `+24 jam`.

- **Auth / Role:** Public
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`

**Request Body:**
```json
{
  "email": "kasir@gudang.com",
  "password": "password123",
  "device_info": "kasir-web Chrome/Windows"
}
```

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Login berhasil.",
  "data": {
    "token": "9f4b2c7d8e1a6f305b2d4c8e9a1f7b3d5c6e8a0f2b4d6e8a1c3e5f7a9b1d3e5f7a9c1e3b5d7f9a1c3e5b7d9f1a3c5e7b9d1f",
    "token_type": "Bearer",
    "expired_at": "2026-12-20 14:02:00",
    "user": {
      "id": 3,
      "nama": "Kasir Toko",
      "email": "kasir@gudang.com",
      "role": "kasir"
    }
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request`:**
```json
{
  "code": 400,
  "status": false,
  "message": "Format JSON request tidak valid.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized` (Email tidak ditemukan atau password salah):**
```json
{
  "code": 401,
  "status": false,
  "message": "Email atau password tidak valid.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `403 Forbidden` (Akun dinonaktifkan):**
```json
{
  "code": 403,
  "status": false,
  "message": "Akun Anda sedang dinonaktifkan. Hubungi Supervisor.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi login gagal.",
  "data": null,
  "errors": {
    "email": "Email wajib diisi dengan format yang valid.",
    "password": "Password wajib diisi."
  },
  "meta": null
}
```

---

### 4.3 `GET /api/v1/auth/me`
Mengambil profil dan peran pengguna berdasarkan Bearer Token aktif.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Profil pengguna berhasil diambil.",
  "data": {
    "id": 3,
    "nama": "Kasir Toko",
    "email": "kasir@gudang.com",
    "role": "kasir",
    "is_active": 1,
    "token_expired_at": "2026-12-20 14:02:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized` (Header kosong / token tidak dikenal / kedaluwarsa / sudah logout):**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 4.4 `POST /api/v1/auth/logout`
Mencabut Bearer Token aktif dengan mengisi `user_tokens.revoked_at = NOW()`. Token tidak dapat digunakan kembali setelah pemanggilan ini.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada (kosong / `{}`)

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Logout berhasil. Token telah dicabut.",
  "data": {
    "revoked_at": "2026-12-19 15:30:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

## 5. Grup 3: Master Kategori

### 5.1 `GET /api/v1/kategori`
Mengambil daftar seluruh kategori produk beserta jumlah produk aktif pada masing-masing kategori.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Query Parameter Opsional:**
  - `search` (string): cari berdasarkan `kode_kategori` atau `nama_kategori`
  - `page` (int, default `1`)
  - `per_page` (int, default `20`, maks `100`)
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Daftar kategori berhasil diambil.",
  "data": [
    {
      "id": 1,
      "kode_kategori": "KAT-MNM",
      "nama_kategori": "Minuman & Kopi",
      "jumlah_produk": 5,
      "created_at": "2026-12-19 10:00:00",
      "updated_at": "2026-12-19 10:00:00"
    },
    {
      "id": 2,
      "kode_kategori": "KAT-MKN",
      "nama_kategori": "Makanan Ringan",
      "jumlah_produk": 4,
      "created_at": "2026-12-19 10:00:00",
      "updated_at": "2026-12-19 10:00:00"
    }
  ],
  "errors": null,
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 4,
    "total_pages": 1
  }
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 5.2 `POST /api/v1/kategori`
Menambahkan kategori produk baru.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`

**Request Body:**
```json
{
  "kode_kategori": "KAT-ATK",
  "nama_kategori": "Alat Tulis Kantor"
}
```

**Response `201 Created`:**
```json
{
  "code": 201,
  "status": true,
  "message": "Kategori berhasil ditambahkan.",
  "data": {
    "id": 5,
    "kode_kategori": "KAT-ATK",
    "nama_kategori": "Alat Tulis Kantor",
    "created_at": "2026-12-19 14:10:00",
    "updated_at": "2026-12-19 14:10:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request`:**
```json
{
  "code": 400,
  "status": false,
  "message": "Format JSON request tidak valid.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `403 Forbidden` (Diakses oleh `kasir`):**
```json
{
  "code": 403,
  "status": false,
  "message": "Akses ditolak. Peran Anda tidak memiliki izin untuk aksi ini.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi data kategori gagal.",
  "data": null,
  "errors": {
    "kode_kategori": "Kode kategori sudah digunakan.",
    "nama_kategori": "Nama kategori wajib diisi."
  },
  "meta": null
}
```

---

### 5.3 `PUT /api/v1/kategori/{id}`
Memperbarui kode atau nama kategori berdasarkan `id`.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`

**Request Body:**
```json
{
  "kode_kategori": "KAT-ATK",
  "nama_kategori": "Alat Tulis & Perlengkapan Kantor"
}
```

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Kategori berhasil diperbarui.",
  "data": {
    "id": 5,
    "kode_kategori": "KAT-ATK",
    "nama_kategori": "Alat Tulis & Perlengkapan Kantor",
    "created_at": "2026-12-19 14:10:00",
    "updated_at": "2026-12-19 14:12:30"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request` / `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Kategori dengan ID 99 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi pembaruan kategori gagal.",
  "data": null,
  "errors": {
    "kode_kategori": "Kode kategori sudah digunakan oleh kategori lain."
  },
  "meta": null
}
```

---

### 5.4 `DELETE /api/v1/kategori/{id}`
Menghapus kategori. Jika kategori masih memiliki relasi pada tabel `produk` (`ON DELETE RESTRICT`), server mengembalikan `409 Conflict`.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Kategori berhasil dihapus.",
  "data": {
    "id": 5
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Kategori dengan ID 99 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `409 Conflict` (Masih direferensikan oleh produk):**
```json
{
  "code": 409,
  "status": false,
  "message": "Kategori tidak dapat dihapus karena masih digunakan oleh 5 produk.",
  "data": null,
  "errors": {
    "kategori_id": "Masih terdapat produk yang terhubung ke kategori ini."
  },
  "meta": null
}
```

---

## 6. Grup 4: Master Produk

### 6.1 `GET /api/v1/produk`
Mengambil daftar produk aktif (yang belum di-soft-delete) dengan dukungan pencarian, filter kategori, filter stok menipis, dan pagination.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Query Parameter Opsional:**
  - `search` (string): cari berdasarkan `kode_produk` atau `nama_produk`
  - `kategori_id` (int): filter berdasarkan kategori
  - `low_stock` (`1` atau `0`): jika `1`, hanya tampilkan produk dengan `stok <= min_stok`
  - `is_active` (`1` atau `0`): filter status aktif penjualan
  - `page` (int, default `1`)
  - `per_page` (int, default `10`, maks `100`)
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Daftar produk berhasil diambil.",
  "data": [
    {
      "id": 1,
      "kategori_id": 1,
      "nama_kategori": "Minuman & Kopi",
      "kode_produk": "PRD-001",
      "nama_produk": "Kopi Arabika Gayo 250g",
      "harga_beli": 45000,
      "harga_jual": 65000,
      "stok": 18,
      "min_stok": 5,
      "is_low_stock": false,
      "is_active": 1,
      "created_at": "2026-12-19 10:00:00",
      "updated_at": "2026-12-19 10:00:00"
    },
    {
      "id": 4,
      "kategori_id": 1,
      "nama_kategori": "Minuman & Kopi",
      "kode_produk": "PRD-004",
      "nama_produk": "Sirup Gula Aren 500ml",
      "harga_beli": 18000,
      "harga_jual": 28000,
      "stok": 3,
      "min_stok": 5,
      "is_low_stock": true,
      "is_active": 1,
      "created_at": "2026-12-19 10:00:00",
      "updated_at": "2026-12-19 10:00:00"
    }
  ],
  "errors": null,
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 15,
    "total_pages": 2
  }
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity` (Parameter pagination/filter tidak valid):**
```json
{
  "code": 422,
  "status": false,
  "message": "Parameter filter produk tidak valid.",
  "data": null,
  "errors": {
    "per_page": "Nilai per_page harus antara 1 sampai 100."
  },
  "meta": null
}
```

---

### 6.2 `GET /api/v1/produk/{id}`
Mengambil detail lengkap satu produk beserta maksimal **10 riwayat mutasi stok terakhir** dari tabel `stok_mutasi`.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Detail produk berhasil diambil.",
  "data": {
    "id": 4,
    "kategori_id": 1,
    "nama_kategori": "Minuman & Kopi",
    "kode_produk": "PRD-004",
    "nama_produk": "Sirup Gula Aren 500ml",
    "harga_beli": 18000,
    "harga_jual": 28000,
    "stok": 3,
    "min_stok": 5,
    "is_low_stock": true,
    "is_active": 1,
    "created_at": "2026-12-19 10:00:00",
    "updated_at": "2026-12-19 14:05:00",
    "riwayat_mutasi": [
      {
        "id": 12,
        "tipe": "OUT",
        "qty_perubahan": -2,
        "stok_sebelum": 5,
        "stok_sesudah": 3,
        "referensi_kode": "TRX-20261219-0001",
        "keterangan": "Penjualan POS",
        "user_nama": "Kasir Toko",
        "created_at": "2026-12-19 14:05:00"
      },
      {
        "id": 4,
        "tipe": "IN",
        "qty_perubahan": 5,
        "stok_sebelum": 0,
        "stok_sesudah": 5,
        "referensi_kode": "INIT-PRD-004",
        "keterangan": "Stok awal produk",
        "user_nama": "Admin Gudang",
        "created_at": "2026-12-19 10:00:00"
      }
    ]
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Produk dengan ID 999 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 6.3 `POST /api/v1/produk`
Menambahkan produk baru. Jika nilai `stok > 0`, server secara atomik mencatat entri mutasi stok awal bertipe `IN` ke tabel `stok_mutasi`.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`

**Request Body:**
```json
{
  "kategori_id": 1,
  "kode_produk": "PRD-016",
  "nama_produk": "Teh Matcha Bubuk 100g",
  "harga_beli": 30000,
  "harga_jual": 45000,
  "stok": 10,
  "min_stok": 3,
  "is_active": 1
}
```

**Response `201 Created`:**
```json
{
  "code": 201,
  "status": true,
  "message": "Produk berhasil ditambahkan.",
  "data": {
    "id": 16,
    "kategori_id": 1,
    "kode_produk": "PRD-016",
    "nama_produk": "Teh Matcha Bubuk 100g",
    "harga_beli": 30000,
    "harga_jual": 45000,
    "stok": 10,
    "min_stok": 3,
    "is_low_stock": false,
    "is_active": 1,
    "created_at": "2026-12-19 14:20:00",
    "updated_at": "2026-12-19 14:20:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request` / `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi data produk gagal.",
  "data": null,
  "errors": {
    "kategori_id": "Kategori yang dipilih tidak ditemukan.",
    "kode_produk": "Kode produk sudah terdaftar.",
    "harga_jual": "Harga jual harus berupa angka >= 0.",
    "stok": "Stok awal tidak boleh negatif."
  },
  "meta": null
}
```

---

### 6.4 `PUT /api/v1/produk/{id}`
Memperbarui atribut master produk (`kategori_id`, `kode_produk`, `nama_produk`, `harga_beli`, `harga_jual`, `min_stok`, `is_active`). Perubahan jumlah `stok` tidak dilakukan pada endpoint ini melainkan melalui `POST /api/v1/stok/mutasi` agar seluruh pergerakan stok tercatat pada buku besar `stok_mutasi`.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`

**Request Body:**
```json
{
  "kategori_id": 1,
  "kode_produk": "PRD-016",
  "nama_produk": "Teh Matcha Premium 100g",
  "harga_beli": 32000,
  "harga_jual": 48000,
  "min_stok": 4,
  "is_active": 1
}
```

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Produk berhasil diperbarui.",
  "data": {
    "id": 16,
    "kategori_id": 1,
    "kode_produk": "PRD-016",
    "nama_produk": "Teh Matcha Premium 100g",
    "harga_beli": 32000,
    "harga_jual": 48000,
    "stok": 10,
    "min_stok": 4,
    "is_low_stock": false,
    "is_active": 1,
    "created_at": "2026-12-19 14:20:00",
    "updated_at": "2026-12-19 14:25:10"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request` / `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Produk dengan ID 999 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi pembaruan produk gagal.",
  "data": null,
  "errors": {
    "kode_produk": "Kode produk sudah digunakan oleh produk lain.",
    "harga_jual": "Harga jual harus berupa angka >= 0."
  },
  "meta": null
}
```

---

### 6.5 `DELETE /api/v1/produk/{id}`
Melakukan *Soft Delete* produk (`deleted_at = NOW()`) sehingga histori `transaksi_detail` dan `stok_mutasi` tetap utuh.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Produk berhasil dihapus (soft delete).",
  "data": {
    "id": 16,
    "deleted_at": "2026-12-19 14:30:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Produk dengan ID 16 tidak ditemukan atau sudah dihapus.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 6.6 `GET /api/v1/produk/barcode/{kode}` (Lookup Barcode Lokal & Open Food Facts API)
Mencari informasi produk berdasarkan kode SKU/barcode. Server memeriksa database lokal `produk` terlebih dahulu; jika belum terdaftar (atau `?force_external=1`), `gudang-api` memanggil **Open Food Facts External API v2** secara aman dan mencatat jejak panggilan pada `integration_logs`. Bila jaringan offline, tetap mengembalikan `200 OK` dengan `external.offline = true` agar input manual tetap berjalan lancar.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK` (Ditemukan via Open Food Facts):**
```json
{
  "code": 200,
  "status": true,
  "message": "Data produk ditemukan melalui Open Food Facts.",
  "data": {
    "barcode": "089686010947",
    "local_exists": false,
    "local_product": null,
    "external": {
      "source": "Open Food Facts",
      "queried": true,
      "found": true,
      "offline": false,
      "product": {
        "nama_produk": "Indomie Mi Goreng 85g",
        "brand": "Indomie",
        "kemasan": "85g",
        "kategori_saran": "Noodles"
      }
    }
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity` (Format barcode tidak valid):**
```json
{
  "code": 422,
  "status": false,
  "message": "Format kode barcode/SKU tidak valid.",
  "data": null,
  "errors": {
    "kode": "Barcode harus terdiri dari 4 sampai 50 karakter alfanumerik atau tanda hubung."
  },
  "meta": null
}
```

---

## 7. Grup 5: Buku Besar Mutasi Stok (Kartu Stok & Restock/Adjustment)

### 7.1 `GET /api/v1/stok/mutasi`
Mengambil kartu stok (riwayat mutasi stok) terurut dari yang terbaru.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Query Parameter Opsional:**
  - `produk_id` (int)
  - `tipe` (`IN`, `OUT`, `ADJUSTMENT`, `VOID_RETURN`)
  - `date_from` (`YYYY-MM-DD`)
  - `date_to` (`YYYY-MM-DD`)
  - `page` (int, default `1`)
  - `per_page` (int, default `20`, maks `100`)
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Daftar mutasi stok berhasil diambil.",
  "data": [
    {
      "id": 25,
      "produk_id": 4,
      "kode_produk": "PRD-004",
      "nama_produk": "Sirup Gula Aren 500ml",
      "user_id": 2,
      "user_nama": "Admin Gudang",
      "tipe": "IN",
      "qty_perubahan": 20,
      "stok_sebelum": 3,
      "stok_sesudah": 23,
      "referensi_kode": "RESTOCK-20261219-0001",
      "keterangan": "Restock dari Supplier PT Nusantara",
      "created_at": "2026-12-19 14:35:00"
    }
  ],
  "errors": null,
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 25,
    "total_pages": 2
  }
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `403 Forbidden` (Diakses oleh `kasir`):**
```json
{
  "code": 403,
  "status": false,
  "message": "Akses ditolak. Peran Anda tidak memiliki izin melihat kartu stok.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 7.2 `POST /api/v1/stok/mutasi`
Mencatat penambahan stok (*Restock* `IN`) atau penyesuaian stok (*Stock Opname* `ADJUSTMENT`) secara atomik menggunakan DB Transaction + `SELECT ... FOR UPDATE`. Jika hasil `ADJUSTMENT` membuat `stok <= min_stok`, `WebhookService::notifyLowStockIfNeeded()` dipanggil secara aman pasca-commit.

- **Auth / Role:** `admin_gudang`, `supervisor`
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`
- **Aturan Validasi:**
  - `tipe` hanya menerima `IN` atau `ADJUSTMENT` (`OUT` dan `VOID_RETURN` hanya dihasilkan oleh `TransaksiService`).
  - Untuk `IN`, `qty_perubahan` wajib `> 0`.
  - Untuk `ADJUSTMENT`, `qty_perubahan` boleh positif atau negatif (`!= 0`), namun `stok_sebelum + qty_perubahan` tidak boleh `< 0`.

**Request Body:**
```json
{
  "produk_id": 4,
  "tipe": "IN",
  "qty_perubahan": 20,
  "referensi_kode": "PO-20261219-01",
  "keterangan": "Restock dari Supplier PT Nusantara"
}
```

**Response `201 Created`:**
```json
{
  "code": 201,
  "status": true,
  "message": "Mutasi stok berhasil dicatat.",
  "data": {
    "id": 25,
    "produk_id": 4,
    "kode_produk": "PRD-004",
    "nama_produk": "Sirup Gula Aren 500ml",
    "tipe": "IN",
    "qty_perubahan": 20,
    "stok_sebelum": 3,
    "stok_sesudah": 23,
    "referensi_kode": "PO-20261219-01",
    "keterangan": "Restock dari Supplier PT Nusantara",
    "low_stock_triggered": false,
    "created_at": "2026-12-19 14:35:00"
  },
  "errors": null,
  "meta": null
}
```

**Response Error `400 Bad Request` / `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Produk dengan ID 999 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `409 Conflict` (Adjustment menyebabkan stok negatif):**
```json
{
  "code": 409,
  "status": false,
  "message": "Penyesuaian ditolak: stok produk Sirup Gula Aren 500ml saat ini 3, tidak dapat dikurangi sebesar 10.",
  "data": {
    "produk_id": 4,
    "stok_tersedia": 3,
    "qty_perubahan": -10
  },
  "errors": null,
  "meta": null
}
```

**Response Error `422 Unprocessable Entity`:**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi mutasi stok gagal.",
  "data": null,
  "errors": {
    "tipe": "Tipe mutasi manual hanya boleh IN atau ADJUSTMENT.",
    "qty_perubahan": "Untuk tipe IN, qty_perubahan harus lebih besar dari 0."
  },
  "meta": null
}
```

---

## 8. Grup 6: Transaksi POS (Checkout Multi-Item & Void)

### 8.1 `GET /api/v1/transaksi`
Mengambil daftar riwayat transaksi terurut dari yang terbaru dengan filter tanggal, status, pencarian kode transaksi, dan pagination.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Query Parameter Opsional:**
  - `date_from` (`YYYY-MM-DD`)
  - `date_to` (`YYYY-MM-DD`)
  - `status` (`PAID` atau `VOID`)
  - `search` (string): pencarian `kode_transaksi`
  - `page` (int, default `1`)
  - `per_page` (int, default `10`, maks `100`)
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Riwayat transaksi berhasil diambil.",
  "data": [
    {
      "id": 1,
      "kode_transaksi": "TRX-20261219-0001",
      "user_id": 3,
      "kasir_nama": "Kasir Toko",
      "total_item": 3,
      "total_harga": 158000,
      "bayar": 200000,
      "kembalian": 42000,
      "metode_bayar": "TUNAI",
      "status": "PAID",
      "tanggal": "2026-12-19 14:40:00"
    }
  ],
  "errors": null,
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 1,
    "total_pages": 1
  }
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 8.2 `GET /api/v1/transaksi/{id}`
Mengambil detail lengkap header dan seluruh baris item transaksi untuk tampilan detail serta pencetakan Struk `80mm` di `kasir-web`.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Detail transaksi berhasil diambil.",
  "data": {
    "id": 1,
    "kode_transaksi": "TRX-20261219-0001",
    "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
    "user_id": 3,
    "kasir_nama": "Kasir Toko",
    "total_item": 3,
    "total_harga": 158000,
    "bayar": 200000,
    "kembalian": 42000,
    "metode_bayar": "TUNAI",
    "status": "PAID",
    "tanggal": "2026-12-19 14:40:00",
    "items": [
      {
        "id": 1,
        "produk_id": 1,
        "nama_produk_snapshot": "Kopi Arabika Gayo 250g",
        "harga_satuan": 65000,
        "qty": 2,
        "subtotal": 130000
      },
      {
        "id": 2,
        "produk_id": 4,
        "nama_produk_snapshot": "Sirup Gula Aren 500ml",
        "harga_satuan": 28000,
        "qty": 1,
        "subtotal": 28000
      }
    ]
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:** Mengikuti format envelope standar.

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Transaksi dengan ID 999 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 8.3 `POST /api/v1/transaksi` (Checkout Multi-Item Atomik + Idempotency-Key)
Memproses checkout keranjang belanja multi-item secara atomik dengan proteksi *Idempotency-Key*, pengurutan `produk_id ASC` + `SELECT ... FOR UPDATE`, perhitungan harga murni di sisi server, pengurangan stok + pencatatan `stok_mutasi (OUT)`, serta pemicu `WebhookService` pasca-commit jika ada produk mencapai `stok <= min_stok`.

- **Auth / Role:** `kasir`, `supervisor` (`admin_gudang` ditolak `403 Forbidden`)
- **Header Wajib:**
  - `Accept: application/json`
  - `Content-Type: application/json`
  - `Authorization: Bearer <token>`
  - **`Idempotency-Key: <uuid-v4>`** (wajib tidak kosong, maks 64 karakter)

**Request Body:**
```json
{
  "metode_bayar": "TUNAI",
  "bayar": 200000,
  "items": [
    {
      "produk_id": 1,
      "qty": 2
    },
    {
      "produk_id": 4,
      "qty": 1
    }
  ]
}
```
> Catatan aturan `bayar`: untuk `TUNAI`, `bayar` wajib `>= total_harga` yang dihitung server; untuk `QRIS` atau `TRANSFER`, jika `bayar` tidak diisi atau sama dengan `total_harga`, server menetapkan `bayar = total_harga` dan `kembalian = 0` (jika diisi kurang dari `total_harga`, tetap ditolak `409 Conflict`). Jika `items` memuat `produk_id` yang sama lebih dari sekali, server menggabungkan `qty`-nya sebelum mengunci baris produk.

**Response `201 Created` (Transaksi baru berhasil):**
```json
{
  "code": 201,
  "status": true,
  "message": "Transaksi checkout berhasil diproses.",
  "data": {
    "id": 1,
    "kode_transaksi": "TRX-20261219-0001",
    "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
    "user_id": 3,
    "kasir_nama": "Kasir Toko",
    "total_item": 3,
    "total_harga": 158000,
    "bayar": 200000,
    "kembalian": 42000,
    "metode_bayar": "TUNAI",
    "status": "PAID",
    "tanggal": "2026-12-19 14:40:00",
    "items": [
      {
        "produk_id": 1,
        "nama_produk_snapshot": "Kopi Arabika Gayo 250g",
        "harga_satuan": 65000,
        "qty": 2,
        "subtotal": 130000
      },
      {
        "produk_id": 4,
        "nama_produk_snapshot": "Sirup Gula Aren 500ml",
        "harga_satuan": 28000,
        "qty": 1,
        "subtotal": 28000
      }
    ],
    "low_stock_alerts": [
      {
        "produk_id": 4,
        "nama_produk": "Sirup Gula Aren 500ml",
        "stok_tersisa": 2,
        "min_stok": 5
      }
    ]
  },
  "errors": null,
  "meta": null
}
```

**Response `200 OK` (Idempotent Replay — pengiriman ulang `Idempotency-Key` yang sama tanpa memotong stok kedua kali):**
```json
{
  "code": 200,
  "status": true,
  "message": "Idempotent replay",
  "data": {
    "id": 1,
    "kode_transaksi": "TRX-20261219-0001",
    "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
    "user_id": 3,
    "kasir_nama": "Kasir Toko",
    "total_item": 3,
    "total_harga": 158000,
    "bayar": 200000,
    "kembalian": 42000,
    "metode_bayar": "TUNAI",
    "status": "PAID",
    "tanggal": "2026-12-19 14:40:00",
    "items": [
      {
        "produk_id": 1,
        "nama_produk_snapshot": "Kopi Arabika Gayo 250g",
        "harga_satuan": 65000,
        "qty": 2,
        "subtotal": 130000
      },
      {
        "produk_id": 4,
        "nama_produk_snapshot": "Sirup Gula Aren 500ml",
        "harga_satuan": 28000,
        "qty": 1,
        "subtotal": 28000
      }
    ]
  },
  "errors": null,
  "meta": {
    "idempotent_replay": true
  }
}
```

**Response Error `400 Bad Request` (Header `Idempotency-Key` tidak dikirim atau JSON rusak):**
```json
{
  "code": 400,
  "status": false,
  "message": "Header Idempotency-Key wajib disertakan untuk proses checkout.",
  "data": null,
  "errors": {
    "Idempotency-Key": "Header Idempotency-Key tidak boleh kosong (maks 64 karakter)."
  },
  "meta": null
}
```

**Response Error `401 Unauthorized` / `403 Forbidden`:** Mengikuti format envelope standar (`admin_gudang` menerima `403`).

**Response Error `404 Not Found` (Salah satu `produk_id` di keranjang tidak ditemukan / sudah soft-delete -> seluruh transaksi di-rollback):**
```json
{
  "code": 404,
  "status": false,
  "message": "Produk dengan ID 999 tidak ditemukan atau sudah tidak aktif.",
  "data": null,
  "errors": {
    "produk_id": 999
  },
  "meta": null
}
```

**Response Error `409 Conflict` (Stok produk tidak mencukupi — seluruh item di-rollback atomik):**
```json
{
  "code": 409,
  "status": false,
  "message": "Stok tidak mencukupi untuk produk Sirup Gula Aren 500ml (diminta: 10, tersedia: 3).",
  "data": null,
  "errors": {
    "produk_id": 4,
    "nama_produk": "Sirup Gula Aren 500ml",
    "qty_diminta": 10,
    "stok_tersedia": 3
  },
  "meta": null
}
```

**Response Error `409 Conflict` (Nominal bayar kurang untuk metode TUNAI):**
```json
{
  "code": 409,
  "status": false,
  "message": "Nominal pembayaran kurang dari total belanja.",
  "data": null,
  "errors": {
    "total_harga": 158000,
    "bayar": 100000,
    "kurang": 58000
  },
  "meta": null
}
```

**Response Error `422 Unprocessable Entity` (`items` kosong, `qty <= 0`, atau `metode_bayar` tidak valid):**
```json
{
  "code": 422,
  "status": false,
  "message": "Validasi payload checkout gagal.",
  "data": null,
  "errors": {
    "metode_bayar": "Metode bayar harus salah satu dari: TUNAI, QRIS, TRANSFER.",
    "items.0.qty": "Jumlah qty setiap item harus bilangan bulat >= 1."
  },
  "meta": null
}
```

---

### 8.4 `POST /api/v1/transaksi/{id}/void` (Pembatalan Transaksi — Khusus Supervisor)
Membatalkan transaksi berstatus `PAID` menjadi `VOID` secara atomik, mengembalikan seluruh stok produk pada `transaksi_detail`, dan mencatat setiap pengembalian sebagai `VOID_RETURN` di `stok_mutasi`.

- **Auth / Role:** **`supervisor`** saja (`kasir` dan `admin_gudang` wajib ditolak `403 Forbidden`)
- **Header Wajib:** `Accept: application/json`, `Content-Type: application/json`, `Authorization: Bearer <token>`

**Request Body (Opsional):**
```json
{
  "alasan": "Pembeli membatalkan pesanan karena salah pilih varian"
}
```

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Transaksi berhasil dibatalkan (VOID) dan stok telah dikembalikan.",
  "data": {
    "id": 1,
    "kode_transaksi": "TRX-20261219-0001",
    "status": "VOID",
    "voided_by": "Supervisor Operasional",
    "updated_at": "2026-12-19 15:00:00",
    "returned_items": [
      {
        "produk_id": 1,
        "nama_produk": "Kopi Arabika Gayo 250g",
        "qty_dikembalikan": 2,
        "stok_sesudah": 18
      },
      {
        "produk_id": 4,
        "nama_produk": "Sirup Gula Aren 500ml",
        "qty_dikembalikan": 1,
        "stok_sesudah": 3
      }
    ]
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:** Mengikuti format envelope standar.

**Response Error `403 Forbidden` (`kasir` atau `admin_gudang` mencoba Void):**
```json
{
  "code": 403,
  "status": false,
  "message": "Akses ditolak. Hanya Supervisor yang berwenang melakukan Void transaksi.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `404 Not Found`:**
```json
{
  "code": 404,
  "status": false,
  "message": "Transaksi dengan ID 999 tidak ditemukan.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `409 Conflict` (Transaksi sudah berstatus VOID):**
```json
{
  "code": 409,
  "status": false,
  "message": "Transaksi TRX-20261219-0001 sudah berstatus VOID dan tidak dapat dibatalkan ulang.",
  "data": {
    "id": 1,
    "status": "VOID"
  },
  "errors": null,
  "meta": null
}
```

---

## 9. Grup 7: Dashboard & Monitor Log Integrasi

### 9.1 `GET /api/v1/dashboard/summary`
Mengambil ringkasan KPI operasional hari ini (berdasarkan zona waktu `Asia/Jakarta` dan hanya menghitung transaksi berstatus `PAID`), daftar produk dengan `stok <= min_stok`, serta 5 transaksi terbaru.

- **Auth / Role:** Authenticated (`admin_gudang`, `kasir`, `supervisor`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Ringkasan dashboard berhasil diambil.",
  "data": {
    "tanggal": "2026-12-19",
    "omzet_hari_ini": 450000,
    "transaksi_hari_ini": 6,
    "transaksi_void_hari_ini": 1,
    "total_produk_aktif": 15,
    "jumlah_low_stock": 3,
    "low_stock_products": [
      {
        "id": 4,
        "kode_produk": "PRD-004",
        "nama_produk": "Sirup Gula Aren 500ml",
        "nama_kategori": "Minuman & Kopi",
        "stok": 3,
        "min_stok": 5
      }
    ],
    "recent_transactions": [
      {
        "id": 6,
        "kode_transaksi": "TRX-20261219-0006",
        "kasir_nama": "Kasir Toko",
        "total_harga": 158000,
        "metode_bayar": "TUNAI",
        "status": "PAID",
        "tanggal": "2026-12-19 14:40:00"
      }
    ]
  },
  "errors": null,
  "meta": null
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

### 9.2 `GET /api/v1/logs/integration`
Mengambil daftar **50 log integrasi terbaru** (`INBOUND_API` dan `OUTBOUND_WEBHOOK`) dari tabel `integration_logs` untuk pemantauan lalu lintas komunikasi REST API dan Webhook Telegram secara transparan.

- **Auth / Role:** `admin_gudang`, `supervisor` (`kasir` ditolak `403 Forbidden`)
- **Header Wajib:** `Accept: application/json`, `Authorization: Bearer <token>`
- **Query Parameter Opsional:**
  - `direction` (`INBOUND_API` atau `OUTBOUND_WEBHOOK`)
  - `http_status` (int, misal `201`, `409`, `500`)
  - `limit` (int, default `50`, maks `50`)
- **Request Body:** Tidak ada

**Response `200 OK`:**
```json
{
  "code": 200,
  "status": true,
  "message": "Log integrasi berhasil diambil.",
  "data": [
    {
      "id": 42,
      "request_id": "a1b2c3d4-e5f6-4789-abcd-ef0123456789",
      "direction": "OUTBOUND_WEBHOOK",
      "endpoint": "https://api.telegram.org/bot<redacted>/sendMessage",
      "method": "POST",
      "http_status": 200,
      "duration_ms": 148,
      "summary": "[SIMULASI_OFFLINE] Low-Stock Alert: Sirup Gula Aren 500ml (PRD-004) stok=2 <= min_stok=5 | ref=TRX-20261219-0001",
      "created_at": "2026-12-19 14:40:01"
    },
    {
      "id": 41,
      "request_id": "a1b2c3d4-e5f6-4789-abcd-ef0123456789",
      "direction": "INBOUND_API",
      "endpoint": "/api/v1/transaksi",
      "method": "POST",
      "http_status": 201,
      "duration_ms": 34,
      "summary": "Checkout TRX-20261219-0001 (3 item, Rp 158.000) oleh kasir@gudang.com",
      "created_at": "2026-12-19 14:40:00"
    }
  ],
  "errors": null,
  "meta": {
    "limit": 50,
    "returned": 2
  }
}
```

**Response Error `401 Unauthorized`:**
```json
{
  "code": 401,
  "status": false,
  "message": "Token autentikasi tidak valid atau sudah kedaluwarsa.",
  "data": null,
  "errors": null,
  "meta": null
}
```

**Response Error `403 Forbidden` (Diakses oleh `kasir`):**
```json
{
  "code": 403,
  "status": false,
  "message": "Akses ditolak. Hanya Admin Gudang dan Supervisor yang dapat melihat log integrasi.",
  "data": null,
  "errors": null,
  "meta": null
}
```

---

## 10. Kontrak Outbound Webhook (Low-Stock Alert Telegram)

Ketika transaksi checkout (`POST /api/v1/transaksi`) atau penyesuaian stok (`POST /api/v1/stok/mutasi`) menyebabkan satu atau lebih produk memiliki `stok <= min_stok`, `WebhookService::notifyLowStockIfNeeded()` dieksekusi **setelah `$db->transCommit()`** di dalam blok `try-catch`:

- **Target Live (jika `TELEGRAM_BOT_TOKEN` & `TELEGRAM_CHAT_ID` terisi di `gudang-api/.env`):**
  - **Method & URL:** `POST https://api.telegram.org/bot{TELEGRAM_BOT_TOKEN}/sendMessage`
  - **Timeout:** `WEBHOOK_TIMEOUT` (default `5` detik)
  - **Payload JSON:**
    ```json
    {
      "chat_id": "<TELEGRAM_CHAT_ID>",
      "text": "[LOW STOCK ALERT - GUDANG API]\nRef: TRX-20261219-0001\n- PRD-004 | Sirup Gula Aren 500ml (Stok: 2 / Min: 5)\nSegera lakukan restock pada sistem gudang."
    }
    ```
- **Mode Simulasi / Fallback Offline (jika kredensial kosong atau koneksi Telegram gagal):**
  - Tidak melempar exception ke proses checkout kasir.
  - Tetap mencatat entri pada `integration_logs` dengan `direction = 'OUTBOUND_WEBHOOK'`, `endpoint` tersanitasi (`<redacted>` tanpa menyertakan token rahasia), `http_status = 200` (mode simulasi) atau kode error aktual/`0` (jika timeout live), serta `summary` berisi ringkasan produk *low-stock* yang terpicu.
