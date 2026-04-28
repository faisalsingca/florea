<?php
// log.php — Activity Log
require_once 'includes/config.php';
requireLogin();
$db = getDB();

$filterType = $_GET['type'] ?? 'all';
$page       = max(1, (int)($_GET['p'] ?? 1));
$perPage    = 30;
$offset     = ($page - 1) * $perPage;

$sql    = "SELECT l.*, m.color_name, m.hex_color, m.image_path, u.full_name
           FROM activity_log l
           JOIN materials m ON l.material_id = m.id
           JOIN users u ON l.user_id = u.id
           WHERE 1=1";
$params = [];
if ($filterType !== 'all') { $sql .= " AND l.action_type = ?"; $params[] = $filterType; }

$countSql = str_replace("l.*, m.color_name, m.hex_color, m.image_path, u.full_name","COUNT(*)",$sql);
$cs = $db->prepare($countSql); $cs->execute($params);
$totalRows  = (int)$cs->fetchColumn();
$totalPages = (int)ceil($totalRows / $perPage);

$sql .= " ORDER BY l.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql); $stmt->execute($params);
$logs = $stmt->fetchAll();

$iconMap = [
    'stock_in'   => ['icon'=>'↑','cls'=>'log-icon-in',  'label'=>'Stock In'],
    'stock_out'  => ['icon'=>'↓','cls'=>'log-icon-out', 'label'=>'Stock Out'],
    'adjustment' => ['icon'=>'~','cls'=>'log-icon-adj', 'label'=>'Adjustment'],
    'added'      => ['icon'=>'+','cls'=>'log-icon-add', 'label'=>'Added'],
    'edited'     => ['icon'=>'✎','cls'=>'log-icon-adj', 'label'=>'Edited'],
    'deleted'    => ['icon'=>'×','cls'=>'log-icon-out', 'label'=>'Deleted'],
];

$pageTitle  = 'Activity Log — Florea';
$activePage = 'log';
include 'includes/header.php';
?>

<div class="topbar">
  <div class="topbar-left">
    <div class="page-title">Activity Log</div>
    <div class="page-sub">All stock movements, additions, and adjustments</div>
  </div>
  <div class="topbar-right">
    <div class="date-chip">📋 <?= $totalRows ?> total entries</div>
  </div>
</div>

<div class="log-filters">
  <?php
  $types = ['all'=>'All','stock_in'=>'Stock In','stock_out'=>'Stock Out','adjustment'=>'Adjustment','added'=>'Added','edited'=>'Edited'];
  foreach ($types as $k => $v): ?>
    <a href="?type=<?= $k ?>" class="filter-pill <?= $filterType===$k?'active':'' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php if (empty($logs)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📋</div>
      <p>No log entries found for this filter.</p>
    </div>
  <?php else: ?>
  <div class="log-list">
    <?php foreach ($logs as $l):
      $info  = $iconMap[$l['action_type']] ?? ['icon'=>'•','cls'=>'log-icon-adj','label'=>$l['action_type']];
      $isIn  = in_array($l['action_type'], ['stock_in','added']);
      $isOut = in_array($l['action_type'], ['stock_out','deleted']);
      $qtyColor = $isIn ? 'log-qty-in' : ($isOut ? 'log-qty-out' : 'log-qty-adj');
      $qtySign  = $isIn ? '+' : ($isOut ? '-' : '~');
      $imgSrc   = (!empty($l['image_path']) && file_exists($l['image_path'])) ? htmlspecialchars($l['image_path']) : null;
    ?>
    <div class="log-entry">
      <div class="log-icon <?= $info['cls'] ?>" style="font-size:15px;font-weight:600;"><?= $info['icon'] ?></div>
      <div style="margin-right:10px;">
        <?php if ($imgSrc): ?>
          <img src="<?= $imgSrc ?>" style="width:36px;height:36px;border-radius:8px;object-fit:cover;border:1px solid var(--border-md);" alt="">
        <?php else: ?>
          <span class="swatch" style="background:<?= htmlspecialchars($l['hex_color']) ?>;width:18px;height:18px;margin-top:9px;display:block;"></span>
        <?php endif; ?>
      </div>
      <div class="log-meta">
        <div class="log-desc">
          <strong style="font-weight:600;"><?= htmlspecialchars($l['color_name']) ?></strong>
          — <?= htmlspecialchars($l['notes'] ?: $info['label']) ?>
        </div>
        <div class="log-time">
          <?= date('M j, Y · g:i A', strtotime($l['created_at'])) ?>
          &nbsp;·&nbsp; by <strong><?= htmlspecialchars($l['full_name']) ?></strong>
        </div>
      </div>
      <?php if ($l['quantity'] > 0): ?>
        <div class="log-qty <?= $qtyColor ?>"><?= $qtySign ?><?= (int)$l['quantity'] ?> rolls</div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:center;gap:8px;margin-top:1.25rem;">
  <?php for ($i=1; $i<=$totalPages; $i++): ?>
    <a href="?type=<?= urlencode($filterType) ?>&p=<?= $i ?>"
       class="btn btn-sm <?= $i===$page?'btn-primary':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>