<?php
require_once __DIR__ . '/koneksi.php';

$q_lomba     = mysqli_query($conn, "SELECT * FROM konten_landing WHERE kategori='info_lomba' ORDER BY id DESC");
$q_beasiswa  = mysqli_query($conn, "SELECT * FROM konten_landing WHERE kategori='beasiswa' ORDER BY id DESC");
$q_dikti     = mysqli_query($conn, "SELECT * FROM konten_landing WHERE kategori='lomba_dikti' ORDER BY id DESC");
$q_branding  = mysqli_query($conn, "SELECT * FROM konten_landing WHERE kategori='brandingan' ORDER BY id DESC");
$q_anggota   = mysqli_query($conn, "SELECT * FROM anggota_kompres ORDER BY id ASC");
$q_juara     = mysqli_query($conn, "SELECT * FROM juara_bulanan ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT.KOMPRES – UKM PERISAI UMI</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
    <ul class="nav-links">
        <li><a href="#info-lomba">Info Lomba</a></li>
        <li><a href="#beasiswa">Beasiswa</a></li>
        <li><a href="#lomba-dikti">Lomba Dikti</a></li>
        <li><a href="#brandingan">Brandingan KOMPres</a></li>
        <li><a href="#anggota-kompres">Anggota KOMPres</a></li>
        <li><a href="#juara-bulan-ini">Juara Bulan Ini</a></li>
    </ul>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php $dash = ($_SESSION['role'] === 'staff_kompres') ? 'dashboard_staff.php' : 'dashboard_pengurus.php'; ?>
            <a href="<?= $dash ?>" class="btn btn-yellow">Dashboard</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-yellow">Login</a>
        <?php endif; ?>
    </div>
</nav>

<header class="section" style="background: radial-gradient(circle at top right, rgba(250,204,21,0.18), transparent 45%), #090B0E; border-bottom:1px solid var(--border-yellow);">
    <div style="max-width:780px;">
        <span class="pill">PT.KOMPRES • UKM PERISAI Universitas Muslim Indonesia</span>
        <h1 style="font-size:2.4rem; line-height:1.2; margin:0.8rem 0;">Pusat Informasi Lomba, Beasiswa, Kompetisi Dikti, dan Prestasi Mahasiswa.</h1>
        <p style="color:var(--text-muted); margin-bottom:1.5rem;">Portal terpadu Departemen KOMPres untuk mempublikasikan peluang kompetisi serta memantau capaian prestasi pengurus UKM PERISAI UMI.</p>
        <div style="display:flex; gap:0.8rem; flex-wrap:wrap;">
            <a href="#info-lomba" class="btn btn-yellow">Jelajahi Info Lomba</a>
        </div>
    </div>
</header>

<section id="info-lomba" class="section">
    <div class="section-head">
        <span class="pill">Kompetisi Umum</span>
        <h2>Info Lomba</h2>
        <p>Informasi perlombaan terbaru yang diperbarui oleh Staff KOMPres.</p>
    </div>
    <div class="grid-3">
        <?php while ($r = mysqli_fetch_assoc($q_lomba)): ?>
            <div class="card">
                <span class="pill">Info Lomba</span>
                <h3 style="margin:0.7rem 0 0.25rem;"><?= e($r['judul']) ?></h3>
                <small style="color:var(--text-muted);"><?= e($r['penyelenggara']) ?></small>
                <p style="font-size:0.88rem; margin:0.7rem 0; color:var(--text-muted);"><?= e($r['deskripsi']) ?></p>
                <?php if (!empty($r['deadline'])): ?>
                    <p style="font-size:0.84rem; color:var(--yellow); margin-bottom:0.7rem;"><strong>Deadline:</strong> <?= date('d M Y', strtotime($r['deadline'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($r['tautan'])): ?>
                    <a href="<?= e($r['tautan']) ?>" target="_blank" class="btn btn-yellow btn-sm">Selengkapnya</a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<section id="beasiswa" class="section section-alt">
    <div class="section-head">
        <span class="pill">Beasiswa Mahasiswa</span>
        <h2>Informasi Beasiswa</h2>
        <p>Daftar program beasiswa aktif untuk mendukung studi dan prestasi mahasiswa.</p>
    </div>
    <div class="grid-3">
        <?php while ($r = mysqli_fetch_assoc($q_beasiswa)): ?>
            <div class="card">
                <span class="pill">Beasiswa</span>
                <h3 style="margin:0.7rem 0 0.25rem;"><?= e($r['judul']) ?></h3>
                <small style="color:var(--text-muted);"><?= e($r['penyelenggara']) ?></small>
                <p style="font-size:0.88rem; margin:0.7rem 0; color:var(--text-muted);"><?= e($r['deskripsi']) ?></p>
                <?php if (!empty($r['deadline'])): ?>
                    <p style="font-size:0.84rem; color:var(--yellow); margin-bottom:0.7rem;"><strong>Deadline:</strong> <?= date('d M Y', strtotime($r['deadline'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($r['tautan'])): ?>
                    <a href="<?= e($r['tautan']) ?>" target="_blank" class="btn btn-yellow btn-sm">Daftar Beasiswa</a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<section id="lomba-dikti" class="section">
    <div class="section-head">
        <span class="pill">Belmawa / Puspresnas</span>
        <h2>Lomba Dikti</h2>
        <p>Kompetisi resmi tingkat nasional di bawah naungan Kemdiktisaintek / Belmawa / Puspresnas.</p>
    </div>
    <div class="grid-3">
        <?php while ($r = mysqli_fetch_assoc($q_dikti)): ?>
            <div class="card">
                <span class="pill">Lomba Dikti</span>
                <h3 style="margin:0.7rem 0 0.25rem;"><?= e($r['judul']) ?></h3>
                <small style="color:var(--text-muted);"><?= e($r['penyelenggara']) ?></small>
                <p style="font-size:0.88rem; margin:0.7rem 0; color:var(--text-muted);"><?= e($r['deskripsi']) ?></p>
                <?php if (!empty($r['deadline'])): ?>
                    <p style="font-size:0.84rem; color:var(--yellow); margin-bottom:0.7rem;"><strong>Deadline:</strong> <?= date('d M Y', strtotime($r['deadline'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($r['tautan'])): ?>
                    <a href="<?= e($r['tautan']) ?>" target="_blank" class="btn btn-yellow btn-sm">Panduan & Info</a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<section id="brandingan" class="section section-alt">
    <div class="section-head">
        <span class="pill">Profil & Program</span>
        <h2>Brandingan KOMPres</h2>
        <p>Program kerja unggulan, kampanye prestasi, dan identitas Departemen KOMPres UKM PERISAI UMI.</p>
    </div>
    <div class="grid-3">
        <?php while ($r = mysqli_fetch_assoc($q_branding)): ?>
            <div class="card">
                <span class="pill">Brandingan KOMPres</span>
                <?php if (!empty($r['gambar']) && file_exists(__DIR__ . '/uploads/' . $r['gambar'])): ?>
                    <img src="uploads/<?= e($r['gambar']) ?>" alt="<?= e($r['judul']) ?>" style="width:100%; height:170px; object-fit:cover; border-radius:8px; margin-top:0.8rem;">
                <?php endif; ?>
                <h3 style="margin:0.8rem 0 0.4rem; color:var(--yellow);"><?= e($r['judul']) ?></h3>
                <p style="font-size:0.9rem; color:var(--text-muted);"><?= e($r['deskripsi']) ?></p>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<section id="anggota-kompres" class="section">
    <div class="section-head">
        <span class="pill">Struktur Departemen</span>
        <h2>Daftar Anggota KOMPres</h2>
        <p>Jajaran Kepala Departemen dan Staff KOMPres UKM PERISAI UMI.</p>
    </div>
    <div class="grid-3">
        <?php while ($a = mysqli_fetch_assoc($q_anggota)):
            $inisial = strtoupper(substr(trim($a['nama']), 0, 1));
            $ada_foto = (!empty($a['foto']) && file_exists(__DIR__ . '/uploads/' . $a['foto']));
        ?>
            <div class="card" style="text-align:center;">
                <span class="pill" style="margin-bottom:0.8rem;">Periode <?= e($a['periode']) ?></span>
                <?php if ($ada_foto): ?>
                    <img src="uploads/<?= e($a['foto']) ?>" alt="<?= e($a['nama']) ?>" class="avatar-circle">
                <?php else: ?>
                    <div class="avatar-circle"><?= e($inisial) ?></div>
                <?php endif; ?>
                <h3><?= e($a['nama']) ?></h3>
                <p style="color:var(--yellow); font-weight:700; font-size:0.88rem; margin:0.2rem 0;"><?= e($a['jabatan']) ?></p>
                <small style="color:var(--text-muted);"><?= e($a['prodi']) ?></small>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<section id="juara-bulan-ini" class="section section-alt">
    <div class="section-head">
        <span class="pill">Hall of Fame</span>
        <h2>Daftar Juara Bulan Ini</h2>
        <p>Apresiasi capaian prestasi terbaru keluarga besar UKM PERISAI UMI.</p>
    </div>
    <div class="grid-3">
        <?php while ($j = mysqli_fetch_assoc($q_juara)): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.7rem;">
                    <span class="pill"><?= e($j['peringkat']) ?></span>
                    <small style="color:var(--text-muted);"><?= e($j['bulan_tahun']) ?></small>
                </div>
                <h3 style="color:var(--yellow);"><?= e($j['nama_juara']) ?></h3>
                <p style="font-size:0.9rem; margin:0.3rem 0;"><strong><?= e($j['nama_lomba']) ?></strong></p>
                <small style="color:var(--text-muted);">Departemen: <?= e($j['departemen']) ?></small>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<footer style="padding:2rem 5%; text-align:center; color:var(--text-muted); font-size:0.86rem;">
    © <?= date('Y') ?> PT.KOMPRES – Departemen Kompetisi & Prestasi UKM PERISAI UMI.
</footer>

</body>
</html>