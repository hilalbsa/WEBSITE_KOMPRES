<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_kompres";

$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Koneksi MySQL gagal: " . mysqli_connect_error());
}

mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($conn, $db);

// Buat tabel otomatis jika belum ada di database
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    departemen VARCHAR(100) NOT NULL DEFAULT 'KOMPres',
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('pengurus', 'staff_kompres') NOT NULL DEFAULT 'pengurus',
    raport_manual ENUM('Otomatis', 'Merah', 'Kuning', 'Hijau') NOT NULL DEFAULT 'Otomatis',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Pastikan kolom role dan raport_manual tersedia jika tabel users sudah ada sebelumnya
$cek_role = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");
if ($cek_role && mysqli_num_rows($cek_role) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN role ENUM('pengurus', 'staff_kompres') NOT NULL DEFAULT 'pengurus'");
}
$cek_raport = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'raport_manual'");
if ($cek_raport && mysqli_num_rows($cek_raport) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN raport_manual ENUM('Otomatis', 'Merah', 'Kuning', 'Hijau') NOT NULL DEFAULT 'Otomatis'");
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS konten_landing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori ENUM('info_lomba', 'beasiswa', 'lomba_dikti', 'brandingan') NOT NULL,
    judul VARCHAR(180) NOT NULL,
    penyelenggara VARCHAR(140) NOT NULL DEFAULT '-',
    deskripsi TEXT NOT NULL,
    deadline DATE NULL DEFAULT NULL,
    tautan VARCHAR(255) NULL DEFAULT NULL,
    gambar VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS anggota_kompres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    jabatan VARCHAR(120) NOT NULL,
    periode VARCHAR(40) NOT NULL DEFAULT '2026/2027',
    prodi VARCHAR(120) NOT NULL,
    foto VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS juara_bulanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_juara VARCHAR(140) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    peringkat VARCHAR(80) NOT NULL,
    bulan_tahun VARCHAR(50) NOT NULL,
    foto VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS laporan_lomba_pengurus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jenis_laporan ENUM('keikutsertaan', 'finalist', 'pemenang') NOT NULL,
    nama_pengurus VARCHAR(120) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    file_karya VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS permintaan_mentor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nama_pengurus VARCHAR(120) NOT NULL,
    departemen VARCHAR(100) NOT NULL,
    nama_lomba VARCHAR(180) NOT NULL,
    bidang_mentor VARCHAR(120) NOT NULL,
    catatan TEXT NULL,
    status_mentor ENUM('Menunggu', 'Dijadwalkan', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    nama_mentor VARCHAR(120) NOT NULL DEFAULT '-',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Isi akun awal jika tabel users masih kosong
$cek_isi = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
if ($cek_isi && ($row_isi = mysqli_fetch_assoc($cek_isi)) && (int)$row_isi['c'] === 0) {
    mysqli_query($conn, "INSERT INTO users (id, nama, departemen, email, password, role, raport_manual) VALUES
    (1, 'Staff KOMPres PERISAI UMI', 'KOMPres', 'staffkompres@gmail.com', 'staff123', 'staff_kompres', 'Otomatis'),
    (2, 'Muhamad Hilal S. Ahmad', 'KOMPres', 'pengurusperisaiumi@gmail.com', 'pengurus123', 'pengurus', 'Otomatis')");
}

function e($str) {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function upload_file($field, $prefix = 'file') {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => 'empty', 'filename' => null];
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return ['status' => 'error', 'message' => 'Gagal mengunggah berkas.'];
    }
    if ($_FILES[$field]['size'] > 8 * 1024 * 1024) {
        return ['status' => 'error', 'message' => 'Ukuran file maksimal 8 MB.'];
    }
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed)) {
        return ['status' => 'error', 'message' => 'Format file tidak didukung.'];
    }
    $dir = __DIR__ . '/uploads/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name)) {
        return ['status' => 'ok', 'filename' => $name];
    }
    return ['status' => 'error', 'message' => 'Gagal menyimpan file ke folder uploads.'];
}

function hitung_raport_pengurus($conn, $user_id, $manual = 'Otomatis') {
    $user_id = (int)$user_id;
    $r1 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM laporan_lomba_pengurus WHERE user_id=$user_id AND jenis_laporan='keikutsertaan'");
    $r2 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM laporan_lomba_pengurus WHERE user_id=$user_id AND jenis_laporan='finalist'");
    $r3 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM laporan_lomba_pengurus WHERE user_id=$user_id AND jenis_laporan='pemenang'");

    $q_ikut = ($r1 && ($d1 = mysqli_fetch_assoc($r1))) ? (int)$d1['c'] : 0;
    $q_fin  = ($r2 && ($d2 = mysqli_fetch_assoc($r2))) ? (int)$d2['c'] : 0;
    $q_win  = ($r3 && ($d3 = mysqli_fetch_assoc($r3))) ? (int)$d3['c'] : 0;

    if (in_array($manual, ['Merah', 'Kuning', 'Hijau'])) {
        $status = $manual;
    } elseif ($q_win > 0 || $q_fin > 0) {
        $status = 'Hijau';
    } elseif ($q_ikut > 0) {
        $status = 'Kuning';
    } else {
        $status = 'Merah';
    }

    return [
        'ikut'    => $q_ikut,
        'finalis' => $q_fin,
        'menang'  => $q_win,
        'status'  => $status
    ];
}