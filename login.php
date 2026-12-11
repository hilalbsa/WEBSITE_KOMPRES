<?php
require_once __DIR__ . '/koneksi.php';

if (isset($_SESSION['user_id'])) {
    $tujuan = (($_SESSION['role'] ?? '') === 'staff_kompres') ? 'dashboard_staff.php' : 'dashboard_pengurus.php';
    header("Location: $tujuan");
    exit;
}

// Daftar PRN pengurus bawaan dari daftar pengurus (password awal: pengurus123)
$pengurus_prn_bawaan = [
    'PRN0250' => ['nama' => 'Muhammad Aidhil Aksan', 'departemen' => 'Pengurus'],
    'PRN0252' => ['nama' => 'Muhammad Rafli', 'departemen' => 'Pengurus'],
    'PRN0274' => ['nama' => 'Asmalinda Azis', 'departemen' => 'Pengurus'],
    'PRN0290' => ['nama' => 'Surya Putra Jie', 'departemen' => 'Pengurus'],
    'PRN0291' => ['nama' => 'Wa Ode Aqilah', 'departemen' => 'Pengurus'],
    'PRN0255' => ['nama' => 'Nahwa Kaka Saputra Angga', 'departemen' => 'Pengurus'],
    'PRN0272' => ['nama' => 'Anaway Maryam Tenrisompa', 'departemen' => 'Pengurus'],
    'PRN0281' => ['nama' => 'Muh. Fauzan Al Anshari', 'departemen' => 'Pengurus'],
    'PRN0254' => ['nama' => 'Mutia Salianti', 'departemen' => 'Pengurus'],
    'PRN0286' => ['nama' => 'Nabila Putri Lestari', 'departemen' => 'Pengurus'],
    'PRN0288' => ['nama' => 'Putri Ananda Sagita', 'departemen' => 'Pengurus'],
    'PRN0239' => ['nama' => 'Andi Yusliana', 'departemen' => 'Pengurus'],
    'PRN0235' => ['nama' => 'A. Aisya Sulistina', 'departemen' => 'Pengurus'],
    'PRN0271' => ['nama' => 'Ainun Nurul Safitri', 'departemen' => 'Pengurus'],
    'PRN0277' => ['nama' => 'Fadil Angga Saputra', 'departemen' => 'Pengurus'],
    'PRN0243' => ['nama' => 'Faradilla Ramadania Iski Tha', 'departemen' => 'Pengurus'],
    'PRN0284' => ['nama' => 'Hilal S. Ahmad', 'departemen' => 'KOMPres'],
    'PRN0251' => ['nama' => 'Muhammad Aidil', 'departemen' => 'Pengurus'],
    'PRN0263' => ['nama' => 'Nuratika', 'departemen' => 'Pengurus'],
    'PRN0269' => ['nama' => 'Sitti Lutfiah', 'departemen' => 'Pengurus'],
    'PRN0265' => ['nama' => 'Risha Dwi Pangestu', 'departemen' => 'Pengurus'],
    'PRN0236' => ['nama' => 'Achmad Ersyad', 'departemen' => 'Pengurus'],
    'PRN0278' => ['nama' => 'La Ode Ahmad Dinajad', 'departemen' => 'Pengurus'],
    'PRN0279' => ['nama' => 'La Ode Muh. Dhefan Kasyfill', 'departemen' => 'Pengurus'],
    'PRN0285' => ['nama' => 'Muh Zulkifli Hasril', 'departemen' => 'Pengurus'],
    'PRN0289' => ['nama' => 'Siti Nur Azizah', 'departemen' => 'Pengurus'],
    'PRN0253' => ['nama' => 'Muhammad Rifky Saputra S', 'departemen' => 'Pengurus'],
    'PRN0270' => ['nama' => 'A. Nurul Fauziah Az-zahra', 'departemen' => 'Pengurus'],
    'PRN0280' => ['nama' => 'Leon Octa Pratama', 'departemen' => 'Pengurus'],
    'PRN0283' => ['nama' => 'Muhammad Adrian', 'departemen' => 'Pengurus'],
    'PRN0258' => ['nama' => 'Nayla Ananda', 'departemen' => 'Pengurus'],
    'PRN0267' => ['nama' => 'Rizqi Ananda Jalil', 'departemen' => 'Pengurus'],
    'PRN0262' => ['nama' => 'Nur Eka Saputri', 'departemen' => 'Pengurus'],
    'PRN0240' => ['nama' => 'Anisha Az-Zahrah', 'departemen' => 'Pengurus'],
    'PRN0276' => ['nama' => 'Elsa Salsabila', 'departemen' => 'Pengurus'],
    'PRN0282' => ['nama' => 'Muh. Ishak Syam', 'departemen' => 'Pengurus'],
];

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identitas = trim($_POST['identitas'] ?? '');
    $pass      = trim($_POST['password'] ?? '');

    $prn_upper   = strtoupper($identitas);
    $email_lower = strtolower($identitas);

    if ($identitas === '' || $pass === '') {
        $err = "PRN / Email dan password wajib diisi.";
    } else {
        $u = null;

        if (isset($conn) && $conn) {
            $ada_kolom_prn = false;
            $cek_prn = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'prn'");
            if ($cek_prn && mysqli_num_rows($cek_prn) > 0) {
                $ada_kolom_prn = true;
            }

            if ($ada_kolom_prn) {
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, nama, prn, departemen, email, password, role FROM users WHERE UPPER(COALESCE(prn, '')) = ? OR LOWER(email) = ? LIMIT 1"
                );
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, nama, departemen, email, password, role FROM users WHERE LOWER(email) = ? LIMIT 1"
                );
            }

            if ($stmt) {
                if ($ada_kolom_prn) {
                    mysqli_stmt_bind_param($stmt, "ss", $prn_upper, $email_lower);
                } else {
                    mysqli_stmt_bind_param($stmt, "s", $email_lower);
                }
                mysqli_stmt_execute($stmt);
                $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            }
        }

        if ($u && (password_verify($pass, $u['password']) || hash_equals((string)$u['password'], $pass))) {
            $_SESSION['user_id']    = $u['id'];
            $_SESSION['nama']       = $u['nama'];
            $_SESSION['prn']        = $u['prn'] ?? '';
            $_SESSION['departemen'] = $u['departemen'];
            $_SESSION['email']      = $u['email'];
            $_SESSION['role']       = $u['role'];

            $tujuan = ($u['role'] === 'staff_kompres') ? 'dashboard_staff.php' : 'dashboard_pengurus.php';
            header("Location: $tujuan");
            exit;
        } elseif (isset($pengurus_prn_bawaan[$prn_upper]) && $pass === 'pengurus123') {
            $p_info = $pengurus_prn_bawaan[$prn_upper];
            $user_id_sesi = 2;

            if (isset($conn) && $conn) {
                $email_dummy = strtolower($prn_upper) . '@perisaiumi.org';
                $cek_kolom_prn = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'prn'");
                if ($cek_kolom_prn && mysqli_num_rows($cek_kolom_prn) > 0) {
                    $prn_esc = mysqli_real_escape_string($conn, $prn_upper);
                    $cek_u = mysqli_query($conn, "SELECT id, nama, departemen FROM users WHERE UPPER(prn) = '$prn_esc' LIMIT 1");
                    if ($cek_u && ($ada = mysqli_fetch_assoc($cek_u))) {
                        $user_id_sesi = (int)$ada['id'];
                        $p_info['nama'] = $ada['nama'];
                        $p_info['departemen'] = $ada['departemen'];
                    } else {
                        $nama_esc = mysqli_real_escape_string($conn, $p_info['nama']);
                        $dept_esc = mysqli_real_escape_string($conn, $p_info['departemen']);
                        $eml_esc  = mysqli_real_escape_string($conn, $email_dummy);
                        mysqli_query(
                            $conn,
                            "INSERT IGNORE INTO users (nama, prn, departemen, email, password, role, raport_manual)
                             VALUES ('$nama_esc', '$prn_esc', '$dept_esc', '$eml_esc', 'pengurus123', 'pengurus', 'Otomatis')"
                        );
                        $id_baru = mysqli_insert_id($conn);
                        if ($id_baru > 0) {
                            $user_id_sesi = (int)$id_baru;
                        }
                    }
                }
            }

            $_SESSION['user_id']    = $user_id_sesi;
            $_SESSION['nama']       = $p_info['nama'];
            $_SESSION['prn']        = $prn_upper;
            $_SESSION['departemen'] = $p_info['departemen'];
            $_SESSION['email']      = strtolower($prn_upper) . '@perisaiumi.org';
            $_SESSION['role']       = 'pengurus';

            header("Location: dashboard_pengurus.php");
            exit;
        } else {
            $err = "PRN / Email atau password tidak sesuai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – PT.KOMPRES</title>
    <link rel="stylesheet" href="theme.css">
</head>
<body style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem;">

<div class="card" style="width:100%; max-width:440px; padding:2rem;">
    <div style="text-align:center; margin-bottom:1.4rem;">
        <h2 class="brand">PT.<span>KOMPRES</span></h2>
        <small style="color:var(--text-muted);">UKM PERISAI – Universitas Muslim Indonesia</small>
    </div>

    <?php if ($err): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>PRN Pengurus / Email</label>
            <input type="text" name="identitas" class="form-control" placeholder="Contoh: PRN0250 atau email..." value="<?= e($_POST['identitas'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password..." required>
        </div>
        <button type="submit" class="btn btn-yellow" style="width:100%; margin-top:0.4rem;">Masuk</button>
    </form>

    <div style="margin-top:1.2rem; padding-top:0.9rem; border-top:1px solid var(--border-yellow); font-size:0.8rem; color:var(--text-muted);">
        <strong style="color:var(--yellow);">Panduan Login:</strong><br>
        • <strong>Pengurus:</strong> gunakan <strong>PRN masing-masing</strong> (mis. <code>PRN0250</code>, <code>PRN0284</code>) & password awal <code>pengurus123</code><br>
        <a href="index.php" style="color:var(--yellow);">← Kembali ke Landing Page</a>
    </div>
</div>

</body>
</html>


