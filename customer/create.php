<?php
include '../config/db.php';

$basePath   = '../';
$pageTitle  = 'Tambah Pelanggan';
$activeMenu = 'customer';

$pesan_error = '';
$nama        = '';
$nomor       = '';

if (isset($_POST['simpan'])) {
    $nama  = trim($_POST['name'] ?? '');
    $nomor = trim($_POST['customer_number'] ?? '');

    if ($nama === '' || $nomor === '') {
        $pesan_error = "Nama pelanggan dan nomor pelanggan wajib diisi.";
    } elseif (!preg_match('/^[0-9]+$/', $nomor)) {
        $pesan_error = "Nomor pelanggan hanya boleh berisi angka.";
    } else {
        $id_baru = next_id($conn, 'customer', 'customerid', 'C', 4);
        $q = @pg_query_params(
            $conn,
            "INSERT INTO customer (customerid, name, customer_number) VALUES ($1, $2, $3)",
            array($id_baru, $nama, $nomor)
        );
        if ($q) {
            set_pesan('green', "Pelanggan baru ($id_baru - " . htmlspecialchars($nama) . ") berhasil ditambahkan.");
            header("Location: index.php");
            exit;
        } else {
            $pesan_error = "Gagal menambahkan pelanggan. Pastikan nomor pelanggan belum terdaftar.";
        }
    }
}

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Tambah Pelanggan Baru</h1>
    <p>ID pelanggan akan dibuat secara otomatis oleh sistem</p>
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
        <label>Nama Pelanggan</label>
        <input type="text" name="name" placeholder="Nama pelanggan" value="<?= htmlspecialchars($nama) ?>" required>
      </div>
      <div>
        <label>Nomor Pelanggan</label>
        <input type="text" name="customer_number" placeholder="Nomor pelanggan" value="<?= htmlspecialchars($nomor) ?>" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="simpan">Simpan Pelanggan</button>
      <a href="index.php" class="btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php include '../layout/footer.php'; ?>
