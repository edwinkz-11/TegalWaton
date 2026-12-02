# Desa Wisata Tegalwaton

Website profil dan sistem pengelolaan konten untuk Desa Wisata Tegalwaton, Kecamatan Tengaran, Kabupaten Semarang. Desa ini dikenal lewat arena pacuan kuda, mata air Kali Senjoyo, dan wisata alam pegunungan.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-3.4-38B2AC?logo=tailwindcss&logoColor=white)
![Tanpa framework](https://img.shields.io/badge/PHP%20native-PDO-14634e)

![Beranda](docs/screenshots/beranda.jpg)

## Gambaran Proyek

Proyek ini terdiri dari dua bagian yang berbagi satu database:

- **Website publik** untuk pengunjung. Isinya profil desa, daftar destinasi, jadwal event, galeri foto dan video, serta formulir kontak. Tersedia dalam Bahasa Indonesia dan Inggris.
- **Panel admin** untuk pengelola desa. Seluruh konten website dikelola dari sini tanpa perlu menyentuh kode.

Aplikasi ditulis dengan PHP native dan PDO, tanpa framework. Tampilan memakai Tailwind CSS yang sudah dikompilasi ke satu berkas CSS, sehingga website tidak bergantung pada CDN untuk gaya.

## Website Publik

| Halaman | Isi |
|---|---|
| Beranda | Gambar utama, ringkasan angka desa, destinasi unggulan, event mendatang, cuplikan galeri |
| Tentang | Visi dan misi, fasilitas desa, profil pemerintahan, statistik, peta lokasi |
| Wisata | Daftar destinasi dengan filter kategori. Halaman detail memuat deskripsi, galeri, event di lokasi itu, fasilitas, info kunjungan, dan peta |
| Event | Linimasa event. Event mendatang tampil di atas dan event yang sudah lewat ditandai selesai |
| Galeri | Foto, video, dan tautan YouTube dengan filter jenis dan destinasi, serta penampil gambar layar penuh |
| Kontak | Formulir pesan dengan pilihan keperluan, informasi kontak, dan peta |

Beberapa perilaku yang perlu diketahui:

- Pilihan bahasa disimpan di sesi dan cookie.
- Tombol "Hubungi Admin" di halaman destinasi dan "Tanya Tiket" di event membuka formulir kontak yang sudah terisi sesuai konteks.
- Foto yang belum diunggah atau hilang diganti placeholder, bukan gambar rusak.
- Halaman dapat dipakai dengan keyboard, dilengkapi tautan lewati ke konten, dan memakai atribut ARIA pada elemen interaktif.
- Tersedia metadata dasar untuk SEO: deskripsi, Open Graph, dan `hreflang`.

| Detail destinasi | Event |
|---|---|
| ![Detail destinasi](docs/screenshots/detail-wisata.jpg) | ![Event](docs/screenshots/event.jpg) |

| Tentang | Galeri |
|---|---|
| ![Tentang](docs/screenshots/tentang.jpg) | ![Galeri](docs/screenshots/galeri.jpg) |

| Kontak | Beranda versi Inggris | Tampilan ponsel |
|---|---|---|
| ![Kontak](docs/screenshots/kontak.jpg) | ![Beranda EN](docs/screenshots/beranda-en.jpg) | ![Ponsel](docs/screenshots/beranda-mobile.jpg) |

## Panel Admin

Panel berada di `/admin` dan hanya dapat dibuka oleh akun yang sudah disetujui.

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan pesan, grafik pesan per bulan, keperluan terbanyak, destinasi yang paling sering ditanyakan |
| Destinasi Wisata | Tambah, ubah, hapus, foto utama dan galeri, kategori, status tampil, urutan, versi Inggris |
| Event | CRUD, duplikasi ke tahun berikutnya, filter dan pencarian, paginasi, ekspor CSV |
| Galeri | Unggah foto dan video, atau tautan YouTube, dikaitkan ke destinasi |
| Profil Desa | Visi, misi, statistik, dan kartu fasilitas dalam dua bahasa |
| Foto Website | Mengganti logo dan foto latar tiap halaman |
| Pesan Masuk | Filter, pencarian, balasan lewat WhatsApp atau email dengan templat, ekspor CSV |
| Pengguna | Persetujuan akun pengelola, pencabutan akses, pengaturan ulang password |
| Pengaturan | Kontak desa, tautan peta dan media sosial, ganti password |

| Dashboard | Destinasi |
|---|---|
| ![Dashboard](docs/screenshots/admin-dashboard.jpg) | ![Destinasi](docs/screenshots/admin-destinasi.jpg) |

| Pesan masuk | Formulir destinasi |
|---|---|
| ![Pesan](docs/screenshots/admin-pesan.jpg) | ![Formulir](docs/screenshots/admin-form-destinasi.jpg) |

Data pada tangkapan layar admin adalah data contoh fiktif.

## Teknologi

| Lapisan | Pilihan |
|---|---|
| Bahasa | PHP 8.1 atau lebih baru |
| Database | MySQL 5.7+ atau MariaDB, diakses lewat PDO dengan prepared statement |
| Tampilan | Tailwind CSS 3.4 (dikompilasi), CSS sendiri di `style.css` dan `admin.css` |
| Skrip | JavaScript murni tanpa pustaka, untuk menu, penampil gambar, dan interaksi admin |
| Font | Inter dan Source Serif 4 dari Google Fonts |

## Struktur Folder

```
.
├── index.php, tentang.php, wisata.php, event.php, galeri.php, kontak.php
├── admin/                 halaman panel admin, satu berkas per modul
├── includes/
│   ├── init.php           sesi, zona waktu, koneksi, header keamanan
│   ├── functions.php      fungsi bantu: database, unggahan, validasi, autentikasi
│   ├── i18n.php           deteksi bahasa dan fungsi terjemahan
│   ├── components.php     komponen tampilan (kartu destinasi, peta, judul bagian)
│   ├── header.php, footer.php
│   └── lang/id.php, en.php
├── config/                konfigurasi koneksi database
├── database/              skema dan data awal
├── assets/
│   ├── css/               tailwind.css (hasil build), style.css, admin.css
│   ├── js/                app.js, lightbox.js, admin.js
│   ├── images/, videos/   media bawaan
│   └── uploads/           hasil unggahan admin (tidak ikut Git)
├── docs/screenshots/      tangkapan layar untuk README
├── tailwind.config.js, package.json
```

Folder `config/`, `includes/`, dan `database/` dilindungi dengan `.htaccess` agar tidak bisa dibuka langsung dari browser. Perlindungan ini khusus Apache. Pada Nginx, letakkan folder tersebut di luar document root.

## Model Data

| Tabel | Keterangan |
|---|---|
| `users` | Akun panel dengan peran `admin` atau `pending` |
| `login_attempts` | Catatan percobaan login dan pendaftaran untuk pembatasan |
| `settings` | Pengaturan kunci-nilai: kontak, statistik, visi dan misi, slot foto |
| `wisata` | Destinasi wisata |
| `events` | Event, dengan relasi opsional ke destinasi |
| `galleries` | Foto, video, dan tautan YouTube, dengan relasi opsional ke destinasi |
| `fasilitas` | Kartu fasilitas desa |
| `messages` | Pesan dari formulir kontak |

Relasi memakai foreign key `ON DELETE SET NULL`. Menghapus destinasi atau event tidak menghapus foto, event, atau pesan yang terkait, hanya melepas relasinya.

## Sistem Dua Bahasa

Teks antarmuka disimpan di `includes/lang/id.php` dan `includes/lang/en.php`, lalu dipanggil dengan `t('kunci')`. Konten database memiliki kolom berakhiran `_en`, dan fungsi `tr()` otomatis memakai teks Indonesia bila versi Inggris kosong. Panel admin selalu berbahasa Indonesia. Untuk menambah teks baru, tambahkan kunci yang sama di kedua berkas bahasa.

## Keamanan

Ringkasan mekanisme yang dipakai:

- Semua query memakai prepared statement, dan semua keluaran di-escape.
- Setiap formulir POST memakai token CSRF, termasuk logout.
- Login dibatasi per IP, sesi diregenerasi saat login, dan peran admin diperiksa ulang di setiap permintaan.
- Akun yang masih memakai password awal wajib menggantinya sebelum bisa memakai panel.
- Unggahan divalidasi dari isi berkas (bukan ekstensi), diberi nama acak, dan folder unggahan tidak dapat mengeksekusi skrip.
- Ekspor CSV melindungi dari formula injection.
- Header keamanan terpasang: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, dan HSTS saat memakai HTTPS.
- Konfigurasi rahasia (kredensial database) dibaca dari berkas `config/.env` yang tidak ikut Git.

## Menjalankan Secara Lokal

Prasyarat: PHP 8.1+ dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, dan `gd`, serta MySQL atau MariaDB. Paket XAMPP sudah mencukupi.

1. Salin proyek ke folder web server, misalnya `htdocs`.
2. Import `database/db_tegalwaton.sql` ke MySQL. Berkas ini membuat database dan data awal, dan menghapus tabel lama bila namanya sama.
3. Salin `config/.env.example` menjadi `config/.env`, lalu isi kredensial database Anda.
4. Buka website di browser. Panel admin ada di `/admin`.
5. Akun admin awal berasal dari data awal pada berkas SQL. Ganti password-nya pada login pertama.

Setelah itu isi nomor WhatsApp dan email desa di menu Pengaturan, dan pastikan folder `assets/uploads/` dapat ditulis oleh web server. Untuk unggahan video besar, naikkan `upload_max_filesize` dan `post_max_size` di `php.ini`.

### Mengubah Tampilan

CSS Tailwind sudah dikompilasi ke `assets/css/tailwind.css`. Jika Anda mengubah kelas Tailwind di berkas PHP, bangun ulang dengan Node.js:

```bash
npm install
npm run build
```

## Pengujian

Cakupan pemeriksaan yang dijalankan pada versi ini:

- Seluruh halaman publik dalam Bahasa Indonesia dan Inggris, termasuk halaman 404 untuk destinasi yang tidak ada
- Formulir kontak: validasi, pesan sukses, dan penyimpanan ke kotak masuk admin
- Login, penolakan password salah, kewajiban mengganti password awal, dan logout
- Pembatasan pendaftaran akun
- Seluruh halaman admin dan ekspor CSV
- Kesalahan konsol JavaScript dan peringatan PHP

Pemeriksaan dijalankan di Chrome dengan database SQLite pengganti. Pengujian pada MySQL atau MariaDB sebaiknya tetap dilakukan sebelum rilis.

## Catatan

- Harga tiket dan jam buka beberapa destinasi sengaja dikosongkan karena belum ada data resmi. Website menampilkan "Tanyakan ke admin" sampai data diisi.
- Sebagian foto beresolusi rendah. Gantilah dengan foto asli beresolusi tinggi melalui panel admin bila tersedia.
- Logo Kabupaten Semarang dipakai sebagai identitas wilayah.
