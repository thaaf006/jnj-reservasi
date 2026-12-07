<?php
include '../config/db.php';

$basePath   = '../';
$pageTitle  = 'Data Pelanggan';
$activeMenu = 'customer';

$hasil_cari = null;
$pesan_cari = '';
$cari_id    = trim($_POST['cari_id'] ?? '');
$cari_nama  = trim($_POST['cari_nama'] ?? '');
$cari_nomor = trim($_POST['cari_nomor'] ?? '');

if (isset($_POST['cari'])) {
    if ($cari_id === '' && $cari_nama === '' && $cari_nomor === '') {
        $pesan_cari = "Isi minimal salah satu kolom pencarian terlebih dahulu.";
    } else {
        $syarat = [];
        $params = [];
        $idx    = 1;

        if ($cari_id !== '') {
            $syarat[] = "customerid ILIKE $" . $idx++;
            $params[] = "%" . $cari_id . "%";
        }
        if ($cari_nama !== '') {
            $syarat[] = "name ILIKE $" . $idx++;
            $params[] = "%" . $cari_nama . "%";
        }
        if ($cari_nomor !== '') {
            $syarat[] = "customer_number ILIKE $" . $idx++;
            $params[] = "%" . $cari_nomor . "%";
        }

        $sql_cari   = "SELECT * FROM customer WHERE " . implode(" AND ", $syarat) . " ORDER BY customerid";
        $hasil_cari = @pg_query_params($conn, $sql_cari, $params);
    }
}

$semua_customer = @pg_query($conn, "SELECT * FROM customer ORDER BY customerid");

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Data Pelanggan</h1>
    <p>Kelola data pelanggan yang melakukan reservasi di JNJ Garden Resto &amp; Cafe</p>
  </div>
  <a href="create.php" class="btn-link">+ Tambah Pelanggan</a>
</div>

<div class="card">
  <h2>Cari Pelanggan</h2>
  <form method="POST">
    <div class="form-grid">
      <div>
        <label>ID Pelanggan</label>
        <input type="text" name="cari_id" placeholder="ID pelanggan" value="<?= htmlspecialchars($cari_id) ?>">
      </div>
      <div>
        <label>Nama Pelanggan</label>
        <input type="text" name="cari_nama" placeholder="Nama pelanggan" value="<?= htmlspecialchars($cari_nama) ?>">
      </div>
      <div>
        <label>Nomor Pelanggan</label>
        <input type="text" name="cari_nomor" placeholder="Nomor pelanggan" value="<?= htmlspecialchars($cari_nomor) ?>">
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="cari">Cari</button>
      <a href="index.php" class="btn-secondary">Reset</a>
    </div>
  </form>

  <?php if ($pesan_cari !== ''): ?>
    <p style="color:red; margin-top:12px;"><?= htmlspecialchars($pesan_cari) ?></p>
  <?php elseif ($hasil_cari !== null): ?>
    <h3 style="margin-top:18px;">Hasil Pencarian</h3>
    <?php if (pg_num_rows($hasil_cari) > 0): ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID Pelanggan</th>
              <th>Nama Pelanggan</th>
              <th>Nomor Pelanggan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = pg_fetch_assoc($hasil_cari)): ?>
              <tr>
                <td><?= htmlspecialchars($row['customerid']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['customer_number']) ?></td>
                <td>
                  <a href="edit.php?id=<?= urlencode($row['customerid']) ?>">Edit</a>
                  <a href="delete.php?id=<?= urlencode($row['customerid']) ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p style="color:red; margin-top:8px;">Data pelanggan tidak ditemukan.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Daftar Seluruh Pelanggan</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID Pelanggan</th>
          <th>Nama Pelanggan</th>
          <th>Nomor Pelanggan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($semua_customer && pg_num_rows($semua_customer) > 0): ?>
          <?php while ($row = pg_fetch_assoc($semua_customer)): ?>
            <tr>
              <td><?= htmlspecialchars($row['customerid']) ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['customer_number']) ?></td>
              <td>
                <a href="edit.php?id=<?= urlencode($row['customerid']) ?>">Edit</a>
                <a href="delete.php?id=<?= urlencode($row['customerid']) ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">Belum ada data pelanggan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../layout/footer.php'; ?>
