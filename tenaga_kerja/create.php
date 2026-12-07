<?php
include '../config/db.php';

$basePath   = '../';
$role       = (($_GET['role'] ?? $_POST['role'] ?? 'staff') === 'manager') ? 'manager' : 'staff';
$labelRole  = ($role === 'manager') ? 'Manajer' : 'Staff';
$pageTitle  = "Tambah $labelRole";
$activeMenu = 'tenaga_kerja';

$pesan_error = '';
$nama        = '';
$nomor       = '';

if (isset($_POST['simpan'])) {
    $nama  = trim($_POST['name'] ?? '');
    $nomor = trim($_POST['id_number'] ?? '');

    if ($nama === '' || $nomor === '') {
        $pesan_error = "Nama $labelRole dan nomor $labelRole wajib diisi.";
    } else {
        $wid = next_id($conn, 'workforce', 'workforceid', 'W', 4);
        @pg_query($conn, "BEGIN");

        $q1 = @pg_query_params(
            $conn,
            "INSERT INTO workforce (workforceid, name, id_number) VALUES ($1, $2, $3)",
            array($wid, $nama, $nomor)
        );

        if ($q1) {
            if ($role === 'manager') {
                $mid = next_id($conn, 'manager', 'managerid', 'M', 4);
                $q2  = @pg_query_params(
                    $conn,
                    "INSERT INTO manager (managerid, workforceid) VALUES ($1, $2)",
                    array($mid, $wid)
                );
                $id_baru = $mid;
            } else {
                $sid = next_id($conn, 'staff', 'staffid', 'S', 4);
                $res_m = @pg_query($conn, "SELECT managerid FROM manager ORDER BY managerid LIMIT 1");
                $row_m = $res_m ? pg_fetch_assoc($res_m) : null;
                $default_mid = $row_m ? $row_m['managerid'] : 'M0001';

                $q2 = @pg_query_params(
                    $conn,
                    "INSERT INTO staff (staffid, workforceid, managerid) VALUES ($1, $2, $3)",
                    array($sid, $wid, $default_mid)
                );
                $id_baru = $sid;
            }

            if ($q2) {
                @pg_query($conn, "COMMIT");
                set_pesan('green', "$labelRole baru ($id_baru / $wid - " . htmlspecialchars($nama) . ") berhasil ditambahkan.");
                header("Location: index.php");
                exit;
            }
        }

        @pg_query($conn, "ROLLBACK");
        $pesan_error = "Gagal menambahkan $labelRole. Pastikan nomor $labelRole belum terdaftar.";
    }
}

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Tambah <?= $labelRole ?> Baru</h1>
    <p>ID <?= strtolower($labelRole) ?> dan ID workforce akan dibuat secara otomatis</p>
  </div>
  <a href="index.php" class="btn-secondary">Kembali ke Daftar</a>
</div>

<?php if ($pesan_error !== ''): ?>
  <p style="color:red;"><?= htmlspecialchars($pesan_error) ?></p>
<?php endif; ?>

<div class="card">
  <form method="POST">
    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
    <div class="form-grid">
      <div>
        <label>Nama <?= $labelRole ?></label>
        <input type="text" name="name" placeholder="Nama <?= strtolower($labelRole) ?>" value="<?= htmlspecialchars($nama) ?>" required>
      </div>
      <div>
        <label>Nomor <?= $labelRole ?></label>
        <input type="text" name="id_number" placeholder="Nomor <?= strtolower($labelRole) ?>" value="<?= htmlspecialchars($nomor) ?>" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="simpan">Simpan <?= $labelRole ?></button>
      <a href="index.php" class="btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php include '../layout/footer.php'; ?>
