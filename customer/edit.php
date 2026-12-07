<?php
include '../config/db.php';

$basePath   = '../';
$pageTitle  = 'Edit Pelanggan';
$activeMenu = 'customer';

$id = trim($_GET['id'] ?? $_POST['customerid'] ?? '');
if ($id === '') {
    set_pesan('red', 'ID pelanggan tidak ditemukan.');
    header("Location: index.php");
    exit;
}

$pesan_error = '';

if (isset($_POST['update'])) {
    $nama  = trim($_POST['name'] ?? '');
    $nomor = trim($_POST['customer_number'] ?? '');

    if ($nama === '' || $nomor === '') {
        $pesan_error = "Nama pelanggan dan nomor pelanggan wajib diisi.";
    } elseif (!preg_match('/^[0-9]+$/', $nomor)) {
        $pesan_error = "Nomor pelanggan hanya boleh berisi angka.";
    } else {
        $q = @pg_query_params(
            $conn,
            "UPDATE customer SET name = $1, customer_number = $2 WHERE customerid = $3",
            array($nama, $nomor, $id)
        );
        if ($q) {
            set_pesan('green', "Data pelanggan ($id) berhasil diperbarui.");
            header("Location: index.php");
            exit;
        } else {
            $pesan_error = "Gagal memperbarui data pelanggan. Pastikan nomor pelanggan tidak duplikat.";
        }
    }
}

$res = @pg_query_params($conn, "SELECT * FROM customer WHERE customerid = $1", array($id));
$data = $res ? pg_fetch_assoc($res) : null;

if (!$data) {
    set_pesan('red', 'Data pelanggan tidak ditemukan.');
    header("Location: index.php");
    exit;
}

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Edit Pelanggan</h1>
    <p>Perbarui informasi pelanggan <?= htmlspecialchars($data['customerid']) ?></p>
  </div>
  <a href="index.php" class="btn-secondary">Kembali ke Daftar</a>
</div>

<?php if ($pesan_error !== ''): ?>
  <p style="color:red;"><?= htmlspecialchars($pesan_error) ?></p>
<?php endif; ?>

<div class="card">
  <form method="POST">
    <div class="form-grid">
      <div>
        <label>ID Pelanggan</label>
        <input type="text" name="customerid" value="<?= htmlspecialchars($data['customerid']) ?>" readonly>
      </div>
      <div>
        <label>Nama Pelanggan</label>
        <input type="text" name="name" placeholder="Nama pelanggan" value="<?= htmlspecialchars($_POST['name'] ?? $data['name']) ?>" required>
      </div>
      <div>
        <label>Nomor Pelanggan</label>
        <input type="text" name="customer_number" placeholder="Nomor pelanggan" value="<?= htmlspecialchars($_POST['customer_number'] ?? $data['customer_number']) ?>" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="update">Simpan Perubahan</button>
      <a href="index.php" class="btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php include '../layout/footer.php'; ?>
