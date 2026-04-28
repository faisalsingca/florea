<?php
// manage.php — Admin-only management panel
require_once 'includes/config.php';
requireLogin();
if (!isAdmin()) { header('Location: index.php'); exit; }
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'bulk_restock') {
        $count = 0;
        foreach ($_POST['restock'] ?? [] as $id => $qty) {
            $qty = (int)$qty;
            if ($qty > 0) {
                $db->prepare("UPDATE materials SET quantity = quantity + ? WHERE id=?")->execute([$qty, (int)$id]);
                logAction((int)$id, 'stock_in', $qty, 'Bulk restock from Manage');
                $count++;
            }
        }
        if ($count) $_SESSION['flash'] = "Bulk restock applied to $count material(s).";
        header('Location: manage.php'); exit;
    }

    if ($action === 'adjust') {
        $id     = (int)($_POST['id'] ?? 0);
        $newQty = max(0, (int)($_POST['new_qty'] ?? 0));
        $note   = trim($_POST['adj_note'] ?? 'Manual adjustment');
        if ($id) {
            $old = $db->prepare("SELECT quantity, color_name FROM materials WHERE id=?");
            $old->execute([$id]); $row = $old->fetch();
            $diff = $newQty - (int)$row['quantity'];
            $db->prepare("UPDATE materials SET quantity=? WHERE id=?")->execute([$newQty, $id]);
            logAction($id, 'adjustment', abs($diff), $note . " (set to $newQty)");
            $_SESSION['flash'] = "\"{$row['color_name']}\" adjusted to $newQty rolls.";
        }
        header('Location: manage.php'); exit;
    }
}

$materials = $db->query("SELECT * FROM materials ORDER BY quantity ASC")->fetchAll();

$pageTitle  = 'Manage — Florea';
$activePage = 'manage';
include 'includes/header.php';
?>

<div class="topbar">
  <div class="topbar-left">
    <div class="page-title">Manage</div>
    <div class="page-sub">Quick restock and stock adjustments — Admin only</div>
  </div>
  <div class="topbar-right">
    <div class="date-chip">⚙️ Admin Panel</div>
  </div>
</div>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-success" data-auto-dismiss>✅ <?= htmlspecialchars($_SESSION['flash']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- Bulk restock -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Quick Restock</div>
    <span style="font-size:12px;color:var(--text-hint);">Enter quantities and click Apply All</span>
  </div>
  <form method="POST">
    <input type="hidden" name="action" value="bulk_restock">
    <table>
      <thead>
        <tr><th>Material</th><th>Current Stock</th><th>Min. Stock</th><th>Status</th><th>Add Rolls</th></tr>
      </thead>
      <tbody>
        <?php foreach ($materials as $m):
          $status = getStockStatus((int)$m['quantity'], (int)$m['min_stock']);
          $imgSrc = (!empty($m['image_path']) && file_exists($m['image_path'])) ? htmlspecialchars($m['image_path']) : null;
        ?>
        <tr>
          <td>
            <div class="mat-cell">
              <?php if ($imgSrc): ?>
                <img src="<?= $imgSrc ?>" class="mat-thumb" alt="">
              <?php else: ?>
                <div class="mat-thumb-placeholder">
                  <span class="swatch" style="background:<?= htmlspecialchars($m['hex_color']) ?>;width:18px;height:18px;"></span>
                </div>
              <?php endif; ?>
              <div class="mat-name"><?= htmlspecialchars($m['color_name']) ?></div>
            </div>
          </td>
          <td><strong><?= (int)$m['quantity'] ?></strong> rolls</td>
          <td><?= (int)$m['min_stock'] ?> rolls</td>
          <td><?= statusBadge($status) ?></td>
          <td>
            <input type="number" name="restock[<?= $m['id'] ?>]" min="0" value="0"
                   style="width:80px;height:32px;padding:0 10px;font-size:13px;
                          border:1px solid var(--border-md);border-radius:var(--radius);
                          background:var(--surface);color:var(--text);font-family:inherit;outline:none;">
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div style="padding:16px 22px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;">
      <button class="btn btn-primary" type="submit">✅ Apply restock</button>
    </div>
  </form>
</div>

<!-- Manual adjustment -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Manual Stock Adjustment</div>
    <span style="font-size:12px;color:var(--text-hint);">Set exact quantity for any material</span>
  </div>
  <table>
    <thead>
      <tr><th>Material</th><th>Current</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($materials as $m): ?>
      <tr>
        <td>
          <div class="mat-cell">
            <span class="swatch" style="background:<?= htmlspecialchars($m['hex_color']) ?>;width:14px;height:14px;"></span>
            <?= htmlspecialchars($m['color_name']) ?>
          </div>
        </td>
        <td><?= (int)$m['quantity'] ?> rolls</td>
        <td>
          <button class="btn btn-sm"
            onclick="document.getElementById('adj-id').value=<?= $m['id'] ?>;
                     document.getElementById('adj-current').textContent='Currently: <?= $m['quantity'] ?> rolls';
                     document.getElementById('adj-title').textContent='Adjust — <?= addslashes($m['color_name']) ?>';
                     document.getElementById('adj-new-qty').value=<?= $m['quantity'] ?>;
                     openModal('modal-adj')">Adjust</button>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Adjust Modal -->
<div class="modal-overlay" id="modal-adj">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="adj-title">Adjust stock</div>
      <div class="modal-sub" id="adj-current"></div>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="adjust">
      <input type="hidden" name="id" id="adj-id">
      <div class="form-group">
        <label class="form-label">New quantity (rolls)</label>
        <input class="form-control" type="number" name="new_qty" id="adj-new-qty" min="0" required>
      </div>
      <div class="form-group">
        <label class="form-label">Reason</label>
        <input class="form-control" type="text" name="adj_note" placeholder="e.g. Recount, spoilage…">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-adj')">Cancel</button>
        <button type="submit" class="btn btn-primary">Apply</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>