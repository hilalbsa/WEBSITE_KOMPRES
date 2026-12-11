<?php
require_once __DIR__ . '/koneksi.php';

$q_ikut = mysqli_query($conn, "SELECT * FROM laporan_lomba_pengurus WHERE jenis_laporan = 'keikutsertaan' ORDER BY id DESC");
$total_ikut = mysqli_num_rows($q_ikut);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Keikutsertaan Lomba Pengurus – PT.KOMPRES</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
    <ul class="nav-links">
        <li><a href="hasil_keikutsertaan.php">Hasil Keikutsertaan</a></li>
        <li><a href="hasil_finalist.php">Hasil Finalist</a></li>
        <li><a href="hasil_pemenang.php">Hasil Pemenang</a></li>
        <li><a href="raport_pengurus.php">Raport Pengurus</a></li>
    </ul>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php $dash = (($_SESSION['role'] ?? '') === 'staff_kompres') ? 'dashboard_staff.php' : 'dashboard_pengurus.php'; ?>
            <a href="<?= e($dash) ?>" class="btn btn-yellow btn-sm">Dashboard</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-yellow btn-sm">Login</a>
        <?php endif; ?>
    </div>
</nav>

<main class="section" style="max-width:1080px; margin:0 auto;">
    <span class="pill" style="margin-bottom:0.5rem;">Rekap Staff KOMPres • PT.KOMPRES</span>
    <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Hasil Keikutsertaan Lomba Pengurus</h1>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">
        Seluruh data keikutsertaan lomba yang diinput pengurus tersinkronisasi langsung ke rampungan raport pengurus.
    </p>

    <div class="stat-row" style="max-width:340px;">
        <div class="stat-box">
            <small>Total Keikutsertaan Tercatat</small>
            <h3 style="color:var(--yellow);"><?= (int)$total_ikut ?></h3>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pengurus</th>
                    <th>Departemen</th>
                    <th>Nama Lomba yang Diikuti</th>
                    <th>Karya / Bukti</th>
                    <th>Tanggal Kirim</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_ikut > 0): $no = 1; ?>
                    <?php while ($row = mysqli_fetch_assoc($q_ikut)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= e($row['nama_pengurus']) ?></strong></td>
                            <td><?= e($row['departemen']) ?></td>
                            <td><?= e($row['nama_lomba']) ?></td>
                            <td>
                                <?php if (!empty($row['file_karya'])): ?>
                                    <a href="uploads/<?= e($row['file_karya']) ?>" target="_blank" class="btn btn-yellow btn-sm">Unduh Karya</a>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Belum ada laporan keikutsertaan lomba pengurus.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>