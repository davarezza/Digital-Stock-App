# Digital Stock — Sistem Informasi Inventaris Multi-Gudang & Penjualan B2B/B2C

**Digital Stock** adalah sistem informasi manajemen inventaris multi-gudang dan penjualan grosir/eceran berbasis web yang dibangun menggunakan **Laravel 12**, **Tailwind CSS (Vite)**, dan **MySQL**.

Sistem ini mendukung:

- Pencatatan stok fisik terpisah antar-gudang dalam satuan dasar (`Pcs`)
- Konversi kemasan bertingkat (`Dus`, `Pack`, `Box`, `Pcs`)
- Penetapan harga grosir otomatis
- Transaksi kasir *walk-in* (POS)
- Pencatatan kasbon/piutang B2B
- Pemesanan katalog digital terintegrasi WhatsApp

---

## 1. Prasyarat Lingkungan (System Requirements)

Pastikan perangkat lokal sudah terpasang komponen berikut:

- **PHP** >= 8.2 (ekstensi aktif: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- **Composer** >= 2.x
- **Node.js** >= 18.x dan **NPM** (wajib untuk menjalankan `npm run dev` pada aset Vite/Tailwind CSS)
- **MySQL / MariaDB** (Laragon, XAMPP, atau MySQL Server 8.0+)

---

## 2. Panduan Instalasi & Menjalankan Aplikasi (Dari File ZIP)

Ekstrak file ZIP proyek, buka terminal di direktori utama proyek, lalu jalankan langkah-langkah berikut **secara berurutan**.

### Langkah 1: Install Dependensi Backend (PHP) & Frontend (Node.js)

```bash
composer install
npm install
```

### Langkah 2: Konfigurasi File Environment (`.env`)

Salin file `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

Jika menggunakan Windows CMD (tanpa Git Bash):

```bat
copy .env.example .env
```

Generate kunci enkripsi aplikasi Laravel:

```bash
php artisan key:generate
```

### Langkah 3: Buat Database & Sesuaikan Koneksi

1. Jalankan layanan Apache/Nginx dan MySQL (melalui Laragon atau XAMPP).
2. Buat database kosong bernama `digital_stock` melalui phpMyAdmin atau MySQL CLI.
3. Buka file `.env` dan pastikan konfigurasi berikut sesuai dengan server lokal Anda:

```env
APP_NAME="Digital Stock"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=digital_stock
DB_USERNAME=root
DB_PASSWORD=
```

### Langkah 4: Siapkan Isi Database

Pilih **salah satu** cara berikut.

**Cara A: Migrasi & Seeder (disarankan)**

Perintah ini membangun seluruh struktur tabel sekaligus mengisi akun pengujian (Admin & Staf Gudang), lokasi gudang, kategori, 12 data produk, satuan konversi, harga grosir, dan saldo stok awal.

```bash
php artisan migrate:fresh --seed
```

> **Perhatian:** `migrate:fresh` menghapus seluruh tabel yang sudah ada di database tersebut.

Jika hanya ingin menjalankan ulang seeder akun pengguna:

```bash
php artisan db:seed --class=UserSeeder
```

**Cara B: Import SQL Manual**

Impor file `digital_stock.sql` melalui phpMyAdmin ke database `digital_stock`. Jika memakai cara ini, Anda **tidak perlu** menjalankan `php artisan migrate:fresh --seed`.

### Langkah 5: Hubungkan Symbolic Link Storage

Agar foto produk dan kategori di `storage/app/public` dapat tampil di halaman web:

```bash
php artisan storage:link
```

### Langkah 6: Jalankan Server Backend & Vite Frontend

Aplikasi memerlukan **dua terminal** yang berjalan bersamaan.

**Terminal 1 (server Laravel):**

```bash
php artisan serve
```

**Terminal 2 (Vite asset bundler):**

```bash
npm run dev
```

Setelah kedua server aktif, buka browser dan akses <http://127.0.0.1:8000>.

---

## 3. Akun Pengujian (Default Credentials)

Gunakan akun berikut untuk menguji pemisahan hak akses (*Role-Based Access Control*):

| Peran (Role) | Email | Password | Hak Akses Utama |
|---|---|---|---|
| **Owner / Admin** | `admin@digitalstock.com` | `password123` | Akses penuh: Kelola Akun Staf, Kategori & Produk, Satuan & Harga Grosir, Lokasi Gudang, Persetujuan Pesanan WA, Laporan Penjualan Bulanan, Kasir POS, Kasbon, & Mutasi Stok |
| **Staf Gudang** | `staff@digitalstock.com` | `password123` | Operasional harian: Pantau Stok Multi-Gudang, Cetak Laporan Stok Fisik (Opname), Mutasi Antar-Gudang, Damage Log, Kasir POS Walk-In, & Pencatatan Kasbon |
| **Pelanggan (B2B / B2C)** | Daftar via menu `/register` | Bebas | Melihat katalog produk *real-time*, menyusun draf pesanan (Wishlist), mengirim pesanan via WhatsApp, dan memantau riwayat status pesanan |
