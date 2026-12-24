<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $passwordHash = password_hash('password123', PASSWORD_DEFAULT);

        // 1. Seed 3 akun demo wajib (supervisor, admin_gudang, kasir)
        $users = [
            [
                'nama'       => 'Supervisor Operasional',
                'email'      => 'supervisor@gudang.com',
                'password'   => $passwordHash,
                'role'       => 'supervisor',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama'       => 'Admin Gudang',
                'email'      => 'admin@gudang.com',
                'password'   => $passwordHash,
                'role'       => 'admin_gudang',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama'       => 'Kasir Toko',
                'email'      => 'kasir@gudang.com',
                'password'   => $passwordHash,
                'role'       => 'kasir',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $userIds = [];
        foreach ($users as $user) {
            $existing = $this->db->table('users')->where('email', $user['email'])->get()->getRowArray();
            if ($existing) {
                $userIds[$user['email']] = (int) $existing['id'];
            } else {
                $this->db->table('users')->insert($user);
                $userIds[$user['email']] = (int) $this->db->insertID();
            }
        }

        $adminId = $userIds['admin@gudang.com'];

        // 2. Seed 4 kategori utama
        $categories = [
            ['kode_kategori' => 'KAT-MNM', 'nama_kategori' => 'Minuman & Kopi'],
            ['kode_kategori' => 'KAT-MKN', 'nama_kategori' => 'Makanan Ringan'],
            ['kode_kategori' => 'KAT-BHN', 'nama_kategori' => 'Bahan Pokok'],
            ['kode_kategori' => 'KAT-KBR', 'nama_kategori' => 'Kebutuhan Rumah Tangga'],
        ];

        $kategoriIds = [];
        foreach ($categories as $kat) {
            $existing = $this->db->table('kategori')->where('kode_kategori', $kat['kode_kategori'])->get()->getRowArray();
            if ($existing) {
                $kategoriIds[$kat['kode_kategori']] = (int) $existing['id'];
            } else {
                $this->db->table('kategori')->insert([
                    'kode_kategori' => $kat['kode_kategori'],
                    'nama_kategori' => $kat['nama_kategori'],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $kategoriIds[$kat['kode_kategori']] = (int) $this->db->insertID();
            }
        }

        // 3. Seed 15 produk (4 produk dengan stok <= min_stok agar peringatan langsung terlihat)
        $products = [
            // Kategori Minuman & Kopi (4 produk)
            ['KAT-MNM', 'PRD-001', 'Kopi Arabika Gayo 250g', 45000, 65000, 24, 5],
            ['KAT-MNM', 'PRD-002', 'Teh Hijau Melati Kotak 50s', 14000, 21000, 30, 6],
            ['KAT-MNM', 'PRD-003', 'Susu UHT Full Cream 1L', 15500, 22000, 18, 5],
            ['KAT-MNM', 'PRD-004', 'Sirup Gula Aren 500ml', 18000, 28000, 3, 5], // Low Stock (3 <= 5)

            // Kategori Makanan Ringan (4 produk)
            ['KAT-MKN', 'PRD-005', 'Keripik Singkong Balado 200g', 10000, 16000, 25, 5],
            ['KAT-MKN', 'PRD-006', 'Biskuit Gandum Cokelat 150g', 11000, 17500, 20, 5],
            ['KAT-MKN', 'PRD-007', 'Kacang Almond Panggang 100g', 22000, 34000, 2, 5], // Low Stock (2 <= 5)
            ['KAT-MKN', 'PRD-008', 'Wafer Krim Vanila 120g', 7500, 12000, 35, 8],

            // Kategori Bahan Pokok (4 produk)
            ['KAT-BHN', 'PRD-009', 'Beras Premium Pandan Wangi 5kg', 68000, 82000, 15, 4],
            ['KAT-BHN', 'PRD-010', 'Minyak Goreng Sawit 2L', 31000, 38500, 22, 5],
            ['KAT-BHN', 'PRD-011', 'Gula Pasir Kristal Putih 1kg', 14500, 18000, 4, 6], // Low Stock (4 <= 6)
            ['KAT-BHN', 'PRD-012', 'Tepung Terigu Serbaguna 1kg', 10500, 14500, 28, 6],

            // Kategori Kebutuhan Rumah Tangga (3 produk)
            ['KAT-KBR', 'PRD-013', 'Sabun Cuci Piring Jeruk Nipis 750ml', 12000, 18500, 19, 5],
            ['KAT-KBR', 'PRD-014', 'Deterjen Cair Konsentrat 800ml', 16500, 24000, 5, 5], // Low Stock (5 <= 5)
            ['KAT-KBR', 'PRD-015', 'Tisu Wajah 2 Ply 250 Sheets', 9500, 15000, 40, 8],
        ];

        foreach ($products as [$katKode, $sku, $nama, $hargaBeli, $hargaJual, $stok, $minStok]) {
            $existing = $this->db->table('produk')->where('kode_produk', $sku)->get()->getRowArray();
            if ($existing) {
                continue;
            }

            $this->db->table('produk')->insert([
                'kategori_id' => $kategoriIds[$katKode],
                'kode_produk' => $sku,
                'nama_produk' => $nama,
                'harga_beli'  => $hargaBeli,
                'harga_jual'  => $hargaJual,
                'stok'        => $stok,
                'min_stok'    => $minStok,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
                'deleted_at'  => null,
            ]);
            $produkId = (int) $this->db->insertID();

            if ($stok > 0) {
                $this->db->table('stok_mutasi')->insert([
                    'produk_id'      => $produkId,
                    'user_id'        => $adminId,
                    'tipe'           => 'IN',
                    'qty_perubahan'  => $stok,
                    'stok_sebelum'   => 0,
                    'stok_sesudah'   => $stok,
                    'referensi_kode' => 'INIT-' . $sku,
                    'keterangan'     => 'Stok awal produk (DemoSeeder)',
                    'created_at'     => $now,
                ]);
            }
        }
    }
}
