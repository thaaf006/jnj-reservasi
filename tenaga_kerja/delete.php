<?php
include '../config/db.php';

$role      = (($_GET['role'] ?? 'staff') === 'manager') ? 'manager' : 'staff';
$id        = trim($_GET['id'] ?? '');
$labelRole = ($role === 'manager') ? 'Manajer' : 'Staff';

if ($id === '') {
    set_pesan('red', "ID $labelRole tidak valid.");
    header("Location: index.php");
    exit;
}

if ($role === 'manager') {
    $res = @pg_query_params($conn, "SELECT workforceid FROM manager WHERE managerid = $1", array($id));
} else {
    $res = @pg_query_params($conn, "SELECT workforceid FROM staff WHERE staffid = $1", array($id));
}

$row = $res ? pg_fetch_assoc($res) : null;
if (!$row) {
    set_pesan('red', "Data $labelRole tidak ditemukan.");
    header("Location: index.php");
    exit;
}

$wid = $row['workforceid'];

@pg_query($conn, "BEGIN");
if ($role === 'manager') {
    $q1 = @pg_query_params($conn, "DELETE FROM manager WHERE managerid = $1", array($id));
} else {
    $q1 = @pg_query_params($conn, "DELETE FROM staff WHERE staffid = $1", array($id));
}
$q2 = $q1 ? @pg_query_params($conn, "DELETE FROM workforce WHERE workforceid = $1", array($wid)) : false;

if ($q1 && $q2) {
    @pg_query($conn, "COMMIT");
    set_pesan('green', "Data $labelRole ($id) berhasil dihapus.");
} else {
    @pg_query($conn, "ROLLBACK");
    set_pesan('red', "$labelRole ($id) tidak dapat dihapus karena masih terkait dengan data reservasi, deposit, atau staff.");
}

header("Location: index.php");
exit;
?>
