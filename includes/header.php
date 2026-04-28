<?php
// includes/header.php
$user = currentUser();
$alertCount = 0;
try {
    $db2 = getDB();
    $alertCount = (int)$db2->query("SELECT COUNT(*) FROM materials WHERE quantity <= min_stock")->fetchColumn();
} catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">

  <!-- ── Sidebar ── -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-logo">
        <div class="brand-icon">🌸</div>
        <div class="brand-name">Florea</div>
      </div>
      <div class="brand-sub">Inventory System</div>
    </div>

    <div class="nav-section">Main</div>
    <a href="index.php" class="nav-item <?= ($activePage==='dashboard')?'active':'' ?>">
      <div class="nav-icon-wrap">🏠</div> Dashboard
    </a>
    <a href="materials.php" class="nav-item <?= ($activePage==='materials')?'active':'' ?>">
      <div class="nav-icon-wrap">🌿</div> Materials
      <?php if($alertCount > 0): ?>
        <span class="nav-alert"><?= $alertCount ?></span>
      <?php endif; ?>
    </a>
    <a href="log.php" class="nav-item <?= ($activePage==='log')?'active':'' ?>">
      <div class="nav-icon-wrap">📋</div> Activity Log
    </a>
    <?php if(isAdmin()): ?>
    <div class="nav-section">Admin</div>
    <a href="manage.php" class="nav-item <?= ($activePage==='manage')?'active':'' ?>">
      <div class="nav-icon-wrap">⚙️</div> Manage
    </a>
    <?php endif; ?>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
          <div class="user-role"><span class="online-dot"></span><?= ucfirst($user['role']) ?></div>
        </div>
      </div>
      <a href="logout.php" class="btn-logout">🚪 Sign out</a>
    </div>
  </aside>

  <!-- ── Main ── -->
  <main class="main">