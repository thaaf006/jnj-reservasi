<?php
error_reporting(0);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'jnj_garden_reservasi';
$user = 'postgres';
$password = 'postgres';

$conn = @pg_connect("host=$host dbname=$dbname user=$user password=$password");
if (!$conn) {
    die("<p style='color:red;font-family:sans-serif;padding:16px;'>Koneksi database PostgreSQL gagal. Pastikan PostgreSQL aktif dan konfigurasi di config/db.php sudah sesuai.</p>");
}

pg_query($conn, "SET search_path TO public");

function next_id($conn, $table, $column, $prefix, $pad) {
    $res = @pg_query($conn, "SELECT MAX($column) AS max_id FROM $table");
    $row = $res ? pg_fetch_assoc($res) : null;
    $next = 1;
    if (!empty($row['max_id'])) {
        $next = (int) preg_replace('/\D/', '', $row['max_id']) + 1;
    }
    return $prefix . str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
}

function set_pesan($warna, $teks) {
    $_SESSION['pesan'] = array('warna' => $warna, 'teks' => $teks);
}

function tampil_pesan() {
    if (isset($_SESSION['pesan'])) {
        $p = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        echo "<p style='color:{$p['warna']};'>{$p['teks']}</p>";
    }
}
?>
