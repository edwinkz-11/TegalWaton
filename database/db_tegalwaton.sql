-- PERINGATAN: berkas ini menjalankan DROP TABLE. Mengimpornya ke database yang sudah berisi data akan MENGHAPUS data tersebut.
-- Akun bawaan admin@tegalwaton.id wajib mengganti password saat login pertama.
CREATE DATABASE IF NOT EXISTS db_tegalwaton CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_tegalwaton;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS galleries;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS fasilitas;
DROP TABLE IF EXISTS wisata;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin','pending') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ip         VARCHAR(45)  NOT NULL,
  email      VARCHAR(150) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_login_attempts (ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE settings (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE wisata (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama           VARCHAR(150) NOT NULL,
  nama_en        VARCHAR(150) NOT NULL DEFAULT '',
  slug           VARCHAR(160) NOT NULL UNIQUE,
  kategori       ENUM('alam','budaya','olahraga','kuliner','edukasi') NOT NULL DEFAULT 'alam',
  ringkasan      VARCHAR(255) NOT NULL DEFAULT '',
  ringkasan_en   VARCHAR(255) NOT NULL DEFAULT '',
  deskripsi      TEXT NOT NULL,
  deskripsi_en   TEXT NOT NULL,
  harga_tiket    VARCHAR(80)  NOT NULL DEFAULT '',
  harga_tiket_en VARCHAR(80)  NOT NULL DEFAULT '',
  jam_buka       VARCHAR(80)  NOT NULL DEFAULT '',
  jam_buka_en    VARCHAR(80)  NOT NULL DEFAULT '',
  fasilitas      VARCHAR(255) NOT NULL DEFAULT '',
  fasilitas_en   VARCHAR(255) NOT NULL DEFAULT '',
  lokasi         VARCHAR(200) NOT NULL DEFAULT '',
  link_maps      VARCHAR(255) NOT NULL DEFAULT '',
  gambar         VARCHAR(255) NOT NULL DEFAULT '',
  unggulan       TINYINT(1)   NOT NULL DEFAULT 0,
  status         ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  urutan         INT NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE events (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  judul        VARCHAR(150) NOT NULL,
  judul_en     VARCHAR(150) NOT NULL DEFAULT '',
  lokasi       VARCHAR(150) NOT NULL DEFAULT '',
  lokasi_en    VARCHAR(150) NOT NULL DEFAULT '',
  tanggal      DATE NOT NULL,
  jam          VARCHAR(20)  NOT NULL DEFAULT '',
  kategori     ENUM('sports','cultural') NOT NULL DEFAULT 'sports',
  label        VARCHAR(50)  NOT NULL DEFAULT '',
  label_en     VARCHAR(50)  NOT NULL DEFAULT '',
  status       ENUM('active','draft') NOT NULL DEFAULT 'active',
  status_tiket ENUM('open','soon','sold') NOT NULL DEFAULT 'open',
  harga        VARCHAR(50)  NOT NULL DEFAULT '',
  harga_en     VARCHAR(50)  NOT NULL DEFAULT '',
  deskripsi    TEXT NOT NULL,
  deskripsi_en TEXT NOT NULL,
  gambar       VARCHAR(255) NOT NULL DEFAULT '',
  wisata_id    INT NULL,
  created_at   DATETIME NOT NULL,
  INDEX idx_events_tanggal (status, tanggal),
  FOREIGN KEY (wisata_id) REFERENCES wisata(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE galleries (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  judul      VARCHAR(150) NOT NULL DEFAULT '',
  judul_en   VARCHAR(150) NOT NULL DEFAULT '',
  tipe       ENUM('foto','video') NOT NULL DEFAULT 'foto',
  file       VARCHAR(255) NOT NULL DEFAULT '',
  video_url  VARCHAR(255) NOT NULL DEFAULT '',
  wisata_id  INT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_galleries_tipe (tipe, created_at),
  FOREIGN KEY (wisata_id) REFERENCES wisata(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE fasilitas (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  judul        VARCHAR(150) NOT NULL,
  judul_en     VARCHAR(150) NOT NULL DEFAULT '',
  deskripsi    TEXT NOT NULL,
  deskripsi_en TEXT NOT NULL,
  urutan       INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  kontak     VARCHAR(150) NOT NULL,
  subjek     ENUM('wisata','tiket','rombongan','lainnya') NOT NULL DEFAULT 'lainnya',
  pesan      TEXT NOT NULL,
  wisata_id  INT NULL,
  event_id   INT NULL,
  dibaca     TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  INDEX idx_messages_dibaca (dibaca, created_at),
  FOREIGN KEY (wisata_id) REFERENCES wisata(id) ON DELETE SET NULL,
  FOREIGN KEY (event_id)  REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (nama, email, password, role, created_at) VALUES ('Admin Desa', 'admin@tegalwaton.id', '$2y$10$jpXZNwISO7ZFA84DcCnOfOni7.OKLQOQ6OE/m7OOBPNHJuyyBf4s.', 'admin', '2026-11-14 08:00:00');

INSERT INTO settings (kunci, nilai) VALUES
('total_visitor', '0'),
('stat_penduduk', '3500'),
('stat_hektar', '450'),
('stat_wisata', '5'),
('stat_event', '1'),
('visi', 'Terwujudnya Desa Tegalwaton menjadi desa mandiri, maju, makmur, bermartabat, aman dan sejahtera melalui bidang ekonomi, pariwisata, hukum dan IPTEK dengan berlandaskan Pancasila.'),
('visi_en', 'To make Tegalwaton an independent, progressive, prosperous, dignified, safe and thriving village through the economy, tourism, law, and science and technology, grounded in Pancasila.'),
('misi', 'Bidang Ekonomi|Membangun perekonomian yang adil, berkualitas, memanfaatkan potensi lokal, pertanian, pertumbuhan UMKM, untuk kemakmuran seluruh warga Desa Tegalwaton.\nBidang Pariwisata|Membangun dan memajukan sektor pariwisata dengan mengembangkan sarana prasarana, fasilitas, pelestarian lingkungan.\nBidang Hukum|Menjamin dan menumbuhkan kesadaran hukum, menjamin keadilan dalam segala bidang, memberikan hak masyarakat dan melayani masyarakat dengan adil.\nBidang IPTEK|Menciptakan manusia yang cerdas, bermartabat dan juga menggunakan teknologi tepat guna untuk meningkatkan efisiensi dan efektivitas.'),
('misi_en', 'Economy|Build a fair, high-quality economy that makes the most of local potential, agriculture and small businesses for the prosperity of every resident of Tegalwaton.\nTourism|Develop and advance the tourism sector by improving infrastructure, facilities and environmental conservation.\nLaw|Promote legal awareness, guarantee justice in every field, uphold the rights of the community and serve everyone fairly.\nScience & Technology|Nurture smart, dignified people who use appropriate technology to work more efficiently and effectively.'),
('no_whatsapp', ''),
('email_desa', ''),
('alamat_desa', 'Jl. Letjend Soemitro No.17, Desa Tegalwaton, Kec. Tengaran, Kab. Semarang, Jawa Tengah 50775'),
('maps_query', 'Pacuan Kuda Tegalwaton, Tengaran, Kabupaten Semarang'),
('link_maps', 'https://maps.google.com/?q=Pacuan+Kuda+Tegalwaton+Tengaran'),
('link_facebook', 'https://www.facebook.com/profile.php?id=100073429669058'),
('link_instagram', 'https://www.instagram.com/desa_tegalwaton'),
('link_youtube', 'https://www.youtube.com/@pemdestegalwaton7863');

INSERT INTO wisata (nama, nama_en, slug, kategori, ringkasan, ringkasan_en, deskripsi, deskripsi_en, harga_tiket, harga_tiket_en, jam_buka, jam_buka_en, fasilitas, fasilitas_en, lokasi, link_maps, gambar, unggulan, urutan, created_at) VALUES
('Pacuan Kuda Tegalwaton', 'Tegalwaton Racecourse', 'pacuan-kuda-tegalwaton', 'olahraga', 'Arena pacuan kuda ikonik dengan panorama Gunung Merbabu, Merapi, dan Telomoyo.', 'An iconic horse racing arena with panoramic views of Mount Merbabu, Merapi and Telomoyo.', 'Arena Pacuan Kuda Tegalwaton adalah ikon kebanggaan desa dan salah satu sirkuit berkuda terbaik di Jawa Tengah. Di luar musim kejuaraan, pengunjung dapat menikmati suasana arena, melihat latihan kuda pacu, dan berfoto dengan latar pegunungan. Saat event berlangsung, tribun dipenuhi penonton dari berbagai daerah.', 'The Tegalwaton Racecourse is the pride of the village and one of the finest equestrian circuits in Central Java. Outside the racing season, visitors can enjoy the arena, watch racehorses train and take photos against the mountain backdrop. On race days, the grandstands fill with spectators from all over the region.', 'Gratis (event: sesuai tiket)', 'Free (events: ticketed)', 'Setiap hari, 07.00 - 17.00', 'Daily, 7 AM - 5 PM', 'Parkir luas, Tribun, Toilet, Musala, Warung UMKM', 'Large parking area, Grandstands, Restrooms, Prayer room, Local food stalls', 'Desa Tegalwaton, Kec. Tengaran, Kab. Semarang', 'https://maps.google.com/?q=Pacuan+Kuda+Tegalwaton', 'assets/images/kuda-lintasan-tribun.jpg', 1, 1, '2026-11-14 08:00:00'),
('Kali Senjoyo', 'Senjoyo Spring', 'kali-senjoyo', 'alam', 'Danau mata air alami yang jernih dengan perahu bebek, perahu dayung, dan suasana teduh di bawah pepohonan besar.', 'A clear natural spring lake with swan boats, rowing boats and shady, towering trees.', 'Kali Senjoyo (Senjoyo Village) adalah kawasan wisata mata air di Desa Tegalwaton. Airnya jernih dan sejuk, dikelilingi pepohonan besar yang membuat suasana teduh sepanjang hari. Pengunjung dapat berkeliling danau dengan perahu bebek atau perahu dayung, bersantai di tepi air, dan menikmati jajanan di warung sekitar. Di kawasan ini juga terdapat Bumi Perkemahan Senjoyo yang kerap dipakai untuk kegiatan warga dan perkemahan.\n\nInfo terbaru dari pengelola: Instagram @senjoyovillage.', 'Senjoyo Spring (Senjoyo Village) is a natural spring area in Tegalwaton. The water is clear and cool, surrounded by large trees that keep it shaded all day. Visitors can tour the lake on swan boats or rowing boats, relax by the water and enjoy snacks from nearby stalls. The area also hosts the Senjoyo Campground, often used for community events and camping.\n\nLatest updates from the managers: Instagram @senjoyovillage.', '', '', '', '', 'Perahu bebek, Perahu dayung, Bumi perkemahan, Gazebo, Warung, Parkir, Toilet', 'Swan boats, Rowing boats, Campground, Gazebos, Food stalls, Parking, Restrooms', 'Desa Tegalwaton, Kec. Tengaran, Kab. Semarang', 'https://maps.google.com/?q=Kali+Senjoyo+Tengaran', 'assets/images/wisata-senjoyo.jpg', 1, 2, '2026-11-14 08:00:00'),
('Taman Soka', 'Soka Park', 'taman-soka', 'alam', 'Destinasi wisata air ramah keluarga dengan udara pegunungan yang sejuk.', 'A family-friendly water park with cool mountain air.', 'Taman Soka di Dusun Kadilobo menawarkan wisata air yang ramah keluarga dengan udara pegunungan yang sejuk dan pemandangan pedesaan yang asri. Tersedia gazebo dan area santai untuk beristirahat.', 'Soka Park in Kadilobo hamlet offers family-friendly water recreation with cool mountain air and lush countryside views. Gazebos and lounging areas are available for resting.', '', '', '', '', 'Kolam air, Gazebo, Parkir, Warung', 'Pools, Gazebos, Parking, Food stalls', 'Dusun Kadilobo, Desa Tegalwaton', '', '', 1, 3, '2026-11-14 08:00:00');

INSERT INTO events (judul, judul_en, lokasi, lokasi_en, tanggal, jam, kategori, label, label_en, status, status_tiket, harga, harga_en, deskripsi, deskripsi_en, gambar, wisata_id, created_at) VALUES
('Piala Bank Mandiri Tbk', 'Bank Mandiri Cup', 'Main Arena Pacuan Kuda', 'Main Racecourse Arena', '2027-04-12', '14:00 WIB', 'sports', 'Premiere Stakes', 'Premiere Stakes', 'active', 'open', 'Rp 50.000', 'IDR 50,000', 'Saksikan kuda pacu murni (thoroughbred) papan atas berlaga di lintasan rumput alami arena andalan kami yang bersejarah. Nantikan persaingan sengit dan pelayanan yang luar biasa.', 'Watch top thoroughbred racehorses compete on the natural track of our historic arena. Expect fierce competition and outstanding hospitality.', 'assets/images/logo-mandiri.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 08:00:00'),
('Piala Pertamina', 'Pertamina Cup', 'Royal Enclosure', 'Royal Enclosure', '2027-05-28', '13:00 WIB', 'sports', 'Heritage Event', 'Heritage Event', 'active', 'open', 'Rp 50.000', 'IDR 50,000', 'Kejuaraan nasional yang mempertemukan kuda-kuda dan joki terbaik di Indonesia di lintasan rumput alami arena andalan kami. Sebuah kompetisi sengit yang tak boleh dilewatkan.', 'A national championship bringing together Indonesia''s best horses and jockeys on our natural track. A thrilling competition you won''t want to miss.', 'assets/images/logo-pertamina.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 08:00:00'),
('Derby Triple Crown', 'Triple Crown Derby', 'Main Arena Pacuan Kuda', 'Main Racecourse Arena', '2027-07-15', '12:00 WIB', 'sports', 'Championship', 'Championship', 'active', 'soon', '', '', 'Saksikan balap kuda dengan megabintang kuda pacu nasional bersaing di atas rumput alami arena andalan kami. Nantikan persaingan sengit dan pelayanan yang luar biasa.', 'See the nation''s star racehorses battle it out on our natural track. Expect fierce competition and outstanding hospitality.', 'assets/images/poster-derby.jpeg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 08:00:00'),
('Festival Tari Tradisional', 'Traditional Dance Festival', 'Pacuan Tribun', 'Racecourse Grandstand', '2027-11-02', '19:00 WIB', 'cultural', 'Budaya', 'Culture', 'draft', 'soon', 'Gratis', 'Free', 'Pagelaran tari tradisional warga Desa Tegalwaton di tribun arena pacuan.', 'Traditional dance performances by Tegalwaton residents at the racecourse grandstand.', '', NULL, '2026-11-14 08:00:00');

INSERT INTO fasilitas (judul, judul_en, deskripsi, deskripsi_en, urutan) VALUES
('Fasilitas Transportasi Kesehatan dan Darurat', 'Health & Emergency Transport', '(Mobil Siaga Gratis). Desa Tegalwaton memiliki armada kendaraan operasional yang dapat digunakan oleh warga, mencakup Mobil Siaga Desa, Ambulance Siaga untuk kebutuhan medis darurat, serta Ambulance Kereta Merta (mobil jenazah).', '(Free standby vehicles). Tegalwaton operates vehicles residents can use, including the Village Standby Car, a standby ambulance for medical emergencies and a hearse.', 1),
('Fasilitas Pelayanan Administrasi Terpadu', 'Integrated Administrative Services', '(Adminduk & Online). Pemerintah desa memfasilitasi pengurusan dokumen kependudukan melalui layanan Adminduk, seperti pencetakan KTP Elektronik, didukung sistem administrasi online sehingga surat-menyurat lebih mudah dan terintegrasi.', '(Civil registry & online). The village helps residents with population documents such as electronic ID cards, backed by an online system that makes paperwork simpler and integrated.', 2),
('Pusat Transparansi dan Informasi Publik Digital', 'Digital Transparency & Public Information Center', 'Sebagai komitmen Desa Anti Korupsi, warga dapat mengakses infografis desa, rincian kebijakan dan alokasi APBDes, laporan pertanggungjawaban, hingga Saluran Penerimaan Pengaduan secara langsung.', 'As part of its Anti-Corruption Village commitment, residents can access village infographics, policy and budget details, accountability reports and a direct complaints channel.', 3),
('Fasilitas Pelayanan Sosial dan Pengukuran Kepuasan Warga', 'Social Services & Resident Satisfaction', 'Ruang khusus Pelayanan Sosial, sarana pengaduan baku, maklumat pelayanan, serta Survei Kepuasan rutin untuk mengevaluasi kinerja aparatur desa.', 'A dedicated social services room, a standard complaints procedure, a service charter and regular satisfaction surveys to evaluate village staff performance.', 4);

INSERT INTO galleries (judul, judul_en, tipe, file, wisata_id, created_at) VALUES
('Persaingan ketat menjelang finish', 'A tight battle near the finish line', 'foto', 'assets/images/balapan-finish.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:59:00'),
('Joki melintas di depan gerbang start', 'A jockey passing the starting gate', 'foto', 'assets/images/pacuan-start-gate.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:58:00'),
('Arena Pacuan Kuda Tegalwaton dari udara', 'Tegalwaton Racecourse from above', 'foto', 'assets/images/arena-udara.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:57:00'),
('Penyerahan piala Juara 1 Piala Japfa', 'Japfa Cup first-place trophy ceremony', 'foto', 'assets/images/penyerahan-piala-2.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:56:00'),
('Tikungan lintasan dipadati penonton', 'Crowds lining the track bend', 'foto', 'assets/images/tikungan-lintasan.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:55:00'),
('Kuda pacu melaju di depan tribun VIP', 'Racehorses speeding past the VIP stand', 'foto', 'assets/images/pacuan-depan-tribun-vip.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:54:00'),
('Latihan kuda pacu berlatar pegunungan', 'Racehorse training with a mountain backdrop', 'foto', 'assets/images/latihan-kuda-gunung.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:53:00'),
('Parade kuda sebelum lomba', 'Pre-race horse parade', 'foto', 'assets/images/parade-kuda-tribun.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:52:00'),
('Perahu bebek di Kali Senjoyo', 'Swan boats at Senjoyo Spring', 'foto', 'assets/images/senjoyo-perahu-bebek.jpg', (SELECT id FROM wisata WHERE slug = 'kali-senjoyo'), '2026-11-14 07:51:00'),
('Gerbang start Indonesia''s Horse Racing', 'Indonesia''s Horse Racing starting gate', 'foto', 'assets/images/gerbang-start.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:50:00'),
('Kuda pemenang di winner circle', 'The winning horse in the winner circle', 'foto', 'assets/images/lingkaran-pemenang.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:49:00'),
('Danau Kali Senjoyo yang teduh', 'The shady Senjoyo Spring lake', 'foto', 'assets/images/senjoyo-danau.jpg', (SELECT id FROM wisata WHERE slug = 'kali-senjoyo'), '2026-11-14 07:48:00'),
('Kuda pacu di lintasan, tribun & menara pantau', 'Racehorses on the track by the grandstand and tower', 'foto', 'assets/images/kuda-lintasan-tribun.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:47:00'),
('Penonton memadati tribun', 'Spectators filling the grandstand', 'foto', 'assets/images/tribun-penonton.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:46:00'),
('Gazebo sawah di pagi hari', 'A rice-field gazebo in the morning', 'foto', 'assets/images/sawah-gazebo-pagi.jpg', NULL, '2026-11-14 07:45:00'),
('Tribun utama dengan bendera peserta', 'Main grandstand with participant flags', 'foto', 'assets/images/tribun-vip-bendera.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:44:00'),
('Kuda pacu memasuki gerbang start', 'Racehorses entering the starting gate', 'foto', 'assets/images/kuda-masuk-gerbang-start.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:43:00'),
('Tribun VIP Indonesia''s Horse Racing', 'Indonesia''s Horse Racing VIP stand', 'foto', 'assets/images/tribun-vip.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:42:00'),
('Saluran irigasi dan hamparan sawah', 'Irrigation canal and rice fields', 'foto', 'assets/images/sawah-saluran-irigasi.jpg', NULL, '2026-11-14 07:41:00'),
('Gerbang start dan tribun VIP', 'Starting gate and VIP stand', 'foto', 'assets/images/gerbang-start-tribun.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:40:00'),
('Panggung komentator', 'Commentators’ booth', 'foto', 'assets/images/panggung-komentator.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:39:00'),
('Tamu kehormatan di winner circle', 'Guests of honour at the winner circle', 'foto', 'assets/images/winner-circle-tamu.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:38:00'),
('Jalan desa berlatar gunung', 'A village road with a mountain view', 'foto', 'assets/images/jalan-desa-gunung.jpg', NULL, '2026-11-14 07:37:00'),
('Joki melaju di dekat menara pantau', 'A jockey racing near the watchtower', 'foto', 'assets/images/joki-dekat-menara.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:36:00'),
('Foto bersama juara Piala Japfa', 'Group photo with the Japfa Cup winners', 'foto', 'assets/images/penyerahan-piala.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:35:00'),
('Gerbang start 12 jalur', 'The 12-stall starting gate', 'foto', 'assets/images/gerbang-start-jauh.jpg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:34:00'),
('Persawahan Desa Tegalwaton', 'Tegalwaton rice fields', 'foto', 'assets/images/sawah-tegalwaton.jpg', NULL, '2026-11-14 07:33:00'),
('Poster Piala Raja Mangkunegaran & Triple Crown', 'Mangkunegaran King’s Cup & Triple Crown poster', 'foto', 'assets/images/poster-derby.jpeg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:32:00'),
('Lintasan Pacuan Kuda Tegalwaton', 'Tegalwaton racetrack', 'foto', 'assets/images/hero-pacuan.jpeg', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:31:00'),
('Start lomba dari gerbang start', 'Race start from the gate', 'video', 'assets/videos/start-gerbang.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:30:00'),
('Persaingan ketat di depan tribun VIP', 'Close racing in front of the VIP stand', 'video', 'assets/videos/persaingan-tribun-vip.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:29:00'),
('Kuda pacu melintas di depan winner circle', 'Racehorses passing the winner circle', 'video', 'assets/videos/melintas-winner-circle.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:28:00'),
('Sorak penonton saat kuda melintas', 'Crowd cheering as the horses pass', 'video', 'assets/videos/sorak-penonton.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:27:00'),
('Kuda pacu menuju garis finish', 'Racehorses heading to the finish line', 'video', 'assets/videos/menuju-finish.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:26:00'),
('Detik-detik menuju garis finish (lengkap)', 'The final seconds to the finish (full)', 'video', 'assets/videos/menuju-finish-lengkap.mp4', (SELECT id FROM wisata WHERE slug = 'pacuan-kuda-tegalwaton'), '2026-11-14 07:25:00');
