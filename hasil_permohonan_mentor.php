<?php
require_once __DIR__ . '/koneksi.php';

$ok  = $_GET['ok'] ?? '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_mentor') {
    $id          = intval($_POST['id'] ?? 0);
    $nama_mentor = trim($_POST['nama_mentor'] ?? '');
    $status      = $_POST['status_mentor'] ?? 'Menunggu';

    if ($id <= 0 || !in_array($status, ['Menunggu', 'Dijadwalkan', 'Selesai'])) {
        $err = "Data pembaruan permohonan mentor tidak valid.";
    } else {
        $mentor_val = ($nama_mentor !== '') ? $nama_mentor : '-';
        $stmt = mysqli_prepare($conn, "UPDATE permintaan_mentor SET nama_mentor = ?, status_mentor = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $mentor_val, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: hasil_permohonan_mentor.php?ok=" . urlencode("Hasil permohonan mentor berhasil diperbarui."));
            exit;
        } else {
            $err = "Gagal menyimpan pembaruan ke database.";
        }
    }
}

$filter_status = $_GET['status'] ?? '';
$sql = "SELECT * FROM permintaan_mentor";
if (in_array($filter_status, ['Menunggu', 'Dijadwalkan', 'Selesai'])) {
    $esc = mysqli_real_escape_string($conn, $filter_status);
    $sql .= " WHERE status_mentor = '$esc'";
}
$sql .= " ORDER BY id DESC";
$q_mentor = mysqli_query($conn, $sql);
$total_tampil = mysqli_num_rows($q_mentor);

$cnt_semua  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM permintaan_mentor"))['c'] ?? 0;
$cnt_tunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM permintaan_mentor WHERE status_mentor='Menunggu'"))['c'] ?? 0;
$cnt_jadwal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM permintaan_mentor WHERE status_mentor='Dijadwalkan'"))['c'] ?? 0;
$cnt_selesai= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM permintaan_mentor WHERE status_mentor='Selesai'"))['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Permohonan Mentor – PT.KOMPRES</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
    <ul class="nav-links">
        <li><a href="form_mentor.php">Form Mentor</a></li>
        <li><a href="hasil_keikutsertaan.php">Hasil Keikutsertaan</a></li>
        <li><a href="hasil_finalist.php">Hasil Finalist</a></li>
        <li><a href="hasil_pemenang.php">Hasil Pemenang</a></li>
        <li><a href="hasil_permohonan_mentor.php">Hasil Permohonan Mentor</a></li>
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

<main class="section" style="max-width:1160px; margin:0 auto;">
    <span class="pill" style="margin-bottom:0.5rem;">Pendampingan Lomba • PT.KOMPRES</span>
    <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Hasil Permohonan Mentor</h1>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1.4rem;">
        Rekapitulasi permohonan mentor yang masuk beserta mentor yang ditugaskan dan status pendampingannya.
    </p>

    <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

    <div class="stat-row">
        <div class="stat-box"><small>Total Permohonan</small><h3 style="color:var(--yellow);"><?= (int)$cnt_semua ?></h3></div>
        <div class="stat-box"><small>Menunggu</small><h3><?= (int)$cnt_tunggu ?></h3></div>
        <div class="stat-box"><small>Dijadwalkan</small><h3 style="color:var(--yellow);"><?= (int)$cnt_jadwal ?></h3></div>
        <div class="stat-box"><small>Selesai</small><h3 style="color:#86EFAC;"><?= (int)$cnt_selesai ?></h3></div>
    </div>

    <div class="card" style="margin-bottom:1.2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.8rem;">
        <form method="GET" style="display:flex; gap:0.6rem; align-items:center; flex-wrap:wrap;">
            <label style="font-size:0.86rem; color:var(--yellow); font-weight:600;">Filter Status:</label>
            <select name="status" class="form-control" style="width:170px; padding:0.45rem 0.75rem;">
                <option value="">Semua Status</option>
                <option value="Menunggu" <?= $filter_status==='Menunggu'?'selected':'' ?>>Menunggu</option>
                <option value="Dijadwalkan" <?= $filter_status==='Dijadwalkan'?'selected':'' ?>>Dijadwalkan</option>
                <option value="Selesai" <?= $filter_status==='Selesai'?'selected':'' ?>>Selesai</option>
            </select>
            <button type="submit" class="btn btn-yellow btn-sm">Terapkan</button>
            <?php if ($filter_status !== ''): ?>
                <a href="hasil_permohonan_mentor.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
        <a href="form_mentor.php" class="btn btn-yellow btn-sm">+ Ajukan Permintaan Mentor</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Pemohon & Dept</th>
                    <th>Nama Lomba</th>
                    <th>Bidang Mentor</th>
                    <th>Catatan</th>
                    <th>Mentor Ditugaskan</th>
                    <th>Status</th>
                    <th>Update Hasil</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_tampil > 0): $no = 1; ?>
                    <?php while ($m = mysqli_fetch_assoc($q_mentor)):
                        $badge_cls = $m['status_mentor'] === 'Selesai' ? 'pill-hijau' : ($m['status_mentor'] === 'Dijadwalkan' ? 'pill-kuning' : 'pill');
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <strong><?= e($m['nama_pengurus']) ?></strong><br>
                                <small style="color:var(--text-muted);"><?= e($m['departemen']) ?></small>
                            </td>
                            <td><strong><?= e($m['nama_lomba']) ?></strong></td>
                            <td><?= e($m['bidang_mentor']) ?></td>
                            <td><?= e($m['catatan'] ?: '-') ?></td>
                            <td><?= e($m['nama_mentor'] ?: '-') ?></td>
                            <td><span class="pill <?= $badge_cls ?>"><?= e($m['status_mentor']) ?></span></td>
                            <td>
                                <form method="POST" style="display:flex; gap:5px; flex-wrap:wrap; min-width:250px;">
                                    <input type="hidden" name="aksi" value="update_mentor">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <input type="text" name="nama_mentor" value="<?= e($m['nama_mentor'] === '-' ? '' : $m['nama_mentor']) ?>" placeholder="Nama mentor" class="form-control" style="width:125px; padding:4px 8px; font-size:0.82rem;">
                                    <select name="status_mentor" class="form-control" style="width:115px; padding:4px 8px; font-size:0.82rem;">
                                        <option value="Menunggu" <?= $m['status_mentor']==='Menunggu'?'selected':'' ?>>Menunggu</option>
                                        <option value="Dijadwalkan" <?= $m['status_mentor']==='Dijadwalkan'?'selected':'' ?>>Dijadwalkan</option>
                                        <option value="Selesai" <?= $m['status_mentor']==='Selesai'?'selected':'' ?>>Selesai</option>
                                    </select>
                                    <button type="submit" class="btn btn-yellow btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center; color:var(--text-muted);">Belum ada data permohonan mentor.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>