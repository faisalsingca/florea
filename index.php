<?php
// index.php — Dashboard
require_once 'includes/config.php';
requireLogin();
$db = getDB();

$total = (int)$db->query("SELECT COUNT(*) FROM materials")->fetchColumn();
$low   = (int)$db->query("SELECT COUNT(*) FROM materials WHERE quantity > 0 AND quantity <= min_stock AND quantity > FLOOR(min_stock*0.3)")->fetchColumn();
$crit  = (int)$db->query("SELECT COUNT(*) FROM materials WHERE quantity > 0 AND quantity <= FLOOR(min_stock*0.3)")->fetchColumn();
$out   = (int)$db->query("SELECT COUNT(*) FROM materials WHERE quantity = 0")->fetchColumn();

$materials = $db->query("SELECT * FROM materials ORDER BY quantity ASC LIMIT 20")->fetchAll();
$alerts    = $db->query("SELECT color_name FROM materials WHERE quantity <= min_stock ORDER BY quantity ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle  = 'Dashboard — Florea';
$activePage = 'dashboard';
include 'includes/header.php';
?>

<!-- Top bar -->
<div class="topbar">
  <div class="topbar-left">
    <div class="page-title">Good <?= date('G') < 12 ? 'morning' : (date('G') < 17 ? 'afternoon' : 'evening') ?> 🌸</div>
    <div class="page-sub">Here's your inventory overview for today</div>
  </div>
  <div class="topbar-right">
    <div class="date-chip">📅 <?= date('F j, Y') ?></div>
    <?php if(isAdmin()): ?>
      <a href="materials.php" class="btn btn-primary">+ Add material</a>
    <?php endif; ?>
  </div>
</div>

<!-- Stat cards -->
<div class="stats">
  <div class="stat stat-rose">
    <div class="stat-icon stat-icon-rose">🌿</div>
    <div class="stat-label">Total Materials</div>
    <div class="stat-value"><?= $total ?></div>
    <div class="stat-hint">Active stock colors</div>
  </div>
  <div class="stat stat-amber">
    <div class="stat-icon stat-icon-amber">⚠️</div>
    <div class="stat-label">Low Stock</div>
    <div class="stat-value"><?= $low ?></div>
    <div class="stat-hint">Needs reorder soon</div>
  </div>
  <div class="stat stat-red">
    <div class="stat-icon stat-icon-red">🚨</div>
    <div class="stat-label">Critical</div>
    <div class="stat-value"><?= $crit ?></div>
    <div class="stat-hint">Reorder immediately</div>
  </div>
  <div class="stat stat-sage">
    <div class="stat-icon stat-icon-sage">📦</div>
    <div class="stat-label">Out of Stock</div>
    <div class="stat-value"><?= $out ?></div>
    <div class="stat-hint">Unavailable items</div>
  </div>
</div>

<!-- Alert banner -->
<?php if (!empty($alerts)): ?>
  <div class="alert alert-warn" data-auto-dismiss>
    ⚠️ <strong><?= count($alerts) ?> material<?= count($alerts)>1?'s':'' ?></strong> need attention:
    <?= implode(', ', array_map('htmlspecialchars', array_slice($alerts, 0, 5))) ?>
    <?= count($alerts) > 5 ? ' and '.( count($alerts)-5).' more…' : '' ?>
  </div>
<?php endif; ?>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-success" data-auto-dismiss>✅ <?= htmlspecialchars($_SESSION['flash']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- Overview table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Stock Overview</div>
    <a href="materials.php" class="btn btn-sm">View all materials →</a>
  </div>
  <table>
    <thead>
      <tr>
        <th>Material</th>
        <th>On Hand</th>
        <th>Min. Stock</th>
        <th>Level</th>
        <th>Status</th>
        <th>Last Updated</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($materials as $m):
        $status = getStockStatus((int)$m['quantity'], (int)$m['min_stock']);
        $pct    = $m['min_stock'] > 0 ? min(100, round($m['quantity'] / $m['min_stock'] * 100)) : 100;
        $pCls   = ['ok'=>'p-ok','low'=>'p-low','critical'=>'p-critical','out'=>'p-out'][$status];
      ?>
      <tr>
        <td>
          <div class="mat-cell">
            <?php if (!empty($m['image_path']) && file_exists($m['image_path'])): ?>
              <img src="<?= htmlspecialchars($m['image_path']) ?>"
                   class="mat-thumb" style="cursor:zoom-in;"
                   onclick="openImageViewer('<?= htmlspecialchars($m['image_path']) ?>')"
                   alt="<?= htmlspecialchars($m['color_name']) ?>">
            <?php else: ?>
              <div class="mat-thumb-placeholder" title="No image">
                <span class="swatch" style="background:<?= htmlspecialchars($m['hex_color']) ?>;width:20px;height:20px;"></span>
              </div>
            <?php endif; ?>
            <div>
              <div class="mat-name"><?= htmlspecialchars($m['color_name']) ?></div>
              <div class="mat-sub">Fuzzy wire</div>
            </div>
          </div>
        </td>
        <td><?= (int)$m['quantity'] ?> rolls</td>
        <td><?= (int)$m['min_stock'] ?> rolls</td>
        <td>
          <div class="progress-wrap">
            <div class="progress-bar <?= $pCls ?>" style="width:<?= $pct ?>%"></div>
          </div>
          <span style="font-size:11px;color:var(--text-hint);margin-left:6px;"><?= $pct ?>%</span>
        </td>
        <td><?= statusBadge($status) ?></td>
        <td style="font-size:12px;color:var(--text-hint);"><?= date('M j, Y', strtotime($m['updated_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Image viewer -->
<div id="img-viewer">
  <img id="img-viewer-img" src="" alt="Preview">
</div>

<?php include 'includes/footer.php'; ?>