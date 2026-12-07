<?php
include '../config/db.php';

$basePath   = '../';
$role       = (($_GET['role'] ?? $_POST['role'] ?? 'staff') === 'manager') ? 'manager' : 'staff';
$id         = trim($_GET['id'] ?? $_POST['id'] ?? '');
$labelRole  = ($role === 'manager') ? 'Manajer' : 'Staff';
$pageTitle  = "Edit $labelRole";
$activeMenu = 'tenaga_kerja';

if ($id === '') {
    set_pesan('red', "ID $labelRole tidak ditemukan.");
    header("Location: index.php");
    exit;
}

if ($role === 'manager') {
    $res = @pg_query_params(
        $conn,
        "SELECT m.managerid AS role_id, w.workforceid, w.name, w.id_number
         FROM manager m
         JOIN workforce w ON m.workforceid = w.workforceid
         WHERE m.managerid = $1",
        array($id)
    );
} else {
    $res = @pg_query_params(
        $conn,
        "SELECT s.staffid AS role_id, w.workforceid, w.name, w.id_number
         FROM staff s
         JOIN workforce w ON s.workforceid = w.workforceid
         WHERE s.staffid = $1",
        array($id)
    );
}

$data = $res ? pg_fetch_assoc($res) : null;
if (!$data) {
    set_pesan('red', "Data $labelRole tidak ditemukan.");
    header("Location: index.php");
    exit;
}

$pesan_error = '';

if (isset($_POST['update'])) {
    $nama  = trim($_POST['name'] ?? '');
    $nomor = trim($_POST['id_number'] ?? '');

    if ($nama === '' || $nomor === '') {
        $pesan_error = "Nama $labelRole dan nomor $labelRole wajib diisi.";
    } else {
        $q = @pg_query_params(
            $conn,
            "UPDATE workforce SET name = $1, id_number = $2 WHERE workforceid = $3",
            array($nama, $nomor, $data['workforceid'])
        );
        if ($q) {
            set_pesan('green', "Data $labelRole ($id) berhasil diperbarui.");
            header("Location: index.php");
            exit;
        } else {
            $pesan_error = "Gagal memperbarui data $labelRole. Pastikan nomor $labelRole tidak duplikat.";
        }
    }
}

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Edit <?= $labelRole ?></h1>
    <p>Perbarui data <?= strtolower($labelRole) ?> <?= htmlspecialchars($data['role_id']) ?></p>
  </div>
  <a href="index.php" class="btn-secondary">Kembali ke Daftar</a>
</div>

<?php if ($pesan_error !== ''): ?>
  <p style="color:red;"><?= htmlspecialchars($pesan_error) ?></p>
<?php endif; ?>

<div class="card">
  <form method="POST">
    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars($data['role_id']) ?>">
    <div class="form-grid">
      <div>
        <label>ID <?= $labelRole ?></label>
        <input type="text" value="<?= htmlspecialchars($data['role_id']) ?>" readonly>
      </div>
      <div>
        <label>ID Workforce</label>
        <input type="text" value="<?= htmlspecialchars($data['workforceid']) ?>" readonly>
      </div>
      <div>
        <label>Nama <?= $labelRole ?></label>
        <input type="text" name="name" placeholder="Nama <?= strtolower($labelRole) ?>" value="<?= htmlspecialchars($_POST['name'] ?? $data['name']) ?>" required>
      </div>
      <div>
        <label>Nomor <?= $labelRole ?></label>
        <input type="text" name="id_number" placeholder="Nomor <?= strtolower($labelRole) ?>" value="<?= htmlspecialchars($_POST['id_number'] ?? $data['id_number']) ?>" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="update">Simpan Perubahan</button>
      <a href="index.php" class="btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php include '../layout/footer.php'; ?>
