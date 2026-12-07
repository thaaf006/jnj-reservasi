<?php
include '../config/db.php';

$id = trim($_GET['id'] ?? '');
if ($id === '') {
    set_pesan('red', 'ID pelanggan tidak valid.');
    header("Location: index.php");
    exit;
}

$q = @pg_query_params($conn, "DELETE FROM customer WHERE customerid = $1", array($id));
if ($q) {
    set_pesan('green', "Data pelanggan ($id) berhasil dihapus.");
} else {
    set_pesan('red', "Pelanggan ($id) tidak dapat dihapus karena masih memiliki data reservasi atau deposit.");
}

header("Location: index.php");
exit;
?>
