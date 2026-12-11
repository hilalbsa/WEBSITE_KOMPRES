<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff_kompres') {
    header("Location: login.php");
    exit;
}

$uid  = (int)$_SESSION['user_id'];
$nama = $_SESSION['nama'] ?? 'Staff KOMPres';
$tab  = $_GET['tab'] ?? 'hasil_ikut';
$ok   = $_GET['ok'] ?? '';
$err  = $_GET['err'] ?? '';

$map_tab_jenis = [
    'hasil_ikut'     => ['kode' => 'keikutsertaan', 'judul' => 'Hasil Keikutsertaan Lomba'],
    'hasil_finalis'  => ['kode' => 'finalist',      'judul' => 'Hasil Finalist Lomba'],
    'hasil_pemenang' => ['kode' => 'pemenang',      'judul' => 'Hasil Pemenang Lomba'],
];

// 1. EKSPOR DATA KATEGORI KE EXCEL (.xls)
if (($_GET['ekspor_excel'] ?? '') !== '') {
    $jenis_ex = $_GET['ekspor_excel'];
    if (in_array($jenis_ex, ['keikutsertaan', 'finalist', 'pemenang'], true)) {
        $filename = 'rekap_' . $jenis_ex . '_' . date('Y-m-d') . '.xls';
        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo "\xEF\xBB\xBF<table border='1'><thead><tr>
                <th>No</th><th>Jenis Laporan</th><th>Nama Pengurus</th><th>Departemen</th><th>Nama Lomba</th><th>File Karya</th><th>Tanggal Kirim</th>
              </tr></thead><tbody>";

        $stmt_ex = mysqli_prepare(
            $conn,
            "SELECT * FROM laporan_lomba_pengurus WHERE jenis_laporan = ? ORDER BY id DESC"
        );
        mysqli_stmt_bind_param($stmt_ex, "s", $jenis_ex);
        mysqli_stmt_execute($stmt_ex);
        $res_ex = mysqli_stmt_get_result($stmt_ex);
        $no_ex = 1;
        while ($row_ex = mysqli_fetch_assoc($res_ex)) {
            echo "<tr>";
            echo "<td>" . $no_ex++ . "</td>";
            echo "<td>" . e($row_ex['jenis_laporan']) . "</td>";
            echo "<td>" . e($row_ex['nama_pengurus']) . "</td>";
            echo "<td>" . e($row_ex['departemen']) . "</td>";
            echo "<td>" . e($row_ex['nama_lomba']) . "</td>";
            echo "<td>" . e($row_ex['file_karya'] ?: '-') . "</td>";
            echo "<td>" . e($row_ex['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        exit;
    }
}

// 2. UPLOAD / TAMBAH DATA EXCEL (CSV) KE DATA BERJALAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'upload_excel_tambah') {
    $jenis_up   = $_POST['jenis_laporan'] ?? '';
    $return_tab = $_POST['return_tab'] ?? 'hasil_ikut';

    if (!in_array($jenis_up, ['keikutsertaan', 'finalist', 'pemenang'], true)) {
        header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&err=" . urlencode("Jenis laporan tidak valid."));
        exit;
    }
    if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
        header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&err=" . urlencode("Pilih file CSV/Excel (.csv) terlebih dahulu."));
        exit;
    }
    $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['csv', 'txt'], true)) {
        header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&err=" . urlencode("Unggah file berformat .csv (Save As CSV dari Excel)."));
        exit;
    }

    $handle = fopen($_FILES['file_excel']['tmp_name'], 'r');
    if (!$handle) {
        header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&err=" . urlencode("Gagal membaca file."));
        exit;
    }

    $baris_ke = 0;
    $masuk = 0;
    $stmt_ins = mysqli_prepare(
        $conn,
        "INSERT INTO laporan_lomba_pengurus (user_id, jenis_laporan, nama_pengurus, departemen, nama_lomba, file_karya) VALUES (?, ?, ?, ?, ?, ?)"
    );

    while (($row = fgetcsv($handle, 0, ',')) !== false) {
        $baris_ke++;
        if (count($row) === 1 && strpos($row[0], ';') !== false) {
            $row = str_getcsv($row[0], ';');
        }
        $c0 = trim((string)($row[0] ?? ''));
        $c1 = trim((string)($row[1] ?? ''));
        $c2 = trim((string)($row[2] ?? ''));

        if ($c0 === '' && $c1 === '' && $c2 === '') continue;
        if ($baris_ke === 1 && (strtolower($c0) === 'nama' || strtolower($c0) === 'nama_pengurus' || strtolower($c0) === 'no')) {
            continue;
        }

        if (ctype_digit($c0) && isset($row[3])) {
            $nama_p  = trim((string)$row[1]);
            $dept_p  = trim((string)$row[2]);
            $lomba_p = trim((string)$row[3]);
            $karya_p = trim((string)($row[4] ?? '')) ?: null;
        } else {
            $nama_p  = $c0;
            $dept_p  = $c1 !== '' ? $c1 : 'Pengurus';
            $lomba_p = $c2;
            $karya_p = trim((string)($row[3] ?? '')) ?: null;
        }

        if ($nama_p === '' || $lomba_p === '') continue;

        $uid_match = $uid;
        $nm_esc = mysqli_real_escape_string($conn, $nama_p);
        $q_u = mysqli_query($conn, "SELECT id FROM users WHERE LOWER(nama) = LOWER('$nm_esc') LIMIT 1");
        if ($q_u && ($du = mysqli_fetch_assoc($q_u))) {
            $uid_match = (int)$du['id'];
        }

        mysqli_stmt_bind_param($stmt_ins, "isssss", $uid_match, $jenis_up, $nama_p, $dept_p, $lomba_p, $karya_p);
        if (mysqli_stmt_execute($stmt_ins)) {
            $masuk++;
        }
    }
    fclose($handle);

    header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&ok=" . urlencode("$masuk baris data ditambahkan ke $jenis_up."));
    exit;
}

// 3. RESET / BERSIHKAN DATA KATEGORI UNTUK MEMULAI BULAN DEPAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'reset_data_kategori') {
    $jenis_cl   = $_POST['jenis_laporan'] ?? '';
    $return_tab = $_POST['return_tab'] ?? 'hasil_ikut';

    if (in_array($jenis_cl, ['keikutsertaan', 'finalist', 'pemenang'], true)) {
        $stmt_cl = mysqli_prepare($conn, "DELETE FROM laporan_lomba_pengurus WHERE jenis_laporan = ?");
        mysqli_stmt_bind_param($stmt_cl, "s", $jenis_cl);
        if (mysqli_stmt_execute($stmt_cl)) {
            $terhapus = mysqli_stmt_affected_rows($stmt_cl);
            header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&ok=" . urlencode("Data $jenis_cl berhasil direset ($terhapus data dibersihkan). Siap untuk pendataan bulan baru."));
            exit;
        }
    }
    header("Location: dashboard_staff.php?tab=" . urlencode($return_tab) . "&err=" . urlencode("Gagal mereset data."));
    exit;
}

// 4. KELOLA KONTEN LANDING PAGE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_konten') {
    $kat   = $_POST['kategori'];
    $judul = trim($_POST['judul']);
    $peny  = trim($_POST['penyelenggara'] ?? '-');
    $desk  = trim($_POST['deskripsi'] ?? '');
    $dead  = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
    $link  = trim($_POST['tautan'] ?? '');
    $up    = upload_file('gambar', 'landing');
    $gbr   = $up['filename'];

    $stmt = mysqli_prepare($conn, "INSERT INTO konten_landing (kategori, judul, penyelenggara, deskripsi, deadline, tautan, gambar) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssss", $kat, $judul, $peny, $desk, $dead, $link, $gbr);
    mysqli_stmt_execute($stmt);
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Konten landing page ditambahkan."));
    exit;
}

if (($_GET['hapus_konten'] ?? '') !== '') {
    $id = intval($_GET['hapus_konten']);
    mysqli_query($conn, "DELETE FROM konten_landing WHERE id=$id");
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Konten landing page dihapus."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_anggota') {
    $a_nama = trim($_POST['nama']);
    $a_jab  = trim($_POST['jabatan']);
    $a_per  = trim($_POST['periode']);
    $a_pro  = trim($_POST['prodi']);
    $up     = upload_file('foto_anggota', 'anggota');
    $foto   = $up['filename'];

    $stmt = mysqli_prepare($conn, "INSERT INTO anggota_kompres (nama, jabatan, periode, prodi, foto) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssss", $a_nama, $a_jab, $a_per, $a_pro, $foto);
    mysqli_stmt_execute($stmt);
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Anggota KOMPres ditambahkan ke landing page."));
    exit;
}

if (($_GET['hapus_anggota'] ?? '') !== '') {
    $id = intval($_GET['hapus_anggota']);
    mysqli_query($conn, "DELETE FROM anggota_kompres WHERE id=$id");
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Anggota KOMPres dihapus."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_juara') {
    $j_nama  = trim($_POST['nama_juara']);
    $j_dept  = trim($_POST['departemen']);
    $j_lomba = trim($_POST['nama_lomba']);
    $j_per   = trim($_POST['peringkat']);
    $j_bln   = trim($_POST['bulan_tahun']);

    $stmt = mysqli_prepare($conn, "INSERT INTO juara_bulanan (nama_juara, departemen, nama_lomba, peringkat, bulan_tahun) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssss", $j_nama, $j_dept, $j_lomba, $j_per, $j_bln);
    mysqli_stmt_execute($stmt);
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Daftar juara bulan ini diperbarui."));
    exit;
}

if (($_GET['hapus_juara'] ?? '') !== '') {
    $id = intval($_GET['hapus_juara']);
    mysqli_query($conn, "DELETE FROM juara_bulanan WHERE id=$id");
    header("Location: dashboard_staff.php?tab=kelola_landing&ok=" . urlencode("Data juara dihapus."));
    exit;
}

// 5. UPDATE STATUS RAPORT PENGURUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ubah_raport') {
    $p_id = intval($_POST['user_id']);
    $r_st = $_POST['raport_manual'];
    $stmt = mysqli_prepare($conn, "UPDATE users SET raport_manual=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "si", $r_st, $p_id);
    mysqli_stmt_execute($stmt);
    header("Location: dashboard_staff.php?tab=raport&ok=" . urlencode("Status raport pengurus diperbarui."));
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff KOMPRES – Dashboard</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body>

<div class="dash-wrap">
    <aside class="sidebar">
        <a href="index.php" class="brand">PT.<span>KOMPRES</span></a>
        <p style="font-size:0.78rem; color:var(--yellow); margin-top:2px;">STAFF KOMPRES</p>

        <ul class="sidebar-menu">
            <li><a href="?tab=hasil_ikut" class="<?= $tab==='hasil_ikut'?'active':'' ?>">Hasil Keikutsertaan Lomba</a></li>
            <li><a href="?tab=hasil_finalis" class="<?= $tab==='hasil_finalis'?'active':'' ?>">Hasil Finalist Lomba</a></li>
            <li><a href="?tab=hasil_pemenang" class="<?= $tab==='hasil_pemenang'?'active':'' ?>">Hasil Pemenang Lomba</a></li>
            <li><a href="?tab=raport" class="<?= $tab==='raport'?'active':'' ?>">Raport Pengurus</a></li>
            <li><a href="?tab=kelola_landing" class="<?= $tab==='kelola_landing'?'active':'' ?>">Update Landing Page</a></li>
            <li style="margin-top:1rem;"><a href="index.php">Lihat Landing Page</a></li>
            <li><a href="logout.php" style="color:#FCA5A5;">Keluar</a></li>
        </ul>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <strong><?= e($nama) ?></strong>
            <span class="pill">STAFF KOMPRES</span>
        </header>

        <div class="body-pad">
            <?php if ($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

            <?php if (isset($map_tab_jenis[$tab])):
                $h_info = $map_tab_jenis[$tab];
                $h_kode = $h_info['kode'];
                $qh = mysqli_query($conn, "SELECT * FROM laporan_lomba_pengurus WHERE jenis_laporan='$h_kode' ORDER BY id DESC");
                $jml_data = $qh ? mysqli_num_rows($qh) : 0;
            ?>
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1.2rem;">
                    <div>
                        <h2 style="margin-bottom:0.2rem;"><?= e($h_info['judul']) ?></h2>
                        <p style="color:var(--text-muted); font-size:0.88rem;">
                            Data tersimpan selama periode berjalan: <strong><?= (int)$jml_data ?> entri</strong>. Ekspor ke Excel di akhir bulan lalu reset untuk bulan depan.
                        </p>
                    </div>
                    <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                        <a href="dashboard_staff.php?ekspor_excel=<?= urlencode($h_kode) ?>" class="btn btn-yellow btn-sm">Ekspor Excel (.xls)</a>
                        <form method="POST" onsubmit="return confirm('Reset / bersihkan seluruh data <?= e($h_kode) ?>? Pastikan sudah mengekspor ke Excel jika rekap bulan ini dibutuhkan.');" style="margin:0;">
                            <input type="hidden" name="aksi" value="reset_data_kategori">
                            <input type="hidden" name="jenis_laporan" value="<?= e($h_kode) ?>">
                            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Reset / Bersihkan Data</button>
                        </form>
                    </div>
                </div>

                <div class="card" style="margin-bottom:1.2rem;">
                    <h3 style="color:var(--yellow); font-size:0.98rem; margin-bottom:0.4rem;">Upload Data Excel / CSV (Menambah ke Data Tersimpan)</h3>
                    <p style="color:var(--text-muted); font-size:0.82rem; margin-bottom:0.75rem;">
                        Simpan Excel sebagai <code>.csv</code> dengan kolom: <code>Nama, Departemen, Nama Lomba</code>.
                    </p>
                    <form method="POST" enctype="multipart/form-data" style="display:flex; gap:0.7rem; flex-wrap:wrap; align-items:center;">
                        <input type="hidden" name="aksi" value="upload_excel_tambah">
                        <input type="hidden" name="jenis_laporan" value="<?= e($h_kode) ?>">
                        <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                        <input type="file" name="file_excel" accept=".csv,.txt" class="form-control" style="max-width:340px;" required>
                        <button type="submit" class="btn btn-yellow btn-sm">Upload Excel</button>
                    </form>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>No</th><th>Nama Pengurus</th><th>Departemen</th><th>Nama Lomba</th><th>Karya</th><th>Tanggal Kirim</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($jml_data > 0): $no = 1; while ($h = mysqli_fetch_assoc($qh)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($h['nama_pengurus']) ?></strong></td>
                                <td><?= e($h['departemen']) ?></td>
                                <td><?= e($h['nama_lomba']) ?></td>
                                <td><?= !empty($h['file_karya']) ? '<a href="uploads/'.e($h['file_karya']).'" target="_blank" class="btn btn-yellow btn-sm">Unduh</a>' : '-' ?></td>
                                <td><?= date('d M Y H:i', strtotime($h['created_at'])) ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Data kosong / sudah direset. Siap untuk pendataan bulan berjalan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'raport'): ?>
                <h2 style="margin-bottom:0.25rem;">Raport Pengurus</h2>
                <p style="color:var(--text-muted); font-size:0.88rem; margin-bottom:1.2rem;">
                    Rekap status raport pengurus berdasarkan data yang tersimpan saat ini (otomatis ter-update saat data direset untuk bulan baru).
                </p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Pengurus</th><th>Departemen</th><th>Keikutsertaan</th><th>Finalist</th><th>Pemenang</th><th>Status Raport</th><th>Atur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $qp = mysqli_query($conn, "SELECT * FROM users WHERE role='pengurus' ORDER BY nama ASC");
                            if ($qp): while ($p = mysqli_fetch_assoc($qp)):
                                $rp = hitung_raport_pengurus($conn, $p['id'], $p['raport_manual']);
                            ?>
                            <tr>
                                <td><strong><?= e($p['nama']) ?></strong></td>
                                <td><?= e($p['departemen']) ?></td>
                                <td><?= $rp['ikut'] ?></td>
                                <td><?= $rp['finalis'] ?></td>
                                <td><?= $rp['menang'] ?></td>
                                <td><span class="pill pill-<?= strtolower($rp['status']) ?>"><?= e($rp['status']) ?></span></td>
                                <td>
                                    <form method="POST" style="display:flex; gap:6px;">
                                        <input type="hidden" name="aksi" value="ubah_raport">
                                        <input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                                        <select name="raport_manual" class="form-control" style="padding:4px 8px; width:125px;">
                                            <option value="Otomatis" <?= $p['raport_manual']==='Otomatis'?'selected':'' ?>>Otomatis</option>
                                            <option value="Merah" <?= $p['raport_manual']==='Merah'?'selected':'' ?>>Merah</option>
                                            <option value="Kuning" <?= $p['raport_manual']==='Kuning'?'selected':'' ?>>Kuning</option>
                                            <option value="Hijau" <?= $p['raport_manual']==='Hijau'?'selected':'' ?>>Hijau</option>
                                        </select>
                                        <button type="submit" class="btn btn-yellow btn-sm">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'kelola_landing'): ?>
                <h2 style="margin-bottom:1rem;">Update Konten Landing Page</h2>

                <div class="card" style="margin-bottom:1.5rem;">
                    <h3 style="color:var(--yellow); margin-bottom:0.8rem;">1. Info Lomba / Beasiswa / Lomba Dikti / Brandingan KOMPres</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="tambah_konten">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Bagian Landing Page</label>
                                <select name="kategori" class="form-control">
                                    <option value="info_lomba">Info Lomba</option>
                                    <option value="beasiswa">Beasiswa</option>
                                    <option value="lomba_dikti">Lomba Dikti</option>
                                    <option value="brandingan">Brandingan KOMPRES</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Judul</label><input type="text" name="judul" class="form-control" required></div>
                            <div class="form-group"><label>Penyelenggara</label><input type="text" name="penyelenggara" class="form-control"></div>
                            <div class="form-group"><label>Deadline (Opsional)</label><input type="date" name="deadline" class="form-control"></div>
                            <div class="form-group"><label>Tautan Info / Pendaftaran</label><input type="text" name="tautan" class="form-control" placeholder="https://..."></div>
                            <div class="form-group"><label>Gambar / Poster (Opsional)</label><input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png"></div>
                        </div>
                        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2" required></textarea></div>
                        <button type="submit" class="btn btn-yellow">Publikasikan ke Landing Page</button>
                    </form>

                    <div class="table-wrap" style="margin-top:1.2rem;">
                        <table>
                            <thead><tr><th>Bagian</th><th>Judul</th><th>Penyelenggara</th><th>Deadline</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php
                                $qk = mysqli_query($conn, "SELECT * FROM konten_landing ORDER BY id DESC");
                                if ($qk): while ($k = mysqli_fetch_assoc($qk)):
                                ?>
                                <tr>
                                    <td><span class="pill"><?= e($k['kategori']) ?></span></td>
                                    <td><strong><?= e($k['judul']) ?></strong></td>
                                    <td><?= e($k['penyelenggara']) ?></td>
                                    <td><?= !empty($k['deadline']) ? date('d M Y', strtotime($k['deadline'])) : '-' ?></td>
                                    <td><a href="?tab=kelola_landing&hapus_konten=<?= $k['id'] ?>" onclick="return confirm('Hapus konten ini?')" class="btn btn-danger btn-sm">Hapus</a></td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card" style="margin-bottom:1.5rem;">
                    <h3 style="color:var(--yellow); margin-bottom:0.8rem;">2. Daftar Anggota KOMPres</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="tambah_anggota">
                        <div class="form-grid">
                            <div class="form-group"><label>Nama Anggota</label><input type="text" name="nama" class="form-control" required></div>
                            <div class="form-group"><label>Jabatan</label><input type="text" name="jabatan" class="form-control" placeholder="Kadep / Sekretaris / Staff KOMPres" required></div>
                            <div class="form-group"><label>Periode</label><input type="text" name="periode" class="form-control" value="2026/2027" required></div>
                            <div class="form-group"><label>Program Studi</label><input type="text" name="prodi" class="form-control" required></div>
                        </div>
                        <div class="form-group"><label>Foto Profil (JPG/PNG)</label><input type="file" name="foto_anggota" class="form-control" accept=".jpg,.jpeg,.png"></div>
                        <button type="submit" class="btn btn-yellow">Tambah Anggota KOMPres</button>
                    </form>

                    <div class="table-wrap" style="margin-top:1.2rem;">
                        <table>
                            <thead><tr><th>Nama</th><th>Jabatan</th><th>Periode</th><th>Prodi</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php
                                $qa = mysqli_query($conn, "SELECT * FROM anggota_kompres ORDER BY id DESC");
                                if ($qa): while ($a = mysqli_fetch_assoc($qa)):
                                ?>
                                <tr>
                                    <td><strong><?= e($a['nama']) ?></strong></td>
                                    <td><?= e($a['jabatan']) ?></td>
                                    <td><?= e($a['periode']) ?></td>
                                    <td><?= e($a['prodi']) ?></td>
                                    <td><a href="?tab=kelola_landing&hapus_anggota=<?= $a['id'] ?>" onclick="return confirm('Hapus anggota ini?')" class="btn btn-danger btn-sm">Hapus</a></td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3 style="color:var(--yellow); margin-bottom:0.8rem;">3. Daftar Juara Bulan Ini</h3>
                    <form method="POST">
                        <input type="hidden" name="aksi" value="tambah_juara">
                        <div class="form-grid">
                            <div class="form-group"><label>Nama Pemenang / Tim</label><input type="text" name="nama_juara" class="form-control" required></div>
                            <div class="form-group"><label>Departemen</label><input type="text" name="departemen" class="form-control" required></div>
                            <div class="form-group"><label>Nama Lomba</label><input type="text" name="nama_lomba" class="form-control" required></div>
                            <div class="form-group"><label>Peringkat / Juara</label><input type="text" name="peringkat" class="form-control" placeholder="Juara 1 / Juara 2 / Finalis" required></div>
                            <div class="form-group"><label>Bulan & Tahun</label><input type="text" name="bulan_tahun" class="form-control" value="Desember 2026" required></div>
                        </div>
                        <button type="submit" class="btn btn-yellow">Tambahkan ke Daftar Juara</button>
                    </form>

                    <div class="table-wrap" style="margin-top:1.2rem;">
                        <table>
                            <thead><tr><th>Pemenang / Tim</th><th>Departemen</th><th>Lomba</th><th>Peringkat</th><th>Bulan</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php
                                $qj = mysqli_query($conn, "SELECT * FROM juara_bulanan ORDER BY id DESC");
                                if ($qj): while ($j = mysqli_fetch_assoc($qj)):
                                ?>
                                <tr>
                                    <td><strong><?= e($j['nama_juara']) ?></strong></td>
                                    <td><?= e($j['departemen']) ?></td>
                                    <td><?= e($j['nama_lomba']) ?></td>
                                    <td><span class="pill"><?= e($j['peringkat']) ?></span></td>
                                    <td><?= e($j['bulan_tahun']) ?></td>
                                    <td><a href="?tab=kelola_landing&hapus_juara=<?= $j['id'] ?>" onclick="return confirm('Hapus data juara ini?')" class="btn btn-danger btn-sm">Hapus</a></td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>