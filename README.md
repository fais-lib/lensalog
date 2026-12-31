![gambar](assets/images/Screenshot%202026-12-31%20155424.png)

# LensaLog — Studio Gear & Asset Tracker

**LensaLog** adalah aplikasi web manajemen inventaris dan sirkulasi peralatan produksi kreatif (Kamera, Lensa, Audio, dan Lighting). Aplikasi ini dibangun menggunakan **PHP Native (Procedural MySQLi)**, **MySQL/MariaDB**, dan **Bootstrap 5.3 Lokal** yang dikustomisasi menggunakan CSS Variables untuk menghadirkan antarmuka *dark-slate & amber glassmorphism* tanpa ketergantungan CDN.

---

## Fitur Utama

- **Dashboard Statistik Interaktif:** Ringkasan jumlah total unit, peralatan siap pakai (*Tersedia*), dan peralatan yang sedang dipinjam dengan kartu interaktif yang berfungsi sekaligus sebagai filter cepat.
- **Manajemen Inventaris & Validasi Aset:** Registrasi gear baru lengkap dengan validasi otomatis untuk mencegah duplikasi kode aset.
- **Pencarian & Filter Instan:** Penyaringan daftar peralatan secara *real-time* berdasarkan kata kunci, kategori (*Kamera, Lensa, Audio, Lighting*), maupun status ketersediaan.
- **Log Riwayat Sirkulasi Otomatis:** Pencatatan otomatis waktu keluar dan waktu kembali setiap kali status peralatan berubah antara *Tersedia*, *Dipinjam*, dan *Maintenance*.
- **Autentikasi & Hak Akses Berbasis Role (`Admin` vs `Petugas`):**
  - **Admin:** Akses penuh untuk mengelola inventaris, sirkulasi, manajemen akun pengguna, serta penghapusan aset.
  - **Petugas:** Akses operasional untuk mencatat peminjaman, pengembalian, dan registrasi gear baru tanpa hak hapus aset.
- **Export Laporan Excel Native (`.xlsx`):** Generator laporan sirkulasi dalam format OpenXML (`.xlsx`) murni menggunakan kelas bawaan PHP `ZipArchive` tanpa library pihak ketiga, lengkap dengan border tabel dan lebar kolom otomatis.

---

## Struktur Proyek

```text
lensalog/
├── actions/
│   ├── export_excel.php        # Generator laporan riwayat sirkulasi (.xlsx)
│   └── logout.php              # Proses penghapusan sesi pengguna
├── assets/
│   ├── css/
│   │   ├── bootstrap.min.css   # Bootstrap 5.3 lokal
│   │   └── custom.css          # Kustomisasi tema dark-slate & glassmorphism
│   ├── images/
│   │   └── icon.png            # Favicon dan ikon aplikasi
│   └── js/
│       └── bootstrap.bundle.min.js
├── config/
│   ├── auth_check.php          # Middleware pengecekan sesi login & role
│   └── koneksi.php             # Konfigurasi koneksi MySQL/MariaDB
├── database/
│   └── db_lensalog.sql         # File struktur database MySQL
├── index.php                   # Dashboard utama & sirkulasi gear
├── login.php                   # Halaman autentikasi pengguna
└── users.php                   # Halaman manajemen akun (khusus Admin)
```

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.x (Procedural MySQLi, Session, ZipArchive)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, Bootstrap 5.3 (Local), Custom CSS3, Vanilla JavaScript

---

## Cara Instalasi Lokal

1. **Clone atau unduh** repositori ini ke dalam folder web server lokal Anda (`htdocs` pada XAMPP atau `www` pada Laragon).
2. **Aktifkan ekstensi `zip`** pada konfigurasi PHP (`php.ini`) agar fitur export `.xlsx` berjalan.
3. **Buat database** baru di phpMyAdmin dengan nama `db_lensalog`, lalu **import** file `database/db_lensalog.sql`.
4. **Sesuaikan koneksi database** di `config/koneksi.php` jika username/password MySQL lokal Anda berbeda dari pengaturan bawaan (`root` tanpa password).
5. **Jalankan aplikasi** melalui browser di alamat:
   ```text
   http://localhost/lensalog/
   ```

---

## Akun Default

Saat halaman `login.php` pertama kali dibuka pada database kosong, sistem otomatis membuatkan dua akun bawaan:

| Peran (Role) | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `123456` | Full Akses (Inventaris, Sirkulasi, Hapus Aset, Kelola Akun) |
| **Petugas** | `petugas` | `123456` | Operasional (Registrasi Gear & Sirkulasi Peminjaman) |
