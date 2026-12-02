# Desa Wisata Tegalwaton

Website profil dan sistem pengelolaan konten untuk **Desa Wisata Tegalwaton**, Kecamatan Tengaran, Kabupaten Semarang. Desa ini dikenal dengan arena **Pacuan Kuda Tegalwaton**, mata air **Kali Senjoyo**, dan wisata alam pegunungan.

Website tersedia dalam **dua bahasa (Indonesia & Inggris)**, menampilkan destinasi, jadwal event, galeri foto/video, dan peta lokasi. Pengunjung dapat langsung menghubungi admin desa melalui halaman Kontak. Semua konten dikelola dari **panel admin**.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-3.4%20(build)-38B2AC?logo=tailwindcss&logoColor=white)
![Tanpa framework](https://img.shields.io/badge/Native-PHP%20%2B%20PDO-2a947d)

![Beranda](docs/screenshots/beranda.jpg)

---

## Daftar Isi

1. [Fitur](#fitur)
2. [Tangkapan Layar](#tangkapan-layar)
3. [Teknologi](#teknologi)
4. [Instalasi](#instalasi)
5. [Struktur Folder](#struktur-folder)
6. [Panduan Panel Admin](#panduan-panel-admin)
7. [Sistem Dua Bahasa](#sistem-dua-bahasa)
8. [Struktur Database](#struktur-database)
9. [Keamanan](#keamanan)
10. [Penanganan Kasus Khusus](#penanganan-kasus-khusus)
11. [Pengujian](#pengujian)
12. [Catatan](#catatan)

---

## Fitur

### Website publik

| Halaman | Isi |
|---|---|
| **Home** | Hero, ringkasan angka desa, destinasi unggulan, event mendatang, cuplikan galeri, ajakan menghubungi admin |
| **Tentang** | Visi & misi, kartu fasilitas desa, profil pemerintahan desa, peta geografis, statistik, **peta Google Maps** |
| **Wisata** | Daftar destinasi dengan filter kategori; halaman detail berisi deskripsi, galeri, event di lokasi tersebut, fasilitas, info kunjungan, dan peta |
| **Event** | Timeline event (mendatang di atas, yang sudah lewat ditandai "Event Selesai") dengan tombol **Tanya Tiket** |
| **Galeri** | Tab Semua/Foto/Video, filter per destinasi, blok sorotan, tata letak *masonry* yang mempertahankan rasio asli foto, lightbox dengan navigasi |
| **Kontak** | Formulir pesan dengan pilihan keperluan (info wisata, tiket event, kunjungan rombongan, lainnya), tombol WhatsApp, alamat, dan **peta Google Maps** |

Fitur lain:

- **Pengalih bahasa ID/EN** di navbar. Pilihan bahasa disimpan di sesi dan cookie.
- **Formulir terisi otomatis:** tombol "Hubungi Admin" di halaman destinasi dan "Tanya Tiket" di event membuka formulir Kontak yang sudah berisi keperluan dan teks pesan yang sesuai.
- **Lightbox** untuk semua foto dan video. Bisa dinavigasi dengan klik, tombol panah, *swipe*, dan keyboard.
- **Placeholder "Belum ada foto"** otomatis jika foto belum diunggah atau filenya hilang.
- **Responsif** dengan menu mobile, serta aksesibel (*skip link*, `aria-*`, fokus keyboard, dan `prefers-reduced-motion`).
- **SEO dasar:** `meta description`, Open Graph, dan `hreflang`.

### Panel admin (`/admin`)

| Menu | Fungsi |
|---|---|
| **Dashboard** | Ringkasan pesan, grafik pesan per bulan, keperluan terbanyak, destinasi paling banyak ditanyakan, pesan terbaru, event mendatang |
| **Destinasi Wisata** | Tambah/ubah/hapus, foto utama + galeri (unggah banyak sekaligus), kategori, unggulan, aktif/nonaktif, urutan, versi Inggris |
| **Event** | Tambah/ubah/hapus, duplikasi ke tahun berikutnya, filter (kategori, status, mendatang/lewat), pencarian, paginasi, ekspor CSV, versi Inggris |
| **Galeri** | Unggah foto/video (banyak sekaligus) atau tautan YouTube, kaitkan ke destinasi, judul ID/EN, filter dan pencarian |
| **Profil Desa** | Visi, misi, statistik, dan kartu fasilitas (ID/EN) |
| **Foto Website** | Ganti logo, latar Home, foto Visi & Misi, peta desa, serta foto halaman Event/Kontak/Login/Register |
| **Pesan Masuk** | Filter (status, keperluan, destinasi), pencarian, balas via WhatsApp/email dengan template, tandai dibaca, bersihkan pesan lama, ekspor CSV |
| **Pengguna** | Setujui/tolak pengajuan akun, tambah admin, cabut akses, reset password |
| **Pengaturan** | Nomor WhatsApp, email, alamat, kata kunci peta, tautan Google Maps & media sosial, ganti password |

---

## Tangkapan Layar

| Beranda (Bahasa Inggris) | Galeri |
|---|---|
| ![Beranda EN](docs/screenshots/beranda-en.jpg) | ![Galeri](docs/screenshots/galeri.jpg) |

| Detail destinasi | Dashboard admin |
|---|---|
| ![Detail](docs/screenshots/detail-wisata.jpg) | ![Dashboard](docs/screenshots/admin-dashboard.jpg) |

![Form destinasi dengan versi bahasa Inggris](docs/screenshots/admin-form-destinasi.jpg)

---

## Teknologi

- **PHP 8.1+** tanpa framework, dengan **PDO** dan *prepared statements*
- **MySQL 5.7+ / MariaDB 10.3+** (InnoDB, utf8mb4, *foreign key*)
- **Tailwind CSS** (CDN), dengan font Playfair Display dan Plus Jakarta Sans
- **JavaScript murni** tanpa library: lightbox, animasi, dan interaksi admin
- **Google Maps Embed** untuk peta (tanpa API key)

---

## Instalasi

### Kebutuhan

- XAMPP / Laragon dengan **PHP 8.1 atau lebih baru**
- Ekstensi PHP: `pdo_mysql`, `fileinfo`, `mbstring`, `gd` (sudah aktif di XAMPP)

### Langkah

1. **Salin proyek** ke folder web server, misalnya `C:\xampp\htdocs\desa-tegalwaton`.
2. **Jalankan** Apache dan MySQL dari XAMPP Control Panel.
3. **Import database:** buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu pilih file `database/db_tegalwaton.sql`. File ini otomatis membuat database `db_tegalwaton` beserta data awalnya.
4. **Sesuaikan koneksi:** salin `config/.env.example` menjadi `config/.env`, lalu isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`. File `.env` tidak ikut Git. Tanpa file ini dipakai default XAMPP (`root` tanpa password).
5. **Buka website** di `http://localhost/desa-tegalwaton/`.
6. **Masuk ke panel admin** di `http://localhost/desa-tegalwaton/admin/`.

### Akun awal

| Email | Password |
|---|---|
| `admin@tegalwaton.id` | `admin123` |

> Saat login pertama dengan password bawaan, panel admin memaksa Anda mengganti password di menu **Pengaturan** sebelum halaman lain bisa dibuka.

### Mengubah tampilan (opsional)

CSS Tailwind sudah dikompilasi ke `assets/css/tailwind.css` sehingga website tidak memakai CDN. Jika Anda mengubah kelas Tailwind di file PHP, bangun ulang dengan Node.js:

```bash
npm install
npm run build
```

### Setelah instalasi

- Isi **nomor WhatsApp admin** di **Pengaturan** agar tombol WhatsApp muncul di website.
- Pastikan folder `assets/uploads/` dapat ditulis oleh web server (di XAMPP Windows sudah otomatis).
- Untuk unggahan video besar, naikkan `upload_max_filesize` dan `post_max_size` di `php.ini` (misalnya `64M`).

---

## Struktur Folder

```
desa-tegalwaton/
├── index.php, tentang.php, wisata.php, event.php, galeri.php, kontak.php
├── admin/
│   ├── _header.php, _footer.php, _auth_header.php   tata letak panel admin
│   ├── login.php, register.php, logout.php
│   ├── dashboard.php
│   ├── wisata.php, wisata-form.php
│   ├── event.php, event-form.php, event-export.php
│   ├── galeri.php, foto-website.php
│   ├── profil-desa.php, pesan.php
│   └── pengguna.php, pengaturan.php
├── includes/
│   ├── init.php          bootstrap: sesi, zona waktu, koneksi, header keamanan
│   ├── functions.php     fungsi bantu (database, upload, validasi, keamanan)
│   ├── i18n.php          deteksi bahasa dan fungsi terjemahan
│   ├── components.php    komponen tampilan (kartu destinasi, peta, judul bagian)
│   ├── header.php, footer.php
│   └── lang/id.php, lang/en.php
├── config/database.php
├── database/db_tegalwaton.sql
├── assets/
│   ├── css/style.css, css/admin.css
│   ├── js/app.js, js/lightbox.js, js/admin.js
│   ├── images/           foto bawaan
│   ├── videos/           video dokumentasi + gambar sampul (.jpg)
│   └── uploads/          hasil unggahan admin (diabaikan Git)
└── docs/screenshots/
```

Folder `config/`, `includes/`, dan `database/` diblokir dari akses langsung lewat browser menggunakan `.htaccess`.

---

## Panduan Panel Admin

**Menambah destinasi**
Buka **Destinasi Wisata → Tambah Destinasi**. Isi nama dan deskripsi (wajib), lalu unggah foto utama dan beberapa foto galeri sekaligus. Bagian **English version** boleh dikosongkan. Tandai **★ unggulan** agar destinasi tampil di beranda.

**Menambah event**
Buka **Event → Tambah Event**. Pilih *destinasi tempat event* agar event juga tampil di halaman destinasi itu. Status tiket **Dibuka** memunculkan tombol "Tanya Tiket" yang mengarah ke formulir Kontak. Gunakan **Duplikat** untuk membuat event tahunan berikutnya dengan cepat.

**Menangani pesan**
Pesan dari halaman Kontak masuk ke **Pesan Masuk**, lengkap dengan keperluan dan destinasi/event terkait. Klik **Balas via WhatsApp/Email** untuk membalas dengan template sapaan, lalu tandai pesan sebagai dibaca.

**Menambah pengelola**
Calon pengelola mengajukan akun lewat halaman **Ajukan Akun** (`admin/register.php`). Pengajuan muncul di **Pengguna** untuk disetujui atau ditolak. Admin juga dapat membuat akun admin baru secara langsung.

---

## Sistem Dua Bahasa

Website publik mendukung **Bahasa Indonesia** (bawaan) dan **English**. Panel admin selalu berbahasa Indonesia.

**1. Teks antarmuka** disimpan di `includes/lang/id.php` dan `includes/lang/en.php` sebagai pasangan kunci-teks, lalu dipanggil dengan:

```php
<?= t('home.featured_title') ?>
<?= t('wisata.view_photos', $jumlahFoto) ?>   // mendukung format sprintf
```

**2. Konten database** memiliki kolom berakhiran `_en` (misalnya `nama_en` dan `deskripsi_en`). Fungsi `tr()` mengambil versi Inggris saat bahasa EN aktif, dan otomatis kembali ke versi Indonesia jika kolom `_en` kosong:

```php
<?= e(tr($wisata, 'deskripsi')) ?>
```

**3. Pengaturan** seperti visi dan misi memakai `setting_tr('visi')` dengan pola fallback yang sama.

**Alur pemilihan bahasa:** parameter `?lang=en` → disimpan di sesi + cookie selama 1 tahun → dipakai di halaman berikutnya. Format tanggal juga mengikuti bahasa (`12 Apr 2027` / `Apr 12, 2027`).

**Menambah teks baru:** tambahkan kunci yang sama di kedua file bahasa, lalu panggil `t('kunci')` di halaman.

---

## Struktur Database

| Tabel | Keterangan |
|---|---|
| `users` | Akun panel; `role` = `admin` atau `pending` (menunggu persetujuan) |
| `login_attempts` | Catatan login gagal per IP untuk pembatasan percobaan |
| `settings` | Pengaturan kunci-nilai: kontak, statistik, visi/misi ID/EN, slot foto |
| `wisata` | Destinasi wisata + kolom `_en` |
| `events` | Event + kolom `_en`, relasi opsional ke `wisata` |
| `galleries` | Foto/video/YouTube + `judul_en`, relasi opsional ke `wisata` |
| `fasilitas` | Kartu fasilitas desa + kolom `_en` |
| `messages` | Pesan dari halaman Kontak, berisi keperluan, relasi opsional ke `wisata` dan `events` |

Relasi memakai *foreign key* `ON DELETE SET NULL`. Saat destinasi atau event dihapus, foto, event, dan pesan terkait tetap tersimpan dan hanya dilepas dari relasinya.

---

## Keamanan

| Ancaman | Penanganan |
|---|---|
| SQL Injection | Semua query memakai PDO *prepared statements* |
| XSS | Semua output di-escape dengan `htmlspecialchars` (`e()`); tautan dari admin wajib `http(s)://` sehingga `javascript:` ditolak |
| CSRF | Token di setiap formulir POST, termasuk logout |
| Brute force login | Dikunci 15 menit setelah 5 kali gagal per IP. Disimpan di database, sehingga tidak bisa dilewati dengan menghapus cookie |
| Session fixation / hijacking | `session_regenerate_id()` saat login dan ganti password; cookie `HttpOnly` + `SameSite=Lax` |
| Sesi menganggur | Keluar otomatis setelah 2 jam tanpa aktivitas |
| Hak akses dicabut | Role diperiksa ulang di setiap permintaan, sehingga admin yang dicabut aksesnya langsung keluar |
| Upload berbahaya | Validasi MIME dari isi file (`finfo`) + `getimagesize`, batas ukuran, nama file acak, dan `.htaccess` yang mencegah eksekusi skrip di `assets/uploads/` |
| Path traversal | Penghapusan file hanya di dalam `assets/uploads/` dan menolak `..` |
| CSV injection | Sel ekspor yang diawali `= + - @` diberi awalan `'` |
| Spam formulir | *Honeypot* tersembunyi + jeda 30 detik antar-pesan per sesi |
| Password lemah | Minimal 8 karakter berisi huruf dan angka; *hash* `password_hash` dengan *rehash* otomatis |
| Clickjacking / MIME sniffing | Header `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` |

---

## Penanganan Kasus Khusus

| Kasus | Perilaku sistem |
|---|---|
| File yang diunggah melebihi `post_max_size` | Pesan "data terlalu besar", bukan error token |
| Salah satu file dalam unggahan massal tidak valid | Seluruh unggahan dibatalkan dan file yang sempat tersimpan dihapus |
| Tipe file tidak sesuai pilihan (foto ↔ video) | Ditolak, file dihapus |
| Tanggal tidak valid (mis. 30 Februari) | Ditolak oleh validasi tanggal ketat |
| Event aktif dengan tanggal lewat dan tiket "Dibuka" | Status tiket otomatis menjadi "Segera" dan admin diberi tahu |
| Event yang sudah lewat | Ditandai "Event Selesai" dan tidak bisa ditanyakan tiketnya |
| Nama destinasi kembar | Ditolak; slug URL selalu dibuat unik |
| Destinasi nonaktif / slug tidak ada | Halaman 404 yang ramah |
| Data dihapus dua kali atau ID tidak ada | Pesan "tidak ditemukan", tanpa error |
| Admin mencoba menghapus atau mencabut akses akun sendiri | Ditolak |
| Mencabut admin terakhir | Ditolak, minimal satu admin harus tersisa |
| Akun hasil pendaftaran mencoba login | Ditolak sampai disetujui admin |
| Parameter `?lang=` tidak dikenal | Diabaikan, bahasa sebelumnya tetap dipakai |
| Konten versi Inggris kosong | Otomatis memakai teks Bahasa Indonesia; admin melihat penanda **EN** pada data yang belum diterjemahkan |
| Foto hilang dari server | Placeholder "Belum ada foto", bukan gambar rusak |
| Statistik negatif / sangat besar | Dibatasi ke rentang yang wajar |
| Keluar dari formulir yang belum disimpan | Browser meminta konfirmasi |
| Password masih bawaan | Peringatan di halaman Pengaturan |

---

## Pengujian

Proyek diuji dengan skrip pengujian *end-to-end* (102 skenario) yang mencakup:

- Semua halaman publik dalam Bahasa Indonesia dan Inggris, termasuk konten database versi Inggris dan format tanggal
- Alur Kontak: validasi, isian otomatis dari destinasi/event, *honeypot*, jeda pengiriman, dan CSRF
- Proteksi seluruh halaman admin, alur pendaftaran → persetujuan → pencabutan akses
- CRUD destinasi, event, galeri, fasilitas, dan foto website, termasuk unggahan valid, palsu, dan campuran
- Penolakan URL `javascript:`, tanggal tidak valid, slot foto tidak dikenal, dan ID yang tidak ada
- Ekspor CSV, penguncian login per IP, serta logout yang aman dari CSRF

Seluruh skenario lulus tanpa *warning* PHP. Kode juga dicek dengan `php -l`.

---

## Catatan

- Data desa (alamat dan tautan media sosial resmi) diambil dari [tegalwaton.com](https://www.tegalwaton.com/). Informasi Kali Senjoyo dapat dilihat di Instagram [@senjoyovillage](https://www.instagram.com/senjoyovillage/).
- Harga tiket dan jam buka Kali Senjoyo serta Taman Soka sengaja dikosongkan karena belum ada data resmi. Website menampilkan "Tanyakan ke admin" sampai data diisi.
- Sebagian foto beresolusi rendah telah diperbesar dan dipertajam. Gantilah dengan foto asli beresolusi tinggi melalui panel admin bila tersedia.
- Logo Kabupaten Semarang digunakan sebagai identitas wilayah.
