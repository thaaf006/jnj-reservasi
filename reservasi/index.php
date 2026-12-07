<?php
include '../config/db.php';

$pageTitle  = 'Data Reservasi';
$activeMenu = 'reservasi';
$basePath   = '../';

$base_select = "SELECT r.*,
                       c.name AS customer_name,
                       wm.name AS manager_name,
                       ws.name AS staff_name,
                       rt.type_name,
                       rp.place_name,
                       d.deposit_status,
                       d.deposit_amount
                FROM reservation r
                LEFT JOIN customer c ON r.customerid = c.customerid
                LEFT JOIN manager m ON r.managerid = m.managerid
                LEFT JOIN workforce wm ON m.workforceid = wm.workforceid
                LEFT JOIN workforce ws ON r.workforceid = ws.workforceid
                LEFT JOIN reservation_type rt ON r.reservationid = rt.reservationid
                LEFT JOIN reservation_place rp ON r.reservationid = rp.reservationid
                LEFT JOIN deposit d ON r.reservationid = d.reservationid";

$all_res_ids = array();
$q_res_ids = pg_query($conn, "SELECT reservationid FROM reservation ORDER BY reservationid ASC");
while ($r = pg_fetch_assoc($q_res_ids)) $all_res_ids[] = $r['reservationid'];

$all_customers = array();
$q_c = pg_query($conn, "SELECT customerid, name FROM customer ORDER BY customerid ASC");
while ($r = pg_fetch_assoc($q_c)) $all_customers[] = $r;

$all_managers = array();
$q_m = pg_query($conn, "SELECT m.managerid, w.name FROM manager m JOIN workforce w ON m.workforceid = w.workforceid ORDER BY m.managerid ASC");
while ($r = pg_fetch_assoc($q_m)) $all_managers[] = $r;

$all_staffs = array();
$q_s = pg_query($conn, "SELECT w.workforceid, w.name FROM workforce w ORDER BY w.workforceid ASC");
while ($r = pg_fetch_assoc($q_s)) $all_staffs[] = $r;

include '../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1>Data Reservasi</h1>
    <p>Pengelolaan reservasi tempat, jenis acara, status konfirmasi, dan deposit</p>
  </div>
  <a href="create.php" class="btn btn-primary">+ Tambah Reservasi</a>
</div>

<?php
$search_data = null;
if (isset($_POST['search'])) {
    $id       = trim($_POST['ids'] ?? '');
    $name     = trim($_POST['names'] ?? '');
    $date     = trim($_POST['resdates'] ?? '');
    $stime    = trim($_POST['stimes'] ?? '');
    $etime    = trim($_POST['etimes'] ?? '');
    $count    = trim($_POST['counts'] ?? '');
    $status   = trim($_POST['statuss'] ?? '');
    $jenis    = trim($_POST['jeniss'] ?? '');
    $tempat   = trim($_POST['tempats'] ?? '');
    $deposit  = trim($_POST['deposits'] ?? '');
    $customer = trim($_POST['customers'] ?? '');
    $manager  = trim($_POST['managers'] ?? '');
    $staff    = trim($_POST['staffs'] ?? '');

    if ($count !== '' && (!is_numeric($count) || (int)$count <= 0)) {
        echo "<p style='color:red;'>Peringatan: Jumlah orang pada pencarian harus lebih dari 0.</p>";
    } elseif (
        $id === '' && $name === '' && $date === '' && $stime === '' && $etime === '' &&
        $count === '' && $status === '' && $jenis === '' && $tempat === '' &&
        $deposit === '' && $customer === '' && $manager === '' && $staff === ''
    ) {
        echo "<p style='color:red;'>Peringatan: Masukkan minimal satu kriteria pencarian.</p>";
    } else {
        $query = $base_select;
        if ($id !== '') $query = "$base_select WHERE r.reservationid ILIKE '" . $id . "'";
        elseif ($name !== '') $query = "$base_select WHERE COALESCE(r.event, 'Booking Meja') ILIKE '%" . $name . "%'";
        elseif ($date !== '') $query = "$base_select WHERE r.reservation_date = '" . $date . "'";
        elseif ($stime !== '') $query = "$base_select WHERE r.start_time = '" . $stime . "'";
        elseif ($etime !== '') $query = "$base_select WHERE r.end_time = '" . $etime . "'";
        elseif ($count !== '') $query = "$base_select WHERE r.guest_count = " . (int)$count;
        elseif ($status !== '') $query = "$base_select WHERE r.reservation_status ILIKE '" . $status . "'";
        elseif ($jenis !== '') $query = "$base_select WHERE rt.type_name ILIKE '" . $jenis . "'";
        elseif ($tempat !== '') $query = "$base_select WHERE rp.place_name ILIKE '" . $tempat . "'";
        elseif ($deposit !== '') $query = "$base_select WHERE d.deposit_status ILIKE '" . $deposit . "'";
        elseif ($customer !== '') $query = "$base_select WHERE r.customerid ILIKE '" . $customer . "'";
        elseif ($manager !== '') $query = "$base_select WHERE r.managerid ILIKE '" . $manager . "'";
        elseif ($staff !== '') $query = "$base_select WHERE r.workforceid ILIKE '" . $staff . "'";

        $search_data = @pg_query($conn, $query);
        if ($search_data) {
            if (pg_num_rows($search_data) > 0) {
                echo "<p style='color:green;'>Pencarian reservasi berhasil!</p>";
            } else {
                $search_data = null;
                echo "<p style='color:red;'>Data reservasi tidak ditemukan.</p>";
            }
        } else {
            echo "<p style='color:red;'>Gagal mencari data. Pastikan format input sudah benar.</p>";
        }
    }
}
?>

<div class="card">
  <h2>Cari Reservasi</h2>
  <form method="POST" action="index.php">
    <select name="ids">
      <option value="">-- ID Reservasi --</option>
      <?php foreach ($all_res_ids as $rid): ?>
        <option value="<?= $rid ?>"><?= $rid ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="names" placeholder="Nama reservasi">
    <input type="date" name="resdates" placeholder="Tanggal reservasi">
    <input type="time" name="stimes" placeholder="Waktu mulai">
    <input type="time" name="etimes" placeholder="Waktu selesai">
    <input type="text" name="counts" placeholder="Jumlah orang">
    <select name="statuss">
      <option value="">-- Status Reservasi --</option>
      <option value="Pending">Pending</option>
      <option value="Confirmed">Confirmed</option>
      <option value="Cancelled">Cancelled</option>
    </select>
    <select name="jeniss">
      <option value="">-- Jenis Reservasi --</option>
      <option value="Dine-in">Dine-in</option>
      <option value="Event">Event</option>
      <option value="Meeting">Meeting</option>
    </select>
    <select name="tempats">
      <option value="">-- Tempat Reservasi --</option>
      <option value="Indoor">Indoor</option>
      <option value="Outdoor">Outdoor</option>
      <option value="VIP Room">VIP Room</option>
    </select>
    <select name="deposits">
      <option value="">-- Status Deposit --</option>
      <option value="Unpaid">Unpaid</option>
      <option value="Paid">Paid</option>
      <option value="Refunded">Refunded</option>
    </select>
    <select name="customers">
      <option value="">-- Pelanggan --</option>
      <?php foreach ($all_customers as $c): ?>
        <option value="<?= $c['customerid'] ?>"><?= $c['customerid'] ?> - <?= $c['name'] ?></option>
      <?php endforeach; ?>
    </select>
    <select name="managers">
      <option value="">-- Manager --</option>
      <?php foreach ($all_managers as $m): ?>
        <option value="<?= $m['managerid'] ?>"><?= $m['managerid'] ?> - <?= $m['name'] ?></option>
      <?php endforeach; ?>
    </select>
    <select name="staffs">
      <option value="">-- Staff --</option>
      <?php foreach ($all_staffs as $s): ?>
        <option value="<?= $s['workforceid'] ?>"><?= $s['workforceid'] ?> - <?= $s['name'] ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" name="search">Cari</button>
  </form>
</div>

<?php if ($search_data): ?>
<div class="card">
  <h2>Hasil Pencarian Reservasi</h2>
  <div class="table-wrap">
  <?php
  echo "<table><tr><th>ID</th><th>Nama Reservasi</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th>Tamu</th><th>Status</th><th>Jenis</th><th>Tempat</th><th>Deposit</th><th>Pelanggan</th><th>Manager</th><th>Staff</th><th>Aksi</th></tr>";
  while ($row = pg_fetch_assoc($search_data)) {
      $st_class  = strtolower($row['reservation_status'] ?? 'pending');
      $dep_class = strtolower($row['deposit_status'] ?? 'unpaid');
      $dep_rp    = "Rp " . number_format((int)($row['deposit_amount'] ?? 0), 0, ',', '.');
      $stime     = substr($row['start_time'], 0, 5);
      $etime     = substr($row['end_time'], 0, 5);
      $cus_first = explode(' ', trim($row['customer_name'] ?? '-'))[0];
      $mgr_first = explode(' ', trim($row['manager_name'] ?? '-'))[0];
      $stf_first = explode(' ', trim($row['staff_name'] ?? '-'))[0];
      echo "<tr>
            <td><strong>{$row['reservationid']}</strong></td>
            <td>" . ($row['event'] ?: 'Booking Meja') . "</td>
            <td>{$row['reservation_date']}</td>
            <td>{$stime}</td>
            <td>{$etime}</td>
            <td>{$row['guest_count']}</td>
            <td><span class='badge badge-{$st_class}'>{$row['reservation_status']}</span></td>
            <td>{$row['type_name']}</td>
            <td><span class='badge badge-place'>{$row['place_name']}</span></td>
            <td><span class='badge badge-{$dep_class}'>{$row['deposit_status']}</span><br><small>{$dep_rp}</small></td>
            <td>{$cus_first}</td>
            <td>{$mgr_first}</td>
            <td>{$stf_first}</td>
            <td><a href='edit.php?id=" . urlencode($row['reservationid']) . "'>Edit</a>
                <a href='delete.php?id=" . urlencode($row['reservationid']) . "' onclick=\"return confirm('Yakin ingin menghapus data reservasi " . htmlspecialchars($row['reservationid']) . "?');\">Hapus</a></td>
      </tr>";
  }
  echo "</table>";
  ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <h2>Daftar Seluruh Reservasi</h2>
  <div class="table-wrap">
  <?php
  $stock_result = pg_query($conn, "$base_select ORDER BY r.reservation_date DESC, r.start_time DESC");
  echo "<table><tr><th>ID</th><th>Nama Reservasi</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th>Tamu</th><th>Status</th><th>Jenis</th><th>Tempat</th><th>Deposit</th><th>Pelanggan</th><th>Manager</th><th>Staff</th><th>Aksi</th></tr>";
  while ($row = pg_fetch_assoc($stock_result)) {
      $st_class  = strtolower($row['reservation_status'] ?? 'pending');
      $dep_class = strtolower($row['deposit_status'] ?? 'unpaid');
      $dep_rp    = "Rp " . number_format((int)($row['deposit_amount'] ?? 0), 0, ',', '.');
      $stime     = substr($row['start_time'], 0, 5);
      $etime     = substr($row['end_time'], 0, 5);
      $cus_first = explode(' ', trim($row['customer_name'] ?? '-'))[0];
      $mgr_first = explode(' ', trim($row['manager_name'] ?? '-'))[0];
      $stf_first = explode(' ', trim($row['staff_name'] ?? '-'))[0];
      echo "<tr>
          <td><strong>{$row['reservationid']}</strong></td>
          <td>" . ($row['event'] ?: 'Booking Meja') . "</td>
          <td>{$row['reservation_date']}</td>
          <td>{$stime}</td>
          <td>{$etime}</td>
          <td>{$row['guest_count']}</td>
          <td><span class='badge badge-{$st_class}'>{$row['reservation_status']}</span></td>
          <td>{$row['type_name']}</td>
          <td><span class='badge badge-place'>{$row['place_name']}</span></td>
          <td><span class='badge badge-{$dep_class}'>{$row['deposit_status']}</span><br><small>{$dep_rp}</small></td>
          <td>{$cus_first}</td>
          <td>{$mgr_first}</td>
          <td>{$stf_first}</td>
          <td><a href='edit.php?id=" . urlencode($row['reservationid']) . "'>Edit</a>
              <a href='delete.php?id=" . urlencode($row['reservationid']) . "' onclick=\"return confirm('Yakin ingin menghapus data reservasi " . htmlspecialchars($row['reservationid']) . "?');\">Hapus</a></td>
      </tr>";
  }
  echo "</table>";
  ?>
  </div>
</div>

<?php include '../layout/footer.php'; ?>
