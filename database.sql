CREATE DATABASE IF NOT EXISTS db_kompres_hub
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_kompres_hub;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS permintaan_mentor;
DROP TABLE IF EXISTS laporan_lomba_pengurus;
DROP TABLE IF EXISTS juara_bulanan;
DROP TABLE IF EXISTS anggota_kompres;
DROP TABLE IF EXISTS konten_landing;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Pengguna (Pengurus dengan PRN & Staff KOMPres)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    prn VARCHAR(30) NULL UNIQUE,
    nim VARCHAR(30) NULL,
    departemen VARCHAR(100) NOT NULL DEFAULT 'Pengurus',
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('pengurus', 'staff_kompres') NOT NULL DEFAULT 'pengurus',
    raport_manual ENUM('Otomatis', 'Merah', 'Kuning', 'Hijau') NOT NULL DEFAULT 'Otomatis',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_prn (prn)
) ENGINE=InnoDB;

-- 2. Tabel Konten Landing Page (Info Lomba, Beasiswa, Lomba Dikti, Brandingan KOMPres)
CREATE TABLE konten_landing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori ENUM('info_lomba', 'beasiswa', 'lomba_dikti', 'brandingan') NOT NULL,
    judul VARCHAR(180) NOT NULL,
    penyelenggara VARCHAR(140) NOT NULL DEFAULT '-',
    deskripsi TEXT NOT NULL,
    deadline DATE NULL DEFAULT NULL,
    tautan VARCHAR(255) NULL DEFAULT NULL,
    gambar VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_konten_kategori (kategori),
    INDEX idx_konten_deadline (deadline)
) ENGINE=InnoDB;

-- 3. Tabel Daftar Anggota KOMPres pada Landing Page
CREATE TABLE anggota_kompres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    jabatan VARCHAR(120) NOT NULL,
    periode VARCHAR(40) NOT NULL DEFAULT '2026/2027',
    prodi VARCHAR(120) NOT NULL,
    foto VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Tabel Daftar Juara Bulan Ini pada Landing Page
CREATE TABLE juara_bulanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_juara VARCHAR(140) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    peringkat VARCHAR(80) NOT NULL,
    bulan_tahun VARCHAR(50) NOT NULL,
    foto VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Tabel Laporan Pengurus (Keikutsertaan, Finalist, Pemenang Lomba)
CREATE TABLE laporan_lomba_pengurus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jenis_laporan ENUM('keikutsertaan', 'finalist', 'pemenang') NOT NULL,
    nama_pengurus VARCHAR(120) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    file_karya VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_laporan_user (user_id),
    INDEX idx_laporan_jenis (jenis_laporan),
    CONSTRAINT fk_laporan_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Tabel Permintaan / Permohonan Mentor
CREATE TABLE permintaan_mentor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nama_pengurus VARCHAR(120) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    bidang_mentor VARCHAR(120) NOT NULL,
    catatan TEXT NULL,
    status_mentor ENUM('Menunggu', 'Dijadwalkan', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    nama_mentor VARCHAR(120) NOT NULL DEFAULT '-',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_mentor_user (user_id),
    INDEX idx_mentor_status (status_mentor),
    CONSTRAINT fk_mentor_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- DATA AWAL (SEED DATA)
-- ==========================================================

-- Akun Staff KOMPres
INSERT INTO users (nama, prn, nim, departemen, email, password, role, raport_manual) VALUES
('Staff KOMPres PERISAI UMI', 'STAFF001', NULL, 'KOMPres', 'staffkompres@gmail.com', 'staff123', 'staff_kompres', 'Otomatis');

-- Daftar Pengurus (password awal: pengurus123)
INSERT INTO users (nama, prn, nim, departemen, email, password, role, raport_manual) VALUES
('Muhammad Aidhil Aksan', 'PRN0250', '13020230308', 'Pengurus', 'prn0250@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muhammad Rafli', 'PRN0252', '13020230290', 'Pengurus', 'prn0252@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Asmalinda Azis', 'PRN0274', '06520240014', 'Pengurus', 'prn0274@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Surya Putra Jie', 'PRN0290', '08320240023', 'Pengurus', 'prn0290@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Wa Ode Aqilah', 'PRN0291', '14120240069', 'Pengurus', 'prn0291@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Nahwa Kaka Saputra Angga', 'PRN0255', '13020230187', 'Pengurus', 'prn0255@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Anaway Maryam Tenrisompa', 'PRN0272', '13020230105', 'Pengurus', 'prn0272@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muh. Fauzan Al Anshari', 'PRN0281', '13020240250', 'Pengurus', 'prn0281@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Mutia Salianti', 'PRN0254', '13020230223', 'Pengurus', 'prn0254@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Nabila Putri Lestari', 'PRN0286', '14120240053', 'Pengurus', 'prn0286@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Putri Ananda Sagita', 'PRN0288', '13020230126', 'Pengurus', 'prn0288@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Andi Yusliana', 'PRN0239', '15020230238', 'Pengurus', 'prn0239@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('A. Aisya Sulistina', 'PRN0235', '15020230196', 'Pengurus', 'prn0235@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Ainun Nurul Safitri', 'PRN0271', '14120240054', 'Pengurus', 'prn0271@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Fadil Angga Saputra', 'PRN0277', '06520240074', 'Pengurus', 'prn0277@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Faradilla Ramadania Iski Tha', 'PRN0243', '15020230204', 'Pengurus', 'prn0243@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Hilal S. Ahmad', 'PRN0284', '13020240267', 'KOMPres', 'prn0284@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muhammad Aidil', 'PRN0251', '05120230021', 'Pengurus', 'prn0251@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Nuratika', 'PRN0263', '15020230222', 'Pengurus', 'prn0263@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Sitti Lutfiah', 'PRN0269', '13020230255', 'Pengurus', 'prn0269@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Risha Dwi Pangestu', 'PRN0265', '14120230046', 'Pengurus', 'prn0265@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Achmad Ersyad', 'PRN0236', '13020230312', 'Pengurus', 'prn0236@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('La Ode Ahmad Dinajad', 'PRN0278', '13020240239', 'Pengurus', 'prn0278@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('La Ode Muh. Dhefan Kasyfill', 'PRN0279', '13020230232', 'Pengurus', 'prn0279@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muh Zulkifli Hasril', 'PRN0285', '13020240266', 'Pengurus', 'prn0285@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Siti Nur Azizah', 'PRN0289', '14120230094', 'Pengurus', 'prn0289@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muhammad Rifky Saputra S', 'PRN0253', '13020230193', 'Pengurus', 'prn0253@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('A. Nurul Fauziah Az-zahra', 'PRN0270', '13020240128', 'Pengurus', 'prn0270@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Leon Octa Pratama', 'PRN0280', '13020240269', 'Pengurus', 'prn0280@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muhammad Adrian', 'PRN0283', '13020240262', 'Pengurus', 'prn0283@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Nayla Ananda', 'PRN0258', '13020230112', 'Pengurus', 'prn0258@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Rizqi Ananda Jalil', 'PRN0267', '13020230244', 'Pengurus', 'prn0267@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Nur Eka Saputri', 'PRN0262', '14120230036', 'Pengurus', 'prn0262@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Anisha Az-Zahrah', 'PRN0240', '14120230029', 'Pengurus', 'prn0240@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Elsa Salsabila', 'PRN0276', '14120240063', 'Pengurus', 'prn0276@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis'),
('Muh. Ishak Syam', 'PRN0282', '08220230025', 'Pengurus', 'prn0282@perisaiumi.org', 'pengurus123', 'pengurus', 'Otomatis');[cite: 5]

-- Konten awal Landing Page
INSERT INTO konten_landing (kategori, judul, penyelenggara, deskripsi, deadline, tautan, gambar) VALUES
('info_lomba', 'Soedirman Esai Competition (SEC) 2026', 'Universitas Jenderal Soedirman', 'Kompetisi penulisan esai ilmiah tingkat nasional untuk mahasiswa aktif.', '2026-12-25', 'https://sec-unsoed.id', NULL),
('beasiswa', 'Djarum Beasiswa Plus 2026/2027', 'Djarum Foundation', 'Program beasiswa prestasi akademik dan pelatihan keterampilan kepemimpinan mahasiswa.', '2026-12-30', 'https://djarumbeasiswaplus.org', NULL),
('lomba_dikti', 'GEMASTIK XIX – Divisi Piranti Cerdas', 'Belmawa / Kemdiktisaintek', 'Kompetisi teknologi informasi dan komunikasi nasional tingkat perguruan tinggi.', '2026-12-28', 'https://gemastik.kemdikbud.go.id', NULL),
('brandingan', 'KOMPres Road to Nasional 2026', 'Departemen KOMPres UKM PERISAI UMI', 'Program pendampingan lomba, klinik penulisan karya tulis, dan inkubasi delegasi prestasi UKM PERISAI UMI.', NULL, 'login.php', NULL);

-- Anggota awal KOMPres
INSERT INTO anggota_kompres (nama, jabatan, periode, prodi, foto) VALUES
('Hilal S. Ahmad', 'Kepala Departemen KOMPres', '2026/2027', 'Teknik Informatika', NULL),
('Aisyah Putri Ramadhani', 'Sekretaris Departemen KOMPres', '2026/2027', 'Teknik Industri', NULL);

-- Juara bulan ini awal
INSERT INTO juara_bulanan (nama_juara, departemen, nama_lomba, peringkat, bulan_tahun, foto) VALUES
('Tim SMARTFROST UMI', 'KOMPres', 'GEMASTIK XIX – Piranti Cerdas', 'Finalis Nasional', 'Desember 2026', NULL),
('Tim Recovia UMI', 'KOMPres', 'KBMK 2026 – Perencanaan Bisnis', 'Juara 2 Nasional', 'Desember 2026', NULL);

-- Contoh data awal laporan lomba pengurus untuk menguji raport (Merah, Kuning, Hijau)
INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya)
SELECT id, 'keikutsertaan', nama, departemen, 'GEMASTIK XIX – Piranti Cerdas', NULL FROM users WHERE prn = 'PRN0284';

INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya)
SELECT id, 'finalist', nama, departemen, 'GEMASTIK XIX – Piranti Cerdas', NULL FROM users WHERE prn = 'PRN0284';

INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya)
SELECT id, 'pemenang', nama, departemen, 'KBMK 2026 – Perencanaan Bisnis', NULL FROM users WHERE prn = 'PRN0284';

INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya)
SELECT id, 'keikutsertaan', nama, departemen, 'Soedirman Esai Competition 2026', NULL FROM users WHERE prn = 'PRN0250';

-- Contoh data awal permohonan mentor
INSERT INTO permintaan_mentor (user_id, nama_pengurus, departemen, nama_lomba, bidang_mentor, catatan, status_mentor, nama_mentor)
SELECT id, nama, departemen, 'GEMASTIK XIX – Piranti Cerdas', 'Teknologi / IoT / Aplikasi', 'Review arsitektur sistem dan presentasi akhir.', 'Dijadwalkan', 'Pembina Teknis KOMPres' FROM users WHERE prn = 'PRN0284';

INSERT INTO permintaan_mentor (user_id, nama_pengurus, departemen, nama_lomba, bidang_mentor, catatan, status_mentor, nama_mentor)
SELECT id, nama, departemen, 'Soedirman Esai Competition 2026', 'KTI / Esai Ilmiah', 'Konsultasi struktur argumen dan daftar pustaka.', 'Menunggu', '-' FROM users WHERE prn = 'PRN0250';