<?php
include '../config/db.php';

$pageTitle  = 'Edit Reservasi';
$activeMenu = 'reservasi';
$basePath   = '../';

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
if (!$id) {
    set_pesan('red', 'ID reservasi tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$error_msg = '';

if (isset($_POST['update'])) {
    $name           = trim($_POST['name'] ?? '');
    $date           = trim($_POST['resdate'] ?? '');
    $stime          = trim($_POST['stime'] ?? '');
    $etime          = trim($_POST['etime'] ?? '');
    $count          = trim($_POST['count'] ?? '');
    $status         = trim($_POST['status'] ?? '');
    $jenis          = trim($_POST['jenis'] ?? '');
    $tempat         = trim($_POST['tempat'] ?? '');
    $deposit_status = trim($_POST['deposit_status'] ?? '');
    $deposit_amount = trim($_POST['deposit_amount'] ?? '0');
    $customer       = trim($_POST['customer'] ?? '');
    $manager        = trim($_POST['manager'] ?? '');
    $staff          = trim($_POST['staff'] ?? '');

    if (!$date || !$stime || !$etime || !is_numeric($count) || (int)$count <= 0 || !$customer || !$manager || !$staff) {
        $error_msg = 'Input tidak valid. Pastikan semua kolom terisi dan jumlah orang lebih dari 0.';
    } elseif ($etime <= $stime) {
        $error_msg = 'Waktu selesai harus lebih besar dari waktu mulai.';
    } elseif (!is_numeric($deposit_amount) || (int)$deposit_amount < 0) {
        $error_msg = 'Nominal deposit tidak boleh kurang dari 0.';
    } else {
        $event_val = ($name !== '') ? $name : null;
        $query = "UPDATE reservation SET event = $1, reservation_date = $2, start_time = $3, end_time = $4, guest_count = $5, reservation_status = $6, customerid = $7, managerid = $8, workforceid = $9 WHERE reservationid = $10";
        $result = @pg_query_params($conn, $query, array($event_val, $date, $stime, $etime, (int)$count, $status, $customer, $manager, $staff, $id));
        if ($result) {
            @pg_query_params($conn, "UPDATE reservation_type SET type_name = $1 WHERE reservationid = $2", array($jenis, $id));
            @pg_query_params($conn, "UPDATE reservation_place SET place_name = $1 WHERE reservationid = $2", array($tempat, $id));
            @pg_query_params($conn, "UPDATE deposit SET deposit_status = $1, deposit_amount = $2, customerid = $3, workforceid = $4 WHERE reservationid = $5", array($deposit_status, (int)$deposit_amount, $customer, $staff, $id));
            set_pesan('green', "Data reservasi $id berhasil diperbarui!");
            header('Location: index.php');
            exit;
        } else {
            $error_msg = 'Gagal memperbarui data: ' . pg_last_error($conn);
        }
    }
}

$q_edit = @pg_query_params(
    $conn,
    "SELECT r.*, rt.type_name, rp.place_name, d.deposit_status, d.deposit_amount
     FROM reservation r
     LEFT JOIN reservation_type rt ON r.reservationid = rt.reservationid
     LEFT JOIN reservation_place rp ON r.reservationid = rp.reservationid
     LEFT JOIN deposit d ON r.reservationid = d.reservationid
     WHERE r.reservationid = $1",
    array($id)
);
$edit_data = $q_edit ? pg_fetch_assoc($q_edit) : null;

if (!$edit_data) {
    set_pesan('red', "Reservasi $id tidak ditemukan.");
    header('Location: index.php');
    exit;
}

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
    <h1>Edit Reservasi — <?= htmlspecialchars($edit_data['reservationid']) ?></h1>
    <p>Perbarui jadwal, tempat, status reservasi, dan pembayaran deposit</p>
  </div>
  <a href="index.php" class="btn btn-secondary">&larr; Kembali</a>
</div>

<?php if ($error_msg): ?>
  <p style="color:red;"><?= htmlspecialchars($error_msg) ?></p>
<?php endif; ?>

<div class="card">
  <form method="POST" action="edit.php?id=<?= urlencode($id) ?>">
    <input type="text" name="id" value="<?= $edit_data['reservationid'] ?>" readonly>
    <input type="text" name="name" value="<?= $edit_data['event'] ?>" placeholder="Nama reservasi">
    <input type="date" name="resdate" value="<?= $edit_data['reservation_date'] ?>" required>
    <input type="time" name="stime" value="<?= substr($edit_data['start_time'], 0, 5) ?>" required>
    <input type="time" name="etime" value="<?= substr($edit_data['end_time'], 0, 5) ?>" required>
    <input type="text" name="count" value="<?= $edit_data['guest_count'] ?>" required>
    <select name="status" required>
      <option value="Pending" <?= $edit_data['reservation_status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
      <option value="Confirmed" <?= $edit_data['reservation_status'] == 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
      <option value="Cancelled" <?= $edit_data['reservation_status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>
    <select name="jenis" required>
      <option value="Dine-in" <?= ($edit_data['type_name'] ?? '') == 'Dine-in' ? 'selected' : '' ?>>Dine-in</option>
      <option value="Event" <?= ($edit_data['type_name'] ?? '') == 'Event' ? 'selected' : '' ?>>Event</option>
      <option value="Meeting" <?= ($edit_data['type_name'] ?? '') == 'Meeting' ? 'selected' : '' ?>>Meeting</option>
    </select>
    <select name="tempat" required>
      <option value="Indoor" <?= ($edit_data['place_name'] ?? '') == 'Indoor' ? 'selected' : '' ?>>Indoor</option>
      <option value="Outdoor" <?= ($edit_data['place_name'] ?? '') == 'Outdoor' ? 'selected' : '' ?>>Outdoor</option>
      <option value="VIP Room" <?= ($edit_data['place_name'] ?? '') == 'VIP Room' ? 'selected' : '' ?>>VIP Room</option>
    </select>
    <select name="deposit_status" required>
      <option value="Unpaid" <?= ($edit_data['deposit_status'] ?? '') == 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
      <option value="Paid" <?= ($edit_data['deposit_status'] ?? '') == 'Paid' ? 'selected' : '' ?>>Paid</option>
      <option value="Refunded" <?= ($edit_data['deposit_status'] ?? '') == 'Refunded' ? 'selected' : '' ?>>Refunded</option>
    </select>
    <input type="text" name="deposit_amount" value="<?= $edit_data['deposit_amount'] ?? 0 ?>" required>
    <select name="customer" required>
      <?php foreach ($all_customers as $c): ?>
        <option value="<?= $c['customerid'] ?>" <?= $edit_data['customerid'] == $c['customerid'] ? 'selected' : '' ?>>
          <?= $c['customerid'] ?> - <?= $c['name'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="manager" required>
      <?php foreach ($all_managers as $m): ?>
        <option value="<?= $m['managerid'] ?>" <?= $edit_data['managerid'] == $m['managerid'] ? 'selected' : '' ?>>
          <?= $m['managerid'] ?> - <?= $m['name'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="staff" required>
      <?php foreach ($all_staffs as $s): ?>
        <option value="<?= $s['workforceid'] ?>" <?= $edit_data['workforceid'] == $s['workforceid'] ? 'selected' : '' ?>>
          <?= $s['workforceid'] ?> - <?= $s['name'] ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" name="update">Update</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
  </form>
</div>

<?php include '../layout/footer.php'; ?>
