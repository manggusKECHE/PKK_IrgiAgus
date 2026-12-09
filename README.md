<p align="center">
  <img src="assets/img/logo-steak-house-agus.svg" alt="Logo Steak House Agus" width="180">
</p>

# Steak House Agus

Aplikasi web pemesanan steak berbasis PHP dan MySQL. Pelanggan dapat melihat menu, memesan, memantau status pesanan, dan memberi rating; kasir mengelola pesanan; admin mengelola menu, stok, pengguna, dan laporan penjualan.

## Fitur

### Pelanggan
- Registrasi dan login akun
- Melihat daftar menu beserta harga dan stok
- Keranjang belanja dan checkout (tingkat kematangan, saus, topping, catatan)
- Pilihan metode pembayaran (Cash, QRIS, Transfer)
- Riwayat pesanan dan status pembayaran
- Memberi rating serta ulasan setelah pesanan selesai

### Kasir
- Melihat dan memproses pesanan masuk
- Memperbarui status pesanan dan konfirmasi pembayaran
- Mencetak struk pesanan

### Admin
- Dashboard ringkasan penjualan
- Mengelola menu (tambah, ubah, hapus)
- Mengelola stok menu
- Mengelola pengguna
- Melihat laporan penjualan

## Tampilan Aplikasi

### Halaman Utama

![Landing page Steak House Agus](docs/screenshots/01-landing.jpg)

### Pelanggan

| Login multi-peran | Daftar menu |
| --- | --- |
| ![Login](docs/screenshots/02-login.jpg) | ![Daftar menu](docs/screenshots/03-menu.jpg) |

| Keranjang belanja | Checkout |
| --- | --- |
| ![Keranjang belanja](docs/screenshots/04-cart.jpg) | ![Checkout](docs/screenshots/05-checkout.jpg) |

| Riwayat pesanan | Rating dan ulasan |
| --- | --- |
| ![Riwayat pesanan](docs/screenshots/06-history.jpg) | ![Rating](docs/screenshots/07-rating.jpg) |

### Admin

| Dashboard | Kelola menu |
| --- | --- |
| ![Dashboard admin](docs/screenshots/08-dashboard-admin.jpg) | ![Kelola menu](docs/screenshots/09-admin-menu.jpg) |

| Kelola stok | Laporan penjualan |
| --- | --- |
| ![Kelola stok](docs/screenshots/10-admin-stock.jpg) | ![Laporan penjualan](docs/screenshots/11-admin-report.jpg) |

| Kelola pengguna |  |
| --- | --- |
| ![Kelola pengguna](docs/screenshots/12-admin-users.jpg) | |

### Kasir

| Pesanan pelanggan | Cetak struk |
| --- | --- |
| ![Pesanan pelanggan](docs/screenshots/13-kasir-orders.jpg) | ![Cetak struk](docs/screenshots/14-kasir-receipts.jpg) |

## Teknologi

- PHP 8+ (PDO, session, password hashing)
- MySQL / MariaDB
- HTML, CSS, JavaScript (vanilla)

## Struktur Proyek

```
├── admin/              # Halaman admin (menu, stok, pengguna, laporan)
├── assets/             # CSS, JavaScript, dan gambar
├── database/           # Skema dan data awal (steak_house.sql)
├── includes/           # Konfigurasi, fungsi bantu, header/footer/sidebar
├── kasir/              # Halaman kasir (pesanan, struk)
├── cart.php            # Keranjang belanja
├── checkout.php        # Proses checkout
├── dashboard.php       # Dashboard sesuai peran pengguna
├── history.php         # Riwayat pesanan pelanggan
├── index.php           # Landing page
├── login.php           # Halaman login
├── logout.php          # Logout
├── menu.php            # Daftar menu
├── rating.php          # Rating dan ulasan
└── register.php        # Registrasi pelanggan
```

## Instalasi

1. Pastikan PHP 8+ dan MySQL/MariaDB sudah terpasang (misalnya melalui XAMPP atau Laragon).
2. Letakkan folder proyek di direktori web server, contoh `htdocs/Pemesanan Steak`.
3. Jalankan Apache dan MySQL.
4. Impor database:

   ```bash
   mysql -u root -p < database/steak_house.sql
   ```

   Atau impor file `database/steak_house.sql` melalui phpMyAdmin.

5. Sesuaikan koneksi database bila perlu. Nilai default dapat dilihat di `includes/config.php` dan dapat diubah lewat variabel environment:

   | Variabel  | Default             |
   |-----------|---------------------|
   | `DB_HOST` | `127.0.0.1`         |
   | `DB_NAME` | `steak_house_agus`  |
   | `DB_USER` | `root`              |
   | `DB_PASS` | (kosong)            |

6. Buka aplikasi di browser:

   ```
   http://localhost/Pemesanan%20Steak/
   ```

## Akun Demo

| Peran     | Username    | Password       |
|-----------|-------------|----------------|
| Admin     | `admin`     | `admin123`     |
| Kasir     | `kasir`     | `kasir123`     |
| Pelanggan | `pelanggan` | `pelanggan123` |

> Ganti kata sandi akun demo sebelum digunakan di lingkungan produksi.
