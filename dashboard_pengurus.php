<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'pengurus') {
    header("Location: login.php");
    exit;
}

$uid  = (int)$_SESSION['user_id'];
$nama = $_SESSION['nama'] ?? 'Pengurus';
$dept = $_SESSION['departemen'] ?? 'Pengurus';
$tab  = $_GET['tab'] ?? 'dashboard';
$ok   = $_GET['ok'] ?? '';
$err  = '';

$cek_prn_col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'prn'");
if ($cek_prn_col && mysqli_num_rows($cek_prn_col) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN prn VARCHAR(30) NULL UNIQUE AFTER nama");
}
$cek_nim_col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'nim'");
if ($cek_nim_col && mysqli_num_rows($cek_nim_col) === 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN nim VARCHAR(30) NULL AFTER prn");
}

$profil_user = [
    'id'            => $uid,
    'nama'          => $nama,
    'prn'           => $_SESSION['prn'] ?? '-',
    'nim'           => '-',
    'departemen'    => $dept,
    'email'         => $_SESSION['email'] ?? '-',
    'password'      => 'pengurus123',
    'raport_manual' => 'Otomatis',
];

$q_prof = mysqli_query($conn, "SELECT * FROM users WHERE id = $uid LIMIT 1");
if ($q_prof && ($row_prof = mysqli_fetch_assoc($q_prof))) {
    $profil_user = array_merge($profil_user, $row_prof);
    $nama = $profil_user['nama'];
    $dept = $profil_user['departemen'];
    $_SESSION['nama']       = $nama;
    $_SESSION['departemen'] = $dept;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_profil') {
    $dept_baru = trim($_POST['departemen'] ?? '');
    $pass_baru = trim($_POST['password_baru'] ?? '');
    $pass_konf = trim($_POST['password_konfirmasi'] ?? '');

    if ($dept_baru === '') {
        $err = "Departemen tidak boleh kosong.";
    } elseif ($pass_baru !== '' && $pass_baru !== $pass_konf) {
        $err = "Konfirmasi password baru tidak cocok.";
    } elseif ($pass_baru !== '' && strlen($pass_baru) < 6) {
        $err = "Password baru minimal 6 karakter.";
    } else {
        if ($pass_baru !== '') {
            $stmt_up = mysqli_prepare($conn, "UPDATE users SET departemen = ?, password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_up, "ssi", $dept_baru, $pass_baru, $uid);
        } else {
            $stmt_up = mysqli_prepare($conn, "UPDATE users SET departemen = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_up, "si", $dept_baru, $uid);
        }

        if (mysqli_stmt_execute($stmt_up)) {
            $_SESSION['departemen'] = $dept_baru;
            $pesan_ok = ($pass_baru !== '')
                ? "Departemen dan password profil berhasil diperbarui."
                : "Departemen profil berhasil diperbarui.";
            header("Location: dashboard_pengurus.php?tab=profil&ok=" . urlencode($pesan_ok));
            exit;
        } else {
            $err = "Gagal memperbarui profil.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_lomba_pengurus') {
    $jenis   = $_POST['jenis_laporan'] ?? 'keikutsertaan';
    $p_nama  = trim($_POST['nama_pengurus'] ?? '');
    $p_dept  = trim($_POST['departemen'] ?? '');
    $p_lomba = trim($_POST['nama_lomba'] ?? '');

    $up = upload_file('file_karya', $jenis);
    if ($up['status'] === 'error') {
        $err = $up['message'];
    } else {
        $file = $up['filename'];
        $stmt = mysqli_prepare($conn, "INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssss", $uid, $jenis, $p_nama, $p_dept, $p_lomba, $file);
        mysqli_stmt_execute($stmt);
        $target_tab = ($jenis === 'finalist') ? 'finalis' : (($jenis === 'pemenang') ? 'pemenang' : 'ikut');
        header("Location: dashboard_pengurus.php?tab=$target_tab&ok=" . urlencode("Data berhasil dikirim ke Staff KOMPres."));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'minta_mentor') {
    $m_nama   = trim($_POST['nama_pengurus'] ?? '');
    $m_dept   = trim($_POST['departemen'] ?? '');
    $m_lomba  = trim($_POST['nama_lomba'] ?? '');
    $m_bidang = trim($_POST['bidang_mentor'] ?? '');
    $m_cat    = trim($_POST['catatan'] ?? '');

    $stmt = mysqli_prepare($conn, "INSERT INTO permintaan_mentor (user_id, nama_pengurus, departemen, nama_lomba, bidang_mentor, catatan) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss", $uid, $m_nama, $m_dept, $m_lomba, $m_bidang, $m_cat);
    mysqli_stmt_execute($stmt);
    header("Location: dashboard_pengurus.php?tab=mentor&ok=" . urlencode("Permintaan mentor berhasil diajukan."));
    exit;
}

$cnt_merah = 0; $cnt_kuning = 0; $cnt_hijau = 0;
$q_all_p = mysqli_query($conn, "SELECT id, raport_manual FROM users WHERE role='pengurus'");
if ($q_all_p) {
    while ($up_row = mysqli_fetch_assoc($q_all_p)) {
        $r_info = hitung_raport_pengurus($conn, $up_row['id'], $up_row['raport_manual']);
        if ($r_info['status'] === 'Merah') $cnt_merah++;
        elseif ($r_info['status'] === 'Kuning') $cnt_kuning++;
        else $cnt_hijau++;
    }
}

$raport_saya = hitung_raport_pengurus($conn, $uid, $profil_user['raport_manual']);
$inisial_prof = strtoupper(substr(trim($nama), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengurus – PT.KOMPRES</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<div class="dash-wrap">
    <aside class="sidebar">
        <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
        <p style="font-size:0.78rem; color:var(--text-muted); margin-top:2px;">Panel Pengurus</p>

        <ul class="sidebar-menu">
            <li><a href="?tab=dashboard" class="<?= $tab==='dashboard'?'active':'' ?>">Dashboard Monev</a></li>
            <li><a href="?tab=profil" class="<?= $tab==='profil'?'active':'' ?>">Profil Pengurus</a></li>
            <li><a href="?tab=ikut" class="<?= $tab==='ikut'?'active':'' ?>">Keikutsertaan Lomba</a></li>
            <li><a href="?tab=finalis" class="<?= $tab==='finalis'?'active':'' ?>">Finalist Lomba</a></li>
            <li><a href="?tab=pemenang" class="<?= $tab==='pemenang'?'active':'' ?>">Pemenang Lomba</a></li>
            <li><a href="?tab=mentor" class="<?= $tab==='mentor'?'active':'' ?>">Permintaan Mentor</a></li>
            <li style="margin-top:0.8rem;"><a href="index.php">Lihat Landing Page</a></li>
            <li><a href="logout.php" style="color:#FCA5A5;">Keluar</a></li>
        </ul>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <strong><?= e($nama) ?> <span style="color:var(--text-muted); font-weight:400;">(<?= e($dept) ?>)</span></strong>
            <span class="pill pill-<?= strtolower($raport_saya['status']) ?>">Raport Anda: <?= e($raport_saya['status']) ?></span>
        </header>

        <div class="body-pad">
            <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

            <?php if ($tab === 'profil'): ?>
                <h2 style="margin-bottom:0.3rem;">Profil Pengurus</h2>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">Informasi akun pengurus, status raport kompetisi, serta pengaturan departemen dan password.</p>

                <div class="form-grid" style="align-items:start;">
                    <div class="card">
                        <div style="display:flex; align-items:center; gap:1rem; margin-bottom:1.2rem;">
                            <div class="avatar-circle" style="margin:0; flex-shrink:0;"><?= e($inisial_prof) ?></div>
                            <div>
                                <h3 style="color:var(--yellow);"><?= e($profil_user['nama']) ?></h3>
                                <span class="pill" style="margin-top:0.25rem;">PRN: <?= e($profil_user['prn'] ?: '-') ?></span>
                                <span class="pill pill-<?= strtolower($raport_saya['status']) ?>" style="margin-top:0.25rem;">Raport: <?= e($raport_saya['status']) ?></span>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table>
                                <tbody>
                                    <tr><th style="width:140px;">Nama Lengkap</th><td><?= e($profil_user['nama']) ?></td></tr>
                                    <tr><th>PRN</th><td><?= e($profil_user['prn'] ?: '-') ?></td></tr>
                                    <tr><th>NIM</th><td><?= e($profil_user['nim'] ?: '-') ?></td></tr>
                                    <tr><th>Departemen</th><td><strong><?= e($profil_user['departemen']) ?></strong></td></tr>
                                    <tr><th>Email Akun</th><td><?= e($profil_user['email']) ?></td></tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="stat-row" style="margin-top:1.1rem; margin-bottom:0;">
                            <div class="stat-box"><small>Keikutsertaan</small><h3><?= $raport_saya['ikut'] ?></h3></div>
                            <div class="stat-box"><small>Finalist</small><h3><?= $raport_saya['finalis'] ?></h3></div>
                            <div class="stat-box"><small>Pemenang</small><h3><?= $raport_saya['menang'] ?></h3></div>
                        </div>
                    </div>

                    <div class="card">
                        <h3 style="color:var(--yellow); margin-bottom:0.8rem;">Perbarui Departemen & Password</h3>
                        <form method="POST">
                            <input type="hidden" name="aksi" value="update_profil">

                            <div class="form-group">
                                <label>Departemen</label>
                                <input type="text" name="departemen" class="form-control" value="<?= e($profil_user['departemen']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Password Baru (Kosongkan jika tidak diganti)</label>
                                <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter...">
                            </div>

                            <div class="form-group">
                                <label>Konfirmasi Password Baru</label>
                                <input type="password" name="password_konfirmasi" class="form-control" placeholder="Ulangi password baru...">
                            </div>

                            <button type="submit" class="btn btn-yellow">Simpan Perubahan Profil</button>
                        </form>
                    </div>
                </div>

            <?php elseif ($tab === 'dashboard'): ?>
                <h2 style="margin-bottom:0.3rem;">Statistik Monev Raport Pengurus</h2>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">Rekapitulasi status keaktifan kompetisi seluruh pengurus berdasarkan keikutsertaan, finalis, dan pemenang lomba.</p>

                <div class="stat-row">
                    <div class="stat-box" style="border-left:5px solid var(--red);">
                        <span class="pill pill-merah">Raport Merah</span>
                        <h3 style="color:#FCA5A5;"><?= $cnt_merah ?> Pengurus</h3>
                        <small style="color:var(--text-muted);">Belum ada laporan keikutsertaan lomba</small>
                    </div>
                    <div class="stat-box" style="border-left:5px solid var(--yellow);">
                        <span class="pill pill-kuning">Raport Kuning</span>
                        <h3 style="color:var(--yellow);"><?= $cnt_kuning ?> Pengurus</h3>
                        <small style="color:var(--text-muted);">Sudah mengikuti lomba (proses kompetisi)</small>
                    </div>
                    <div class="stat-box" style="border-left:5px solid var(--green);">
                        <span class="pill pill-hijau">Raport Hijau</span>
                        <h3 style="color:#86EFAC;"><?= $cnt_hijau ?> Pengurus</h3>
                        <small style="color:var(--text-muted);">Lolos finalis atau meraih juara lomba</small>
                    </div>
                </div>

                <div class="card">
                    <h3 style="color:var(--yellow); margin-bottom:0.8rem;">Ringkasan Aktivitas Lomba Anda</h3>
                    <div class="stat-row" style="margin-bottom:0;">
                        <div class="stat-box"><small>Total Keikutsertaan</small><h3><?= $raport_saya['ikut'] ?></h3></div>
                        <div class="stat-box"><small>Total Finalist</small><h3><?= $raport_saya['finalis'] ?></h3></div>
                        <div class="stat-box"><small>Total Pemenang</small><h3><?= $raport_saya['menang'] ?></h3></div>
                    </div>
                </div>

            <?php elseif (in_array($tab, ['ikut', 'finalis', 'pemenang'])):
                $map_jenis = [
                    'ikut'     => ['kode' => 'keikutsertaan', 'judul' => 'Form Keikutsertaan Lomba'],
                    'finalis'  => ['kode' => 'finalist',      'judul' => 'Form Finalist Lomba'],
                    'pemenang' => ['kode' => 'pemenang',      'judul' => 'Form Pemenang Lomba'],
                ];
                $info_form = $map_jenis[$tab];
                $kode_db   = $info_form['kode'];
            ?>
                <div class="card" style="max-width:760px; margin-bottom:1.6rem;">
                    <h2 style="color:var(--yellow); margin-bottom:1rem;"><?= $info_form['judul'] ?></h2>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="simpan_lomba_pengurus">
                        <input type="hidden" name="jenis_laporan" value="<?= $kode_db ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama</label>
                                <input type="text" name="nama_pengurus" class="form-control" value="<?= e($nama) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Departemen</label>
                                <input type="text" name="departemen" class="form-control" value="<?= e($dept) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nama Lomba yang Diikuti</label>
                            <input type="text" name="nama_lomba" class="form-control" placeholder="Contoh: GEMASTIK XIX / PKM-KC / Lomba Esai Nasional" required>
                        </div>

                        <div class="form-group">
                            <label>Upload Karya / Bukti (PDF, DOCX, PPTX, ZIP, JPG/PNG – maks 8MB)</label>
                            <input type="file" name="file_karya" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-yellow">Kirim Laporan</button>
                    </form>
                </div>

                <h3 style="margin-bottom:0.8rem;">Riwayat Kiriman Anda (<?= $info_form['judul'] ?>)</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Nama</th><th>Departemen</th><th>Nama Lomba</th><th>Karya</th><th>Tanggal</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $qr = mysqli_query($conn, "SELECT * FROM laporan_lomba_pengurus WHERE user_id=$uid AND jenis_laporan='$kode_db' ORDER BY id DESC");
                            if ($qr): while ($row = mysqli_fetch_assoc($qr)):
                            ?>
                            <tr>
                                <td><?= e($row['nama_pengurus']) ?></td>
                                <td><?= e($row['departemen']) ?></td>
                                <td><strong><?= e($row['nama_lomba']) ?></strong></td>
                                <td><?= !empty($row['file_karya']) ? '<a href="uploads/'.e($row['file_karya']).'" target="_blank" style="color:var(--yellow);">Lihat Karya</a>' : '-' ?></td>
                                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'mentor'): ?>
                <div class="card" style="max-width:760px; margin-bottom:1.6rem;">
                    <h2 style="color:var(--yellow); margin-bottom:1rem;">Form Permintaan Mentor</h2>
                    <form method="POST">
                        <input type="hidden" name="aksi" value="minta_mentor">
                        <div class="form-grid">
                            <div class="form-group"><label>Nama Pengurus</label><input type="text" name="nama_pengurus" class="form-control" value="<?= e($nama) ?>" required></div>
                            <div class="form-group"><label>Departemen</label><input type="text" name="departemen" class="form-control" value="<?= e($dept) ?>" required></div>
                            <div class="form-group"><label>Nama Lomba</label><input type="text" name="nama_lomba" class="form-control" required></div>
                            <div class="form-group">
                                <label>Bidang Pendampingan</label>
                                <select name="bidang_mentor" class="form-control">
                                    <option value="KTI / Esai Ilmiah">KTI / Esai Ilmiah</option>
                                    <option value="PKM / Riset">PKM / Riset</option>
                                    <option value="Business Plan / Kewirausahaan">Business Plan / Kewirausahaan</option>
                                    <option value="Teknologi / IoT / Aplikasi">Teknologi / IoT / Aplikasi</option>
                                    <option value="Debat / Presentasi">Debat / Presentasi</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group"><label>Catatan Kebutuhan Pendampingan</label><textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Butuh review abstrak & metodologi sebelum deadline..."></textarea></div>
                        <button type="submit" class="btn btn-yellow">Ajukan Permintaan Mentor</button>
                    </form>
                </div>

                <h3 style="margin-bottom:0.8rem;">Status Permintaan Mentor Anda</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Nama Lomba</th><th>Bidang</th><th>Mentor Ditugaskan</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php
                            $qm = mysqli_query($conn, "SELECT * FROM permintaan_mentor WHERE user_id=$uid ORDER BY id DESC");
                            if ($qm): while ($m = mysqli_fetch_assoc($qm)):
                            ?>
                            <tr>
                                <td><strong><?= e($m['nama_lomba']) ?></strong></td>
                                <td><?= e($m['bidang_mentor']) ?></td>
                                <td><?= e($m['nama_mentor']) ?></td>
                                <td><span class="pill"><?= e($m['status_mentor']) ?></span></td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>