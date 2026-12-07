<?php
$pageTitle  = $pageTitle ?? 'JNJ Garden Resto & Cafe';
$activeMenu = $activeMenu ?? 'dashboard';
$basePath   = $basePath ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — JNJ Garden Resto &amp; Cafe</title>
  <link rel="icon" type="image/jpeg" href="<?= $basePath ?>assets/logo-jnj.jpg">
  <link rel="stylesheet" href="<?= $basePath ?>assets/style.css?v=2">
</head>
<body>

<header class="navbar">
  <div class="container nav-inner">
    <a href="<?= $basePath ?>index.php" class="brand">
      <img src="<?= $basePath ?>assets/logo-jnj.jpg" alt="Logo JNJ Garden Resto &amp; Cafe" class="brand-logo">
      <div>
        <div class="brand-title">JNJ Garden Resto &amp; Cafe</div>
        <div class="brand-sub">Sistem Manajemen Reservasi</div>
      </div>
    </a>
    <nav class="nav-links">
      <a href="<?= $basePath ?>index.php" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="<?= $basePath ?>reservasi/index.php" class="<?= $activeMenu === 'reservasi' ? 'active' : '' ?>">Data Reservasi</a>
      <a href="<?= $basePath ?>customer/index.php" class="<?= $activeMenu === 'customer' ? 'active' : '' ?>">Data Pelanggan</a>
      <a href="<?= $basePath ?>tenaga_kerja/index.php" class="<?= $activeMenu === 'tenaga_kerja' ? 'active' : '' ?>">Data Tenaga Kerja</a>
    </nav>
  </div>
</header>

<main class="container main-content">
<?php tampil_pesan(); ?>
