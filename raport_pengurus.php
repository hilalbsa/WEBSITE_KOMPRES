<?php
require_once __DIR__ . '/koneksi.php';

$ok = $_GET['ok'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'set_raport') {
    $p_id  = intval($_POST['user_id'] ?? 0);
    $r_man = $_POST['raport_manual'] ?? 'Otomatis';
    if ($p_id > 0 && in_array($r_man, ['Otomatis', 'Merah', 'Kuning', 'Hijau'])) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET raport_manual = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $r_man, $p_id);
        mysqli_stmt_execute($stmt);
        header("Location: raport_pengurus.php?ok=" . urlencode("Status raport pengurus diperbarui."));
        exit;
    }
}

$baris_raport = [];
$cnt_m = 0; $cnt_k = 0; $cnt_h = 0;

$qp = mysqli_query($conn, "SELECT * FROM users WHERE role = 'pengurus' ORDER BY nama ASC");
while ($p = mysqli_fetch_assoc($qp)) {
    $rp = hitung_raport_pengurus($conn, $p['id'], $p['raport_manual']);
    if ($rp['status'] === 'Merah') $cnt_m++;
    elseif ($rp['status'] === 'Kuning') $cnt_k++;
    else $cnt_h++;

    $baris_raport[] = [
        'user'   => $p,
        'raport' => $rp,
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raport Pengurus – PT.KOMPRES</title>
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

<main class="section" style="max-width:1140px; margin:0 auto;">
    <span class="pill" style="margin-bottom:0.5rem;">Rampungan Otomatis • PT.KOMPRES</span>
    <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Raport Pengurus</h1>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">
        Rampungan langsung dari hasil keikutsertaan, finalist, dan pemenang lomba pengurus: <strong>Merah</strong> (0 keikutsertaan), <strong>Kuning</strong> (sudah ikut lomba), <strong>Hijau</strong> (finalis/juara).
    </p>

    <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>

    <div class="stat-row">
        <div class="stat-box" style="border-left:5px solid var(--red);">
            <span class="pill pill-merah">Raport Merah</span>
            <h3 style="color:#FCA5A5;"><?= $cnt_m ?> Pengurus</h3>
        </div>
        <div class="stat-box" style="border-left:5px solid var(--yellow);">
            <span class="pill pill-kuning">Raport Kuning</span>
            <h3 style="color:var(--yellow);"><?= $cnt_k ?> Pengurus</h3>
        </div>
        <div class="stat-box" style="border-left:5px solid var(--green);">
            <span class="pill pill-hijau">Raport Hijau</span>
            <h3 style="color:#86EFAC;"><?= $cnt_h ?> Pengurus</h3>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama Pengurus</th>
                    <th>Departemen</th>
                    <th>Keikutsertaan</th>
                    <th>Finalist</th>
                    <th>Pemenang</th>
                    <th>Status Raport</th>
                    <th>Atur Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($baris_raport as $item):
                    $p  = $item['user'];
                    $rp = $item['raport'];
                ?>
                    <tr>
                        <td><strong><?= e($p['nama']) ?></strong></td>
                        <td><?= e($p['departemen']) ?></td>
                        <td><a href="hasil_keikutsertaan.php" style="color:var(--yellow);"><?= $rp['ikut'] ?> Lomba</a></td>
                        <td><a href="hasil_finalist.php" style="color:var(--yellow);"><?= $rp['finalis'] ?> Lomba</a></td>
                        <td><a href="hasil_pemenang.php" style="color:var(--yellow);"><?= $rp['menang'] ?> Lomba</a></td>
                        <td><span class="pill pill-<?= strtolower($rp['status']) ?>"><?= e($rp['status']) ?></span></td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="aksi" value="set_raport">
                                <input type="hidden" name="user_id" value="<?= (int)$p['id'] ?>">
                                <select name="raport_manual" class="form-control" style="padding:4px 8px; width:125px;">
                                    <option value="Otomatis" <?= ($p['raport_manual'] ?? 'Otomatis') === 'Otomatis' ? 'selected' : '' ?>>Otomatis</option>
                                    <option value="Merah" <?= ($p['raport_manual'] ?? '') === 'Merah' ? 'selected' : '' ?>>Merah</option>
                                    <option value="Kuning" <?= ($p['raport_manual'] ?? '') === 'Kuning' ? 'selected' : '' ?>>Kuning</option>
                                    <option value="Hijau" <?= ($p['raport_manual'] ?? '') === 'Hijau' ? 'selected' : '' ?>>Hijau</option>
                                </select>
                                <button type="submit" class="btn btn-yellow btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>