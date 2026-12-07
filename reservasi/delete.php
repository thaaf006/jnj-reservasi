<?php
include '../config/db.php';

$id = trim($_GET['id'] ?? '');
if ($id) {
    $result = @pg_query_params($conn, "DELETE FROM reservation WHERE reservationid = $1", array($id));
    if ($result) {
        set_pesan('green', "Data reservasi $id berhasil dihapus (beserta jenis, tempat, dan deposit terkait).");
    } else {
        set_pesan('red', 'Gagal menghapus data: ' . pg_last_error($conn));
    }
}

header('Location: index.php');
exit;
?>
