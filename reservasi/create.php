<?php
include '../config/db.php';

$pageTitle  = 'Tambah Reservasi';
$activeMenu = 'reservasi';
$basePath   = '../';

$error_msg = '';

if (isset($_POST['submit'])) {
    $id                  = next_id($conn, 'reservation', 'reservationid', 'R', 9);
    $name                = trim($_POST['name'] ?? '');
    $date                = trim($_POST['resdate'] ?? '');
    $stime               = trim($_POST['stime'] ?? '');
    $etime               = trim($_POST['etime'] ?? '');
    $count               = trim($_POST['count'] ?? '');
    $status              = trim($_POST['status'] ?? '');
    $jenis               = trim($_POST['jenis'] ?? '');
    $tempat              = trim($_POST['tempat'] ?? '');
    $use_deposit         = isset($_POST['use_deposit']);
    $deposit_status      = $use_deposit ? trim($_POST['deposit_status'] ?? 'Unpaid') : 'Unpaid';
    $deposit_amount      = $use_deposit ? trim($_POST['deposit_amount'] ?? '0') : '0';
    $new_customer        = isset($_POST['new_customer']);
    $customer            = trim($_POST['customer'] ?? '');
    $new_customer_name   = trim($_POST['new_customer_name'] ?? '');
    $new_customer_number = trim($_POST['new_customer_number'] ?? '');
    $manager             = trim($_POST['manager'] ?? '');
    $staff               = trim($_POST['staff'] ?? '');

    if (!$name || !$date || !$stime || !$etime || !is_numeric($count) || (int)$count <= 0 || !$status || !$jenis || !$tempat || !$manager || !$staff) {
        $error_msg = 'Input tidak valid. Pastikan semua kolom wajib terisi dan jumlah orang lebih dari 0.';
    } elseif ($etime <= $stime) {
        $error_msg = 'Waktu selesai harus lebih besar dari waktu mulai.';
    } elseif ($use_deposit && (!is_numeric($deposit_amount) || (int)$deposit_amount < 0)) {
        $error_msg = 'Nominal deposit tidak boleh kurang dari 0.';
    } else {
        $lanjut_simpan = true;

        if ($new_customer) {
            if (!$new_customer_name || !$new_customer_number) {
                $error_msg = 'Nama pelanggan baru dan nomor pelanggan wajib diisi jika Pelanggan Baru dicentang.';
                $lanjut_simpan = false;
            } else {
                $customer = next_id($conn, 'customer', 'customerid', 'C', 4);
                $res_cus = @pg_query($conn, "INSERT INTO customer (customerid, name, customer_number) VALUES ('$customer', '$new_customer_name', '$new_customer_number')");
                if (!$res_cus) {
                    $error_msg = 'Gagal menambahkan pelanggan baru: ' . pg_last_error($conn);
                    $lanjut_simpan = false;
                }
            }
        } else {
            if (!$customer) {
                $error_msg = 'Silakan pilih pelanggan atau centang Pelanggan Baru.';
                $lanjut_simpan = false;
            } else {
                $cek_cus = @pg_query_params($conn, "SELECT customerid FROM customer WHERE customerid = $1", array($customer));
                if (!$cek_cus || !pg_fetch_assoc($cek_cus)) {
                    $error_msg = "ID Pelanggan '$customer' belum terdaftar. Centang 'Pelanggan Baru' untuk menambahkannya.";
                    $lanjut_simpan = false;
                }
            }
        }

        if ($lanjut_simpan) {
            $cek_bentrok = @pg_query_params(
                $conn,
                "SELECT r.reservationid FROM reservation r
                 JOIN reservation_place rp ON r.reservationid = rp.reservationid
                 WHERE rp.place_name ILIKE $1 AND r.reservation_date = $2
                   AND r.reservation_status <> 'Cancelled'
                   AND r.start_time < $3 AND r.end_time > $4 LIMIT 1",
                array($tempat, $date, $etime, $stime)
            );
            if ($status != 'Cancelled' && $cek_bentrok && pg_fetch_assoc($cek_bentrok)) {
                $error_msg = "Gagal menambahkan data: Jadwal bentrok pada tempat {$tempat} tanggal {$date} ({$stime} - {$etime}).";
            } else {
                $dep_val = (int)$deposit_amount;
                $query = "INSERT INTO reservation (reservationid, event, reservation_date, start_time, end_time, guest_count, reservation_status, customerid, managerid, workforceid)
                          VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10)";
                $result = @pg_query_params($conn, $query, array($id, $name, $date, $stime, $etime, (int)$count, $status, $customer, $manager, $staff));
                if ($result) {
                    $tid = next_id($conn, 'reservation_type', 'reservationtypeid', 'T', 4);
                    $pid = next_id($conn, 'reservation_place', 'reservationplaceid', 'P', 4);
                    $did = next_id($conn, 'deposit', 'depositid', 'D', 4);
                    @pg_query($conn, "INSERT INTO reservation_type (reservationtypeid, type_name, reservationid) VALUES ('$tid', '$jenis', '$id')");
                    @pg_query($conn, "INSERT INTO reservation_place (reservationplaceid, place_name, reservationid) VALUES ('$pid', '$tempat', '$id')");
                    @pg_query($conn, "INSERT INTO deposit (depositid, deposit_status, deposit_amount, reservationid, customerid, workforceid) VALUES ('$did', '$deposit_status', '$dep_val', '$id', '$customer', '$staff')");
                    set_pesan('green', "Data reservasi $id berhasil ditambahkan!");
                    header('Location: index.php');
                    exit;
                } else {
                    $error_msg = 'Gagal menambahkan data: ' . pg_last_error($conn);
                }
            }
        }
    }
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
    <h1>Tambahkan Reservasi Baru</h1>
    <p>ID Reservasi, Jenis, Tempat, dan Deposit dibuat otomatis menyesuaikan database</p>
  </div>
  <a href="index.php" class="btn btn-secondary">&larr; Kembali</a>
</div>

<?php if ($error_msg): ?>
  <p style="color:red;"><?= htmlspecialchars($error_msg) ?></p>
<?php endif; ?>

<div class="card">
  <form method="POST" action="create.php">
    <input type="text" name="name" placeholder="Nama reservasi" required>
    <input type="date" name="resdate" placeholder="Tanggal reservasi" required>
    <input type="time" name="stime" placeholder="Waktu mulai" required>
    <input type="time" name="etime" placeholder="Waktu selesai" required>
    <input type="text" name="count" placeholder="Jumlah orang" required>
    <select name="status" required>
      <option value="">-- Pilih Status --</option>
      <option value="Pending">Pending</option>
      <option value="Confirmed">Confirmed</option>
      <option value="Cancelled">Cancelled</option>
    </select>
    <select name="jenis" required>
      <option value="">-- Pilih Jenis --</option>
      <option value="Dine-in">Dine-in</option>
      <option value="Event">Event</option>
      <option value="Meeting">Meeting</option>
    </select>
    <select name="tempat" required>
      <option value="">-- Pilih Tempat --</option>
      <option value="Indoor">Indoor</option>
      <option value="Outdoor">Outdoor</option>
      <option value="VIP Room">VIP Room</option>
    </select>

    <label class="check-label">
      <input type="checkbox" id="use_deposit" name="use_deposit" value="1">
      Pakai Deposit
    </label>
    <select name="deposit_status" id="deposit_status" disabled>
      <option value="Unpaid">Unpaid</option>
      <option value="Paid">Paid</option>
      <option value="Refunded">Refunded</option>
    </select>
    <input type="text" name="deposit_amount" id="deposit_amount" placeholder="Nominal Deposit" value="0" disabled>

    <label class="check-label">
      <input type="checkbox" id="new_customer" name="new_customer" value="1">
      Pelanggan Baru
    </label>
    <select name="customer" id="customer_select" required>
      <option value="">-- Pilih Pelanggan --</option>
      <?php foreach ($all_customers as $c): ?>
        <option value="<?= $c['customerid'] ?>"><?= $c['customerid'] ?> - <?= $c['name'] ?></option>
      <?php endforeach; ?>
    </select>
    <select name="manager" required>
      <option value="">-- Pilih Manager --</option>
      <?php foreach ($all_managers as $m): ?>
        <option value="<?= $m['managerid'] ?>"><?= $m['managerid'] ?> - <?= $m['name'] ?></option>
      <?php endforeach; ?>
    </select>
    <select name="staff" required>
      <option value="">-- Pilih Staff --</option>
      <?php foreach ($all_staffs as $s): ?>
        <option value="<?= $s['workforceid'] ?>"><?= $s['workforceid'] ?> - <?= $s['name'] ?></option>
      <?php endforeach; ?>
    </select>

    <div id="new_customer_fields" class="new-customer-fields">
      <input type="text" name="new_customer_name" id="new_customer_name" placeholder="Nama pelanggan baru">
      <input type="text" name="new_customer_number" id="new_customer_number" placeholder="Nomor pelanggan baru">
    </div>

    <button type="submit" name="submit">Simpan</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
  </form>
</div>

<script>
  const cbDeposit = document.getElementById('use_deposit');
  const depStatus = document.getElementById('deposit_status');
  const depAmount = document.getElementById('deposit_amount');

  cbDeposit.addEventListener('change', function () {
    const aktif = this.checked;
    depStatus.disabled = !aktif;
    depAmount.disabled = !aktif;
    if (!aktif) {
      depStatus.value = 'Unpaid';
      depAmount.value = '0';
    }
  });

  const cbNewCus = document.getElementById('new_customer');
  const cusSelect = document.getElementById('customer_select');
  const newCusBox = document.getElementById('new_customer_fields');
  const newCusName = document.getElementById('new_customer_name');
  const newCusNum = document.getElementById('new_customer_number');

  cbNewCus.addEventListener('change', function () {
    const aktif = this.checked;
    cusSelect.disabled = aktif;
    cusSelect.required = !aktif;
    if (aktif) cusSelect.value = '';
    newCusBox.classList.toggle('show', aktif);
    newCusName.required = aktif;
    newCusNum.required = aktif;
  });
</script>

<?php include '../layout/footer.php'; ?>
