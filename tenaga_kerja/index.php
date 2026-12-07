<?php
include '../config/db.php';

$basePath   = '../';
$pageTitle  = 'Data Tenaga Kerja';
$activeMenu = 'tenaga_kerja';

$hasil_staff   = null;
$pesan_staff   = '';
$cs_id         = trim($_POST['cs_id'] ?? '');
$cs_wid        = trim($_POST['cs_wid'] ?? '');
$cs_nama       = trim($_POST['cs_nama'] ?? '');
$cs_nomor      = trim($_POST['cs_nomor'] ?? '');

if (isset($_POST['cari_staff'])) {
    if ($cs_id === '' && $cs_wid === '' && $cs_nama === '' && $cs_nomor === '') {
        $pesan_staff = "Isi minimal salah satu kolom pencarian staff terlebih dahulu.";
    } else {
        $syarat = [];
        $params = [];
        $idx    = 1;

        if ($cs_id !== '') {
            $syarat[] = "s.staffid ILIKE $" . $idx++;
            $params[] = "%" . $cs_id . "%";
        }
        if ($cs_wid !== '') {
            $syarat[] = "w.workforceid ILIKE $" . $idx++;
            $params[] = "%" . $cs_wid . "%";
        }
        if ($cs_nama !== '') {
            $syarat[] = "w.name ILIKE $" . $idx++;
            $params[] = "%" . $cs_nama . "%";
        }
        if ($cs_nomor !== '') {
            $syarat[] = "w.id_number ILIKE $" . $idx++;
            $params[] = "%" . $cs_nomor . "%";
        }

        $sql_staff = "SELECT s.staffid, w.workforceid, w.name, w.id_number
                      FROM staff s
                      JOIN workforce w ON s.workforceid = w.workforceid
                      WHERE " . implode(" AND ", $syarat) . "
                      ORDER BY s.staffid";
        $hasil_staff = @pg_query_params($conn, $sql_staff, $params);
    }
}

$hasil_manager = null;
$pesan_manager = '';
$cm_id         = trim($_POST['cm_id'] ?? '');
$cm_wid        = trim($_POST['cm_wid'] ?? '');
$cm_nama       = trim($_POST['cm_nama'] ?? '');
$cm_nomor      = trim($_POST['cm_nomor'] ?? '');

if (isset($_POST['cari_manager'])) {
    if ($cm_id === '' && $cm_wid === '' && $cm_nama === '' && $cm_nomor === '') {
        $pesan_manager = "Isi minimal salah satu kolom pencarian manajer terlebih dahulu.";
    } else {
        $syarat = [];
        $params = [];
        $idx    = 1;

        if ($cm_id !== '') {
            $syarat[] = "m.managerid ILIKE $" . $idx++;
            $params[] = "%" . $cm_id . "%";
        }
        if ($cm_wid !== '') {
            $syarat[] = "w.workforceid ILIKE $" . $idx++;
            $params[] = "%" . $cm_wid . "%";
        }
        if ($cm_nama !== '') {
            $syarat[] = "w.name ILIKE $" . $idx++;
            $params[] = "%" . $cm_nama . "%";
        }
        if ($cm_nomor !== '') {
            $syarat[] = "w.id_number ILIKE $" . $idx++;
            $params[] = "%" . $cm_nomor . "%";
        }

        $sql_manager = "SELECT m.managerid, w.workforceid, w.name, w.id_number
                        FROM manager m
                        JOIN workforce w ON m.workforceid = w.workforceid
                        WHERE " . implode(" AND ", $syarat) . "
                        ORDER BY m.managerid";
        $hasil_manager = @pg_query_params($conn, $sql_manager, $params);
    }
}

$semua_staff = @pg_query($conn, "SELECT s.staffid, w.workforceid, w.name, w.id_number
                                 FROM staff s
                                 JOIN workforce w ON s.workforceid = w.workforceid
                                 ORDER BY s.staffid");

$semua_manager = @pg_query($conn, "SELECT m.managerid, w.workforceid, w.name, w.id_number
                                   FROM manager m
                                   JOIN workforce w ON m.workforceid = w.workforceid
                                   ORDER BY m.managerid");

include '../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Data Tenaga Kerja</h1>
    <p>Kelola data staff dan manajer JNJ Garden Resto &amp; Cafe</p>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a href="create.php?role=staff" class="btn-link">+ Tambah Staff</a>
    <a href="create.php?role=manager" class="btn-link">+ Tambah Manajer</a>
  </div>
</div>

<div class="card">
  <h2>Cari Staff</h2>
  <form method="POST">
    <div class="form-grid">
      <div>
        <label>ID Staff</label>
        <input type="text" name="cs_id" placeholder="ID staff" value="<?= htmlspecialchars($cs_id) ?>">
      </div>
      <div>
        <label>ID Workforce</label>
        <input type="text" name="cs_wid" placeholder="ID workforce" value="<?= htmlspecialchars($cs_wid) ?>">
      </div>
      <div>
        <label>Nama Staff</label>
        <input type="text" name="cs_nama" placeholder="Nama staff" value="<?= htmlspecialchars($cs_nama) ?>">
      </div>
      <div>
        <label>Nomor Staff</label>
        <input type="text" name="cs_nomor" placeholder="Nomor staff" value="<?= htmlspecialchars($cs_nomor) ?>">
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="cari_staff">Cari Staff</button>
      <a href="index.php" class="btn-secondary">Reset</a>
    </div>
  </form>

  <?php if ($pesan_staff !== ''): ?>
    <p style="color:red; margin-top:12px;"><?= htmlspecialchars($pesan_staff) ?></p>
  <?php elseif ($hasil_staff !== null): ?>
    <h3 style="margin-top:18px;">Hasil Pencarian Staff</h3>
    <?php if (pg_num_rows($hasil_staff) > 0): ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID Staff</th>
              <th>ID Workforce</th>
              <th>Nama Staff</th>
              <th>Nomor Staff</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = pg_fetch_assoc($hasil_staff)): ?>
              <tr>
                <td><?= htmlspecialchars($row['staffid']) ?></td>
                <td><?= htmlspecialchars($row['workforceid']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['id_number']) ?></td>
                <td>
                  <a href="edit.php?role=staff&id=<?= urlencode($row['staffid']) ?>">Edit</a>
                  <a href="delete.php?role=staff&id=<?= urlencode($row['staffid']) ?>" onclick="return confirm('Yakin ingin menghapus staff ini?')">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p style="color:red; margin-top:8px;">Data staff tidak ditemukan.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Daftar Seluruh Staff</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID Staff</th>
          <th>ID Workforce</th>
          <th>Nama Staff</th>
          <th>Nomor Staff</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($semua_staff && pg_num_rows($semua_staff) > 0): ?>
          <?php while ($row = pg_fetch_assoc($semua_staff)): ?>
            <tr>
              <td><?= htmlspecialchars($row['staffid']) ?></td>
              <td><?= htmlspecialchars($row['workforceid']) ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['id_number']) ?></td>
              <td>
                <a href="edit.php?role=staff&id=<?= urlencode($row['staffid']) ?>">Edit</a>
                <a href="delete.php?role=staff&id=<?= urlencode($row['staffid']) ?>" onclick="return confirm('Yakin ingin menghapus staff ini?')">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">Belum ada data staff.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h2>Cari Manajer</h2>
  <form method="POST">
    <div class="form-grid">
      <div>
        <label>ID Manajer</label>
        <input type="text" name="cm_id" placeholder="ID manajer" value="<?= htmlspecialchars($cm_id) ?>">
      </div>
      <div>
        <label>ID Workforce</label>
        <input type="text" name="cm_wid" placeholder="ID workforce" value="<?= htmlspecialchars($cm_wid) ?>">
      </div>
      <div>
        <label>Nama Manajer</label>
        <input type="text" name="cm_nama" placeholder="Nama manajer" value="<?= htmlspecialchars($cm_nama) ?>">
      </div>
      <div>
        <label>Nomor Manajer</label>
        <input type="text" name="cm_nomor" placeholder="Nomor manajer" value="<?= htmlspecialchars($cm_nomor) ?>">
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="cari_manager">Cari Manajer</button>
      <a href="index.php" class="btn-secondary">Reset</a>
    </div>
  </form>

  <?php if ($pesan_manager !== ''): ?>
    <p style="color:red; margin-top:12px;"><?= htmlspecialchars($pesan_manager) ?></p>
  <?php elseif ($hasil_manager !== null): ?>
    <h3 style="margin-top:18px;">Hasil Pencarian Manajer</h3>
    <?php if (pg_num_rows($hasil_manager) > 0): ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID Manajer</th>
              <th>ID Workforce</th>
              <th>Nama Manajer</th>
              <th>Nomor Manajer</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = pg_fetch_assoc($hasil_manager)): ?>
              <tr>
                <td><?= htmlspecialchars($row['managerid']) ?></td>
                <td><?= htmlspecialchars($row['workforceid']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['id_number']) ?></td>
                <td>
                  <a href="edit.php?role=manager&id=<?= urlencode($row['managerid']) ?>">Edit</a>
                  <a href="delete.php?role=manager&id=<?= urlencode($row['managerid']) ?>" onclick="return confirm('Yakin ingin menghapus manajer ini?')">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p style="color:red; margin-top:8px;">Data manajer tidak ditemukan.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Daftar Seluruh Manajer</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID Manajer</th>
          <th>ID Workforce</th>
          <th>Nama Manajer</th>
          <th>Nomor Manajer</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($semua_manager && pg_num_rows($semua_manager) > 0): ?>
          <?php while ($row = pg_fetch_assoc($semua_manager)): ?>
            <tr>
              <td><?= htmlspecialchars($row['managerid']) ?></td>
              <td><?= htmlspecialchars($row['workforceid']) ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['id_number']) ?></td>
              <td>
                <a href="edit.php?role=manager&id=<?= urlencode($row['managerid']) ?>">Edit</a>
                <a href="delete.php?role=manager&id=<?= urlencode($row['managerid']) ?>" onclick="return confirm('Yakin ingin menghapus manajer ini?')">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">Belum ada data manajer.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../layout/footer.php'; ?>
