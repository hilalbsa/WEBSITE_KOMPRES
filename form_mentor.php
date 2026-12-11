<?php
require_once __DIR__ . '/koneksi.php';

$uid  = $_SESSION['user_id'] ?? 2;
$nama_default = $_SESSION['nama'] ?? '';
$dept_default = $_SESSION['departemen'] ?? '';
$ok   = $_GET['ok'] ?? '';
$err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama'] ?? '');
    $dept   = trim($_POST['departemen'] ?? '');
    $lomba  = trim($_POST['nama_lomba'] ?? '');
    $bidang = trim($_POST['bidang_mentor'] ?? 'KTI / Esai Ilmiah');
    $cat    = trim($_POST['catatan'] ?? '');

    if ($nama === '' || $dept === '' || $lomba === '') {
        $err = "Nama, departemen, dan nama lomba wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO permintaan_mentor (user_id, nama_pengurus, departemen, nama_lomba, bidang_mentor, catatan) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssss", $uid, $nama, $dept, $lomba, $bidang, $cat);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: form_mentor.php?ok=" . urlencode("Permintaan mentor berhasil dikirim."));
            exit;
        } else {
            $err = "Gagal mengajukan permintaan mentor.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Permintaan Mentor – PT.KOMPRES</title>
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
    <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Permintaan Mentor</h1>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">Ajukan kebutuhan pendampingan lomba agar dijadwalkan oleh Staff KOMPres.</p>

    <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

    <div class="card">
        <form method="POST">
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

            <div class="form-grid">
                <div class="form-group">
                    <label>Nama Lomba</label>
                    <input type="text" name="nama_lomba" class="form-control" value="<?= e($_POST['nama_lomba'] ?? '') ?>" placeholder="Nama lomba yang ingin didampingi" required>
                </div>
                <div class="form-group">
                    <label>Bidang Mentor</label>
                    <select name="bidang_mentor" class="form-control">
                        <option value="KTI / Esai Ilmiah">KTI / Esai Ilmiah</option>
                        <option value="PKM / Riset">PKM / Riset</option>
                        <option value="Business Plan / Kewirausahaan">Business Plan / Kewirausahaan</option>
                        <option value="Teknologi / IoT / Aplikasi">Teknologi / IoT / Aplikasi</option>
                        <option value="Debat / Presentasi">Debat / Presentasi</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Catatan Kebutuhan Pendampingan</label>
                <textarea name="catatan" class="form-control" rows="3" placeholder="Tuliskan detail topik, progres karya, atau jadwal yang diharapkan..."><?= e($_POST['catatan'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-yellow">Ajukan Permintaan Mentor</button>
        </form>
    </div>
</main>

</body>
</html>