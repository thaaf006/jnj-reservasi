# Sistem Database Reservasi — JNJ Garden Resto & Cafe

Aplikasi web berbasis **PHP Native** dan **PostgreSQL** untuk mengelola data reservasi, pelanggan, dan tenaga kerja (staff serta manajer) di **JNJ Garden Resto & Cafe**.

Proyek ini disusun untuk memenuhi tugas **Mata Kuliah Basis Data — Fase 4** (Paralel 4, Kelompok 7, IPB University 2026).

## Anggota Kelompok 7
- **Althaaf Bintang Evandhika** — `M0403251027`
- **Nurjihan Rihhadatul Aisya** — `M0403251081`
- **Muhammad Arzal Al Buchari** — `M0403251126`

## Fitur Utama
- **Dashboard (`index.php`)**
  - Ringkasan statistik (Total Reservasi, Reservasi Confirmed, Total Pelanggan, Total Deposit Paid).
  - Cek ketersediaan tempat (`Indoor`, `Outdoor`, `VIP Room`) berdasarkan tanggal dan rentang jam.
  - Tabel 5 jadwal reservasi terbaru.
- **Data Reservasi (`/reservasi`)**
  - Pencarian multi-kriteria (case-insensitive) dengan dropdown ID Reservasi, Pelanggan, Manajer, dan Staff.
  - Tambah reservasi dengan auto-ID (`R00000000x`, `T000x`, `P000x`, `D000x`), pengecekan jadwal bentrok, opsi deposit, dan opsi tambah pelanggan baru langsung dari form.
  - Edit dan hapus reservasi (otomatis menghapus data relasi jenis, tempat, dan deposit melalui `ON DELETE CASCADE`).
- **Data Pelanggan (`/customer`)**
  - Pencarian pelanggan (case-insensitive), tambah pelanggan dengan auto-ID (`C000x`), edit, dan hapus.
- **Data Tenaga Kerja (`/tenaga_kerja`)**
  - Pengelolaan data **Staff** (`S000x`) dan **Manajer** (`M000x`) yang terhubung dengan tabel `WORKFORCE` (`W000x`).

## Struktur Folder

```text
/jnj-reservasi
├── assets/
│   ├── logo-jnj.jpg       # Logo JNJ Garden Resto & Cafe
│   └── style.css          # Stylesheet aplikasi
├── config/
│   └── db.php             # Konfigurasi koneksi PostgreSQL & helper
├── layout/
│   ├── header.php         # Navbar & notifikasi
│   └── footer.php         # Footer halaman
├── reservasi/
│   ├── index.php          # Daftar & cari reservasi
│   ├── create.php         # Form tambah reservasi
│   ├── edit.php           # Form edit reservasi
│   └── delete.php         # Proses hapus reservasi
├── customer/
│   ├── index.php          # Daftar & cari pelanggan
│   ├── create.php         # Form tambah pelanggan
│   ├── edit.php           # Form edit pelanggan
│   └── delete.php         # Proses hapus pelanggan
├── tenaga_kerja/
│   ├── index.php          # Daftar & cari staff & manajer
│   ├── create.php         # Form tambah staff / manajer
│   ├── edit.php           # Form edit staff / manajer
│   └── delete.php         # Proses hapus staff / manajer
├── index.php              # Dashboard utama
├── database.sql           # Skema tabel & data PostgreSQL
└── README.md              # Dokumentasi proyek
```

## Prasyarat
- **XAMPP** (Apache + PHP dengan ekstensi `pgsql` aktif di `php.ini`)
- **PostgreSQL** (disarankan versi 14 ke atas)

## Cara Menjalankan di Lokal (XAMPP)

1. **Clone atau salin proyek** ke folder `htdocs` XAMPP:
   ```text
   C:\xampp\htdocs\jnj-reservasi\
   ```
2. **Aktifkan ekstensi PostgreSQL di PHP** (jika belum):
   - Buka `C:\xampp\php\php.ini`
   - Pastikan baris `extension=pgsql` tidak diawali tanda `;`
   - Restart Apache di XAMPP Control Panel.
3. **Buat database di PostgreSQL** bernama `jnj_garden_reservasi`, lalu jalankan file `database.sql` melalui pgAdmin (Query Tool) atau `psql`.
4. **Sesuaikan koneksi database** di `config/db.php` jika username/password PostgreSQL berbeda:
   ```php
   $host     = 'localhost';
   $dbname   = 'jnj_garden_reservasi';
   $user     = 'postgres';
   $password = 'postgres';
   ```
5. **Nyalakan Apache** di XAMPP Control Panel dan buka di browser:
   ```text
   http://localhost/jnj-reservasi/
   ```
