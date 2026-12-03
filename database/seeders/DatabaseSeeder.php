<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);

        // 2. Data Lokasi Multi-Gudang
        DB::table('locations')->insertOrIgnore([
            [
                'id'         => 1,
                'unit_name'  => 'Gudang Utama Purwodadi',
                'address'    => 'Jl. Raya Purwodadi No. 45, Kab. Pasuruan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id'         => 2,
                'unit_name'  => 'Rumah Sebelah',
                'address'    => 'Rumah Sebelah UD Grosir & Distribusi, Purwodadi',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Data Kategori Produk
        $categories = [
            ['id' => 7,  'name' => 'Roti dan Kue',       'image' => '1778497732.jpg'],
            ['id' => 8,  'name' => 'Camilan dan Snack',  'image' => '1778497807.jpg'],
            ['id' => 9,  'name' => 'Jajanan Manis',      'image' => '1778494640.jpg'],
            ['id' => 10, 'name' => 'Biskuit dan Wafer',  'image' => '1778497861.jpg'],
            ['id' => 11, 'name' => 'Permen dan Cokelat', 'image' => '1778497905.jpg'],
            ['id' => 12, 'name' => 'Minuman Sachet',     'image' => '1778494832.jpg'],
            ['id' => 13, 'name' => 'Snack Pedas',        'image' => '1778494910.jpg'],
        ];

        foreach ($categories as $cat) {
            DB::table('categories')->insertOrIgnore(array_merge($cat, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 4. Data Produk Master
        $products = [
            ['id' => 4,  'category_id' => 7,  'name' => 'Roti Aoka',               'image' => '1778496187.jpg', 'price' => 115000, 'stock' => 5940, 'unit_description' => '1 Dus = 60 Pcs',        'is_best_seller' => 1, 'is_visible' => 1],
            ['id' => 6,  'category_id' => 7,  'name' => 'Bakpia Pathok Kemasan',   'image' => '1778496425.jpg', 'price' => 140000, 'stock' => 290,  'unit_description' => '1 Pack isi 10 Box',     'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 8,  'category_id' => 8,  'name' => 'Momogi Cokelat',          'image' => '1778496595.jpg', 'price' => 18000,  'stock' => 1970, 'unit_description' => '1 Box isi 20 Pcs',      'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 10, 'category_id' => 8,  'name' => 'Permen Telur Cicak',      'image' => '1778496841.jpg', 'price' => 50000,  'stock' => 380,  'unit_description' => '1 box isi 20 toples',   'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 11, 'category_id' => 9,  'name' => 'Arum Manis Cup',          'image' => '1778496975.jpg', 'price' => 55000,  'stock' => 456,  'unit_description' => '1 Pack isi 12 Cup',     'is_best_seller' => 1, 'is_visible' => 1],
            ['id' => 12, 'category_id' => 11, 'name' => 'Yupi Gummy Bears',        'image' => '1778497031.jpg', 'price' => 44000,  'stock' => 1200, 'unit_description' => '1 Box isi 24 Bks',      'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 13, 'category_id' => 9,  'name' => 'Keripik Pisang Cokelat',  'image' => '1778497150.jpg', 'price' => 150000, 'stock' => 380,  'unit_description' => '1 Dus isi 20 Bks',      'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 14, 'category_id' => 10, 'name' => 'Nabati Wafer Keju',       'image' => '1778497230.jpg', 'price' => 110000, 'stock' => 1680, 'unit_description' => '1 Dus isi 60 Pcs',      'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 15, 'category_id' => 10, 'name' => 'Beng-Beng Share It',      'image' => '1778497338.jpg', 'price' => 110000, 'stock' => 376,  'unit_description' => '1 Dus = 8 Bag',         'is_best_seller' => 1, 'is_visible' => 1],
            ['id' => 16, 'category_id' => 11, 'name' => 'Silverqueen Chunky',      'image' => '1778497461.png', 'price' => 100000, 'stock' => 288,  'unit_description' => '1 Box isi 12 Pcs',      'is_best_seller' => 0, 'is_visible' => 1],
            ['id' => 17, 'category_id' => 12, 'name' => 'Kopi Kapal Api Mix',      'image' => '1778497539.jpg', 'price' => 140000, 'stock' => 2040, 'unit_description' => '1 Dus isi 120 Sachet',  'is_best_seller' => 1, 'is_visible' => 1],
            ['id' => 18, 'category_id' => 12, 'name' => 'Nutrisari Sweet Orange',  'image' => '1778497611.jpg', 'price' => 90000,  'stock' => 7200, 'unit_description' => '1 Dus isi 150 Sachet',  'is_best_seller' => 1, 'is_visible' => 1],
        ];

        foreach ($products as $prod) {
            DB::table('products')->insertOrIgnore(array_merge($prod, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 5. Data Satuan Konversi Bertingkat (Product Units)
        $units = [
            ['id' => 1,  'product_id' => 4,  'unit_name' => 'Dus',    'conversion_factor' => 60],
            ['id' => 2,  'product_id' => 4,  'unit_name' => 'Pcs',    'conversion_factor' => 1],
            ['id' => 3,  'product_id' => 6,  'unit_name' => 'Pack',   'conversion_factor' => 10],
            ['id' => 4,  'product_id' => 6,  'unit_name' => 'Box',    'conversion_factor' => 1],
            ['id' => 5,  'product_id' => 8,  'unit_name' => 'Box',    'conversion_factor' => 20],
            ['id' => 6,  'product_id' => 8,  'unit_name' => 'Pcs',    'conversion_factor' => 1],
            ['id' => 7,  'product_id' => 10, 'unit_name' => 'Box',    'conversion_factor' => 20],
            ['id' => 8,  'product_id' => 10, 'unit_name' => 'Toples', 'conversion_factor' => 1],
            ['id' => 9,  'product_id' => 11, 'unit_name' => 'Pack',   'conversion_factor' => 12],
            ['id' => 10, 'product_id' => 11, 'unit_name' => 'Cup',    'conversion_factor' => 1],
            ['id' => 11, 'product_id' => 12, 'unit_name' => 'Box',    'conversion_factor' => 24],
            ['id' => 12, 'product_id' => 12, 'unit_name' => 'Bks',    'conversion_factor' => 1],
            ['id' => 13, 'product_id' => 13, 'unit_name' => 'Dus',    'conversion_factor' => 20],
            ['id' => 14, 'product_id' => 13, 'unit_name' => 'Bks',    'conversion_factor' => 1],
            ['id' => 15, 'product_id' => 14, 'unit_name' => 'Dus',    'conversion_factor' => 60],
            ['id' => 16, 'product_id' => 14, 'unit_name' => 'Pcs',    'conversion_factor' => 1],
            ['id' => 17, 'product_id' => 15, 'unit_name' => 'Dus',    'conversion_factor' => 8],
            ['id' => 18, 'product_id' => 15, 'unit_name' => 'Bag',    'conversion_factor' => 1],
            ['id' => 19, 'product_id' => 16, 'unit_name' => 'Box',    'conversion_factor' => 12],
            ['id' => 20, 'product_id' => 16, 'unit_name' => 'Pcs',    'conversion_factor' => 1],
            ['id' => 21, 'product_id' => 17, 'unit_name' => 'Dus',    'conversion_factor' => 120],
            ['id' => 22, 'product_id' => 17, 'unit_name' => 'Sachet', 'conversion_factor' => 1],
            ['id' => 23, 'product_id' => 18, 'unit_name' => 'Dus',    'conversion_factor' => 150],
            ['id' => 24, 'product_id' => 18, 'unit_name' => 'Sachet', 'conversion_factor' => 1],
        ];

        foreach ($units as $unit) {
            DB::table('product_units')->insertOrIgnore(array_merge($unit, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 6. Data Tier Harga Reguler & Grosir (Product Prices)
        $prices = [
            ['id' => 1,  'product_unit_id' => 1,  'price_type' => 'regular', 'price' => 115000, 'min_quantity' => 1],
            ['id' => 2,  'product_unit_id' => 1,  'price_type' => 'grosir',  'price' => 110000, 'min_quantity' => 5],
            ['id' => 3,  'product_unit_id' => 2,  'price_type' => 'regular', 'price' => 2000,   'min_quantity' => 1],
            ['id' => 4,  'product_unit_id' => 3,  'price_type' => 'regular', 'price' => 140000, 'min_quantity' => 1],
            ['id' => 5,  'product_unit_id' => 3,  'price_type' => 'grosir',  'price' => 135000, 'min_quantity' => 5],
            ['id' => 6,  'product_unit_id' => 4,  'price_type' => 'regular', 'price' => 15000,  'min_quantity' => 1],
            ['id' => 7,  'product_unit_id' => 5,  'price_type' => 'regular', 'price' => 18000,  'min_quantity' => 1],
            ['id' => 8,  'product_unit_id' => 5,  'price_type' => 'grosir',  'price' => 17000,  'min_quantity' => 5],
            ['id' => 9,  'product_unit_id' => 6,  'price_type' => 'regular', 'price' => 1000,   'min_quantity' => 1],
            ['id' => 10, 'product_unit_id' => 7,  'price_type' => 'regular', 'price' => 50000,  'min_quantity' => 1],
            ['id' => 11, 'product_unit_id' => 7,  'price_type' => 'grosir',  'price' => 47500,  'min_quantity' => 5],
            ['id' => 12, 'product_unit_id' => 8,  'price_type' => 'regular', 'price' => 3000,   'min_quantity' => 1],
            ['id' => 13, 'product_unit_id' => 9,  'price_type' => 'regular', 'price' => 55000,  'min_quantity' => 1],
            ['id' => 14, 'product_unit_id' => 9,  'price_type' => 'grosir',  'price' => 52000,  'min_quantity' => 5],
            ['id' => 15, 'product_unit_id' => 10, 'price_type' => 'regular', 'price' => 5000,   'min_quantity' => 1],
            ['id' => 16, 'product_unit_id' => 11, 'price_type' => 'regular', 'price' => 44000,  'min_quantity' => 1],
            ['id' => 17, 'product_unit_id' => 11, 'price_type' => 'grosir',  'price' => 42000,  'min_quantity' => 5],
            ['id' => 18, 'product_unit_id' => 12, 'price_type' => 'regular', 'price' => 2000,   'min_quantity' => 1],
            ['id' => 19, 'product_unit_id' => 13, 'price_type' => 'regular', 'price' => 150000, 'min_quantity' => 1],
            ['id' => 20, 'product_unit_id' => 13, 'price_type' => 'grosir',  'price' => 145000, 'min_quantity' => 5],
            ['id' => 21, 'product_unit_id' => 14, 'price_type' => 'regular', 'price' => 8000,   'min_quantity' => 1],
            ['id' => 22, 'product_unit_id' => 15, 'price_type' => 'regular', 'price' => 110000, 'min_quantity' => 1],
            ['id' => 23, 'product_unit_id' => 15, 'price_type' => 'grosir',  'price' => 105000, 'min_quantity' => 5],
            ['id' => 24, 'product_unit_id' => 16, 'price_type' => 'regular', 'price' => 2000,   'min_quantity' => 1],
            ['id' => 25, 'product_unit_id' => 17, 'price_type' => 'regular', 'price' => 110000, 'min_quantity' => 1],
            ['id' => 26, 'product_unit_id' => 17, 'price_type' => 'grosir',  'price' => 106000, 'min_quantity' => 5],
            ['id' => 27, 'product_unit_id' => 18, 'price_type' => 'regular', 'price' => 14500,  'min_quantity' => 1],
            ['id' => 28, 'product_unit_id' => 19, 'price_type' => 'regular', 'price' => 100000, 'min_quantity' => 1],
            ['id' => 29, 'product_unit_id' => 19, 'price_type' => 'grosir',  'price' => 96000,  'min_quantity' => 5],
            ['id' => 30, 'product_unit_id' => 20, 'price_type' => 'regular', 'price' => 9000,   'min_quantity' => 1],
            ['id' => 31, 'product_unit_id' => 21, 'price_type' => 'regular', 'price' => 140000, 'min_quantity' => 1],
            ['id' => 32, 'product_unit_id' => 21, 'price_type' => 'grosir',  'price' => 135000, 'min_quantity' => 5],
            ['id' => 33, 'product_unit_id' => 22, 'price_type' => 'regular', 'price' => 1500,   'min_quantity' => 1],
            ['id' => 34, 'product_unit_id' => 23, 'price_type' => 'regular', 'price' => 90000,  'min_quantity' => 1],
            ['id' => 35, 'product_unit_id' => 23, 'price_type' => 'grosir',  'price' => 86000,  'min_quantity' => 5],
            ['id' => 36, 'product_unit_id' => 24, 'price_type' => 'regular', 'price' => 1000,   'min_quantity' => 1],
        ];

        foreach ($prices as $pr) {
            DB::table('product_prices')->insertOrIgnore(array_merge($pr, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 7. Data Stok Fisik per Gudang (Inventories)
        $inventories = [
            // Lokasi 1: Gudang Utama Purwodadi
            ['product_id' => 4,  'location_id' => 1, 'stock_pcs' => 4140],
            ['product_id' => 6,  'location_id' => 1, 'stock_pcs' => 200],
            ['product_id' => 8,  'location_id' => 1, 'stock_pcs' => 1370],
            ['product_id' => 10, 'location_id' => 1, 'stock_pcs' => 260],
            ['product_id' => 11, 'location_id' => 1, 'stock_pcs' => 332],
            ['product_id' => 12, 'location_id' => 1, 'stock_pcs' => 840],
            ['product_id' => 13, 'location_id' => 1, 'stock_pcs' => 260],
            ['product_id' => 14, 'location_id' => 1, 'stock_pcs' => 1140],
            ['product_id' => 15, 'location_id' => 1, 'stock_pcs' => 256],
            ['product_id' => 16, 'location_id' => 1, 'stock_pcs' => 190],
            ['product_id' => 17, 'location_id' => 1, 'stock_pcs' => 1320],
            ['product_id' => 18, 'location_id' => 1, 'stock_pcs' => 4950],
            // Lokasi 2: Rumah Sebelah
            ['product_id' => 4,  'location_id' => 2, 'stock_pcs' => 1800],
            ['product_id' => 6,  'location_id' => 2, 'stock_pcs' => 90],
            ['product_id' => 8,  'location_id' => 2, 'stock_pcs' => 600],
            ['product_id' => 10, 'location_id' => 2, 'stock_pcs' => 120],
            ['product_id' => 11, 'location_id' => 2, 'stock_pcs' => 124],
            ['product_id' => 12, 'location_id' => 2, 'stock_pcs' => 360],
            ['product_id' => 13, 'location_id' => 2, 'stock_pcs' => 120],
            ['product_id' => 14, 'location_id' => 2, 'stock_pcs' => 540],
            ['product_id' => 15, 'location_id' => 2, 'stock_pcs' => 120],
            ['product_id' => 16, 'location_id' => 2, 'stock_pcs' => 98],
            ['product_id' => 17, 'location_id' => 2, 'stock_pcs' => 720],
            ['product_id' => 18, 'location_id' => 2, 'stock_pcs' => 2250],
        ];

        foreach ($inventories as $inv) {
            DB::table('inventories')->insertOrIgnore(array_merge($inv, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}
