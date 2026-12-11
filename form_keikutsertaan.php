<?php
require_once __DIR__ . '/koneksi.php';

$uid  = $_SESSION['user_id'] ?? 2;
$nama_default = $_SESSION['nama'] ?? '';
$dept_default = $_SESSION['departemen'] ?? '';
$ok   = $_GET['ok'] ?? '';
$err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis  = 'keikutsertaan';
    $nama   = trim($_POST['nama'] ?? '');
    $dept   = trim($_POST['departemen'] ?? '');
    $lomba  = trim($_POST['nama_lomba'] ?? '');

    if ($nama === '' || $dept === '' || $lomba === '') {
        $err = "Nama, departemen, dan nama lomba yang diikuti wajib diisi.";
    } else {
        $up = upload_file('karya', 'keikutsertaan');
        if ($up['status'] === 'error') {
            $err = $up['message'];
        } else {
            $file = $up['filename'];
            $stmt = mysqli_prepare($conn, "INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssss", $uid, $jenis, $nama, $dept, $lomba, $file);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: form_keikutsertaan.php?ok=" . urlencode("Data keikutsertaan lomba berhasil disimpan."));
                exit;
            } else {
                $err = "Gagal menyimpan data ke database.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Keikutsertaan Lomba – PT.KOMPRES</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
    <ul class="nav-links">
        <li><a href="form_keikutsertaan.php">Keikutsertaan Lomba</a></li>
        <li><a href="form_finalist.php">Finalist Lomba</a></li>
        <li><a href="form_pemenang.php">Pemenang Lomba</a></li>
        <li><a href="form_mentor.php">Permintaan Mentor</a></li>
    </ul>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php $dash = ($_SESSION['role'] === 'staff_kompres') ? 'dashboard_staff.php' : 'dashboard_pengurus.php'; ?>
            <a href="<?= e($dash) ?>" class="btn btn-yellow btn-sm">Dashboard</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-yellow btn-sm">Login</a>
        <?php endif; ?>
    </div>
</nav>

<main class="section" style="max-width:780px; margin:0 auto;">
    <span class="pill" style="margin-bottom:0.5rem;">Form Mandiri • PT.KOMPRES</span>
    <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Keikutsertaan Lomba</h1>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">Catat keikutsertaan lomba beserta unggahan karya atau bukti pendaftaran.</p>

    <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="nama" class="form-control" value="<?= e($_POST['nama'] ?? $nama_default) ?>" placeholder="Nama lengkap / tim" required>
                </div>
                <div class="form-group">
                    <label>Departemen</label>
                    <input type="text" name="departemen" class="form-control" value="<?= e($_POST['departemen'] ?? $dept_default) ?>" placeholder="Contoh: KOMPres / Kaderisasi" required>
                </div>
            </div>

            <div class="form-group">
                <label>Nama Lomba yang Diikuti</label>
                <input type="text" name="nama_lomba" class="form-control" value="<?= e($_POST['nama_lomba'] ?? '') ?>" placeholder="Contoh: GEMASTIK XIX / KBMK 2026 / Lomba Esai" required>
            </div>

            <div class="form-group">
                <label>Upload Karya (PDF, DOC/DOCX, PPT/PPTX, ZIP, JPG/PNG – maks 8MB)</label>
                <input type="file" name="karya" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-yellow">Kirim Keikutsertaan Lomba</button>
        </form>
    </div>
</main>

</body>
</html>