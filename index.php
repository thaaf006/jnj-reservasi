<?php
include 'config/db.php';

$basePath   = '';
$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';

$res_tot_res  = @pg_query($conn, "SELECT COUNT(*) AS total FROM reservation");
$tot_res      = ($res_tot_res && ($r = pg_fetch_assoc($res_tot_res))) ? (int)$r['total'] : 0;

$res_conf     = @pg_query($conn, "SELECT COUNT(*) AS total FROM reservation WHERE reservation_status = 'Confirmed'");
$tot_conf     = ($res_conf && ($r = pg_fetch_assoc($res_conf))) ? (int)$r['total'] : 0;

$res_cust     = @pg_query($conn, "SELECT COUNT(*) AS total FROM customer");
$tot_cust     = ($res_cust && ($r = pg_fetch_assoc($res_cust))) ? (int)$r['total'] : 0;

$res_dep      = @pg_query($conn, "SELECT COALESCE(SUM(deposit_amount), 0) AS total FROM deposit WHERE deposit_status = 'Paid'");
$tot_dep      = ($res_dep && ($r = pg_fetch_assoc($res_dep))) ? (int)$r['total'] : 0;

$cek_tanggal  = trim($_POST['cek_tanggal'] ?? '');
$cek_mulai    = trim($_POST['cek_mulai'] ?? '');
$cek_selesai  = trim($_POST['cek_selesai'] ?? '');
$hasil_cek    = null;
$pesan_cek    = '';

if (isset($_POST['cek_tempat'])) {
    if ($cek_tanggal === '' || $cek_mulai === '' || $cek_selesai === '') {
        $pesan_cek = "Tanggal, jam mulai, dan jam selesai wajib diisi.";
    } elseif ($cek_selesai <= $cek_mulai) {
        $pesan_cek = "Jam selesai harus lebih besar dari jam mulai.";
    } else {
        $semua_tempat = array('Indoor', 'Outdoor', 'VIP Room');
        $hasil_cek    = array();

        foreach ($semua_tempat as $tp) {
            $q_bentrok = @pg_query_params(
                $conn,
                "SELECT r.reservationid, COALESCE(r.event, 'Booking Meja') AS nama_acara,
                        r.start_time, r.end_time, c.name AS nama_customer
                 FROM reservation r
                 JOIN reservation_place rp ON r.reservationid = rp.reservationid
                 JOIN customer c ON r.customerid = c.customerid
                 WHERE r.reservation_date = $1
                   AND rp.place_name = $2
                   AND r.reservation_status <> 'Cancelled'
                   AND r.start_time < $4::time
                   AND r.end_time > $3::time
                 ORDER BY r.start_time",
                array($cek_tanggal, $tp, $cek_mulai, $cek_selesai)
            );
            $bentrok = array();
            if ($q_bentrok) {
                while ($b = pg_fetch_assoc($q_bentrok)) {
                    $bentrok[] = $b;
                }
            }
            $hasil_cek[$tp] = $bentrok;
        }
    }
}

$terbaru = @pg_query(
    $conn,
    "SELECT r.reservationid,
            COALESCE(r.event, 'Booking Meja') AS nama_acara,
            r.reservation_date,
            r.start_time,
            r.end_time,
            r.guest_count,
            r.reservation_status,
            c.name AS nama_customer,
            wm.name AS nama_manager,
            ws.name AS nama_staff,
            rt.type_name,
            rp.place_name,
            d.deposit_status,
            d.deposit_amount
     FROM reservation r
     JOIN customer c ON r.customerid = c.customerid
     JOIN manager m ON r.managerid = m.managerid
     JOIN workforce wm ON m.workforceid = wm.workforceid
     JOIN workforce ws ON r.workforceid = ws.workforceid
     LEFT JOIN reservation_type rt ON r.reservationid = rt.reservationid
     LEFT JOIN reservation_place rp ON r.reservationid = rp.reservationid
     LEFT JOIN deposit d ON r.reservationid = d.reservationid
     ORDER BY r.reservation_date DESC, r.start_time DESC
     LIMIT 5"
);

include 'layout/header.php';
?>

<div class="page-head">
  <div>
    <h1>Dashboard Reservasi</h1>
    <p>Ringkasan operasional dan ketersediaan tempat JNJ Garden Resto &amp; Cafe</p>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a href="reservasi/create.php" class="btn-link">+ Tambah Reservasi</a>
    <a href="customer/create.php" class="btn-secondary">+ Tambah Pelanggan</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Reservasi</div>
    <div class="stat-value"><?= $tot_res ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Reservasi Confirmed</div>
    <div class="stat-value"><?= $tot_conf ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Pelanggan</div>
    <div class="stat-value"><?= $tot_cust ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Deposit Paid</div>
    <div class="stat-value">Rp <?= number_format($tot_dep, 0, ',', '.') ?></div>
  </div>
</div>

<div class="card">
  <h2>Cek Ketersediaan Tempat</h2>
  <form method="POST">
    <div class="form-grid">
      <div>
        <label>Tanggal</label>
        <input type="date" name="cek_tanggal" value="<?= htmlspecialchars($cek_tanggal) ?>" required>
      </div>
      <div>
        <label>Jam Mulai</label>
        <input type="time" name="cek_mulai" value="<?= htmlspecialchars($cek_mulai) ?>" required>
      </div>
      <div>
        <label>Jam Selesai</label>
        <input type="time" name="cek_selesai" value="<?= htmlspecialchars($cek_selesai) ?>" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" name="cek_tempat">Cek Ketersediaan</button>
      <a href="index.php" class="btn-secondary">Reset</a>
    </div>
  </form>

  <?php if ($pesan_cek !== ''): ?>
    <p style="color:red; margin-top:12px;"><?= htmlspecialchars($pesan_cek) ?></p>
  <?php elseif ($hasil_cek !== null): ?>
    <h3 style="margin-top:18px;">Hasil Cek untuk <?= htmlspecialchars($cek_tanggal) ?> (<?= htmlspecialchars("{$cek_mulai} - {$cek_selesai}") ?>)</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Tempat</th>
            <th>Status</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($hasil_cek as $tempat => $bentrok): ?>
            <tr>
              <td><?= htmlspecialchars($tempat) ?></td>
              <td>
                <?php if (count($bentrok) === 0): ?>
                  <span class="badge badge-confirmed">Tersedia</span>
                <?php else: ?>
                  <span class="badge badge-cancelled">Sudah Terisi</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (count($bentrok) === 0): ?>
                  Belum ada reservasi aktif pada jam tersebut.
                <?php else: ?>
                  <?php
                  $info = array();
                  foreach ($bentrok as $b) {
                      $jam_m = substr($b['start_time'], 0, 5);
                      $jam_s = substr($b['end_time'], 0, 5);
                      $cust_depan = explode(' ', trim($b['nama_customer']))[0];
                      $info[] = "{$b['reservationid']} ({$b['nama_acara']} - {$cust_depan}, {$jam_m} - {$jam_s})";
                  }
                  echo htmlspecialchars(implode('; ', $info));
                  ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="page-head" style="margin-bottom:12px;">
    <h2>5 Jadwal Reservasi Terbaru</h2>
    <a href="reservasi/index.php" class="btn-secondary">Lihat Semua Reservasi</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama Reservasi</th>
          <th>Tanggal</th>
          <th>Waktu</th>
          <th>Tamu</th>
          <th>Status</th>
          <th>Jenis</th>
          <th>Tempat</th>
          <th>Pelanggan</th>
          <th>Manager</th>
          <th>Staff</th>
          <th>Deposit</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($terbaru && pg_num_rows($terbaru) > 0): ?>
          <?php while ($row = pg_fetch_assoc($terbaru)): ?>
            <?php
            $st_class   = 'badge-' . strtolower($row['reservation_status']);
            $dep_status = $row['deposit_status'] ?? 'Unpaid';
            $dep_amount = (int)($row['deposit_amount'] ?? 0);
            $cust_depan = explode(' ', trim($row['nama_customer']))[0];
            $mgr_depan  = explode(' ', trim($row['nama_manager']))[0];
            $stf_depan  = explode(' ', trim($row['nama_staff']))[0];
            ?>
            <tr>
              <td><?= htmlspecialchars($row['reservationid']) ?></td>
              <td><?= htmlspecialchars($row['nama_acara']) ?></td>
              <td><?= htmlspecialchars($row['reservation_date']) ?></td>
              <td><?= htmlspecialchars(substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5)) ?></td>
              <td><?= (int)$row['guest_count'] ?></td>
              <td><span class="badge <?= htmlspecialchars($st_class) ?>"><?= htmlspecialchars($row['reservation_status']) ?></span></td>
              <td><?= htmlspecialchars($row['type_name'] ?? '-') ?></td>
              <td><?= htmlspecialchars($row['place_name'] ?? '-') ?></td>
              <td><?= htmlspecialchars($cust_depan) ?></td>
              <td><?= htmlspecialchars($mgr_depan) ?></td>
              <td><?= htmlspecialchars($stf_depan) ?></td>
              <td><?= htmlspecialchars($dep_status) ?> (Rp <?= number_format($dep_amount, 0, ',', '.') ?>)</td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="12">Belum ada data reservasi.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout/footer.php'; ?>
