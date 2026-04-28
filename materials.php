<?php
// materials.php
require_once 'includes/config.php';
requireLogin();
$db = getDB();

// ── Image upload helper ───────────────────────────────────────
function handleImageUpload(string $inputName): ?string {
    if (empty($_FILES[$inputName]['tmp_name'])) return null;

    $file     = $_FILES[$inputName];
    $allowed  = ['image/jpeg','image/png','image/webp','image/gif'];
    $maxSize  = 10 * 1024 * 1024; // 10MB

    if (!in_array($file['type'], $allowed))          return null;
    if ($file['size'] > $maxSize)                    return null;
    if ($file['error'] !== UPLOAD_ERR_OK)            return null;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'mat_' . uniqid() . '.' . strtolower($ext);
    $dir      = 'uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $dest = $dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) return $dest;
    return null;
}

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add (admin only)
    if ($action === 'add' && isAdmin()) {
        $colorName = trim($_POST['color_name'] ?? '');
        $hexColor  = trim($_POST['hex_color']  ?? '#F2C4CE');
        $quantity  = max(0, (int)($_POST['quantity']  ?? 0));
        $minStock  = max(1, (int)($_POST['min_stock'] ?? 5));
        $notes     = trim($_POST['notes'] ?? '');
        $imgPath   = handleImageUpload('photo_file');

        if ($colorName) {
            $stmt = $db->prepare(
                "INSERT INTO materials (color_name, hex_color, quantity, min_stock, notes, image_path)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$colorName, $hexColor, $quantity, $minStock, $notes, $imgPath]);
            $newId = $db->lastInsertId();
            if ($quantity > 0) logAction($newId, 'added', $quantity, 'Initial stock entry');
            $_SESSION['flash'] = "\"$colorName\" added successfully.";
        }
    }

    // Edit (admin only)
    if ($action === 'edit' && isAdmin()) {
        $id        = (int)($_POST['id'] ?? 0);
        $colorName = trim($_POST['color_name'] ?? '');
        $hexColor  = trim($_POST['hex_color']  ?? '#F2C4CE');
        $minStock  = max(1, (int)($_POST['min_stock'] ?? 5));
        $notes     = trim($_POST['notes'] ?? '');

        if ($id && $colorName) {
            $db->prepare("UPDATE materials SET color_name=?, hex_color=?, min_stock=?, notes=? WHERE id=?")
               ->execute([$colorName, $hexColor, $minStock, $notes, $id]);
            logAction($id, 'edited', 0, 'Material details updated');
            $_SESSION['flash'] = "Material updated.";
        }
    }

    // Upload / replace photo — BOTH admin and manager
    if ($action === 'upload_photo') {
        $id      = (int)($_POST['id'] ?? 0);
        $imgPath = handleImageUpload('photo_file_quick');

        if ($id && $imgPath) {
            // Delete old image file if exists
            $old = $db->prepare("SELECT image_path FROM materials WHERE id=?");
            $old->execute([$id]);
            $oldRow = $old->fetch();
            if (!empty($oldRow['image_path']) && file_exists($oldRow['image_path'])) {
                @unlink($oldRow['image_path']);
            }
            $db->prepare("UPDATE materials SET image_path=? WHERE id=?")->execute([$imgPath, $id]);
            logAction($id, 'edited', 0, 'Photo updated');
            $_SESSION['flash'] = "Photo updated successfully.";
        } else {
            $_SESSION['flash_error'] = "Could not upload photo. Check file type (JPG/PNG/WEBP) and size (max 10MB).";
        }
    }

    // Delete (admin only)
    if ($action === 'delete' && isAdmin()) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $mat = $db->prepare("SELECT color_name, image_path FROM materials WHERE id=?");
            $mat->execute([$id]);
            $row = $mat->fetch();
            if (!empty($row['image_path']) && file_exists($row['image_path'])) @unlink($row['image_path']);
            $db->prepare("DELETE FROM materials WHERE id=?")->execute([$id]);
            $_SESSION['flash'] = "\"".($row['color_name'] ?? '')."\" deleted.";
        }
    }

    // Restock (admin + manager)
    if ($action === 'restock') {
        $id   = (int)($_POST['id'] ?? 0);
        $qty  = max(1, (int)($_POST['restock_qty'] ?? 0));
        $note = trim($_POST['restock_note'] ?? 'Manual restock');
        if ($id && $qty) {
            $db->prepare("UPDATE materials SET quantity = quantity + ? WHERE id=?")->execute([$qty, $id]);
            logAction($id, 'stock_in', $qty, $note);
            $_SESSION['flash'] = "Restocked $qty rolls.";
        }
    }

    // Use (admin + manager)
    if ($action === 'use') {
        $id   = (int)($_POST['id'] ?? 0);
        $qty  = max(1, (int)($_POST['use_qty'] ?? 0));
        $note = trim($_POST['use_note'] ?? 'Used for order');
        if ($id && $qty) {
            $db->prepare("UPDATE materials SET quantity = GREATEST(0, quantity - ?) WHERE id=?")->execute([$qty, $id]);
            logAction($id, 'stock_out', $qty, $note);
            $_SESSION['flash'] = "Deducted $qty rolls.";
        }
    }

    header('Location: materials.php' . (!empty($_GET['status']) ? '?status='.urlencode($_GET['status']) : ''));
    exit;
}

// ── Fetch ─────────────────────────────────────────────────────
$search       = trim($_GET['q'] ?? '');
$filterStatus = $_GET['status'] ?? 'all';
$sql    = "SELECT * FROM materials WHERE 1=1";
$params = [];

if ($search) { $sql .= " AND color_name LIKE ?"; $params[] = "%$search%"; }
if ($filterStatus === 'low')      $sql .= " AND quantity > FLOOR(min_stock*0.3) AND quantity <= min_stock AND quantity > 0";
elseif ($filterStatus === 'critical') $sql .= " AND quantity > 0 AND quantity <= FLOOR(min_stock*0.3)";
elseif ($filterStatus === 'out')  $sql .= " AND quantity = 0";
elseif ($filterStatus === 'ok')   $sql .= " AND quantity > min_stock";

$sql .= " ORDER BY color_name ASC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$materials = $stmt->fetchAll();

$pageTitle  = 'Materials — Florea';
$activePage = 'materials';
include 'includes/header.php';
?>

<!-- Global image viewer -->
<div id="img-viewer">
  <img id="img-viewer-img" src="" alt="Preview">
</div>

<!-- Top bar -->
<div class="topbar">
  <div class="topbar-left">
    <div class="page-title">Materials</div>
    <div class="page-sub">Fuzzy wire inventory — all colors and stock levels</div>
  </div>
  <div class="topbar-right">
    <?php if (isAdmin()): ?>
      <button class="btn btn-primary" onclick="openModal('modal-add')">🌸 Add material</button>
    <?php endif; ?>
  </div>
</div>

<!-- Flash -->
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-success" data-auto-dismiss>✅ <?= htmlspecialchars($_SESSION['flash']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
  <div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($_SESSION['flash_error']) ?></div>
  <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<!-- Filters + Search -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:1.25rem;">
  <div class="log-filters" style="margin-bottom:0;">
    <?php foreach(['all'=>'All','ok'=>'In Stock','low'=>'Low','critical'=>'Critical','out'=>'Out of Stock'] as $k=>$v): ?>
      <a href="?status=<?= $k ?>&q=<?= urlencode($search) ?>"
         class="filter-pill <?= $filterStatus===$k?'active':'' ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <form method="GET">
    <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
    <div class="search-wrap">
      <input class="search-input" type="text" name="q"
             value="<?= htmlspecialchars($search) ?>" placeholder="Search color…">
    </div>
  </form>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Fuzzy Wire Inventory</div>
    <span style="font-size:12px;color:var(--text-hint);"><?= count($materials) ?> item<?= count($materials)!==1?'s':'' ?></span>
  </div>

  <?php if (empty($materials)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">🌿</div>
      <p>No materials found. Try adjusting your search or filter.</p>
    </div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Color</th>
        <th>On Hand</th>
        <th>Min. Stock</th>
        <th>Level</th>
        <th>Status</th>
        <th>Notes</th>
        <th>Updated</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($materials as $m):
        $status = getStockStatus((int)$m['quantity'], (int)$m['min_stock']);
        $pct    = $m['min_stock'] > 0 ? min(100, round($m['quantity'] / $m['min_stock'] * 100)) : 100;
        $pCls   = ['ok'=>'p-ok','low'=>'p-low','critical'=>'p-critical','out'=>'p-out'][$status];
        $cn     = addslashes(htmlspecialchars($m['color_name']));
        $imgSrc = (!empty($m['image_path']) && file_exists($m['image_path'])) ? htmlspecialchars($m['image_path']) : null;
      ?>
      <tr>
        <!-- Material name + thumbnail -->
        <td>
          <div class="mat-cell">
            <?php if ($imgSrc): ?>
              <img src="<?= $imgSrc ?>" class="mat-thumb" style="cursor:zoom-in;"
                   onclick="openImageViewer('<?= $imgSrc ?>')"
                   alt="<?= htmlspecialchars($m['color_name']) ?>">
            <?php else: ?>
              <div class="mat-thumb-placeholder" title="No photo yet"
                   onclick="document.getElementById('photo-file-quick-<?= $m['id'] ?>').click()"
                   style="cursor:pointer;" title="Click to upload photo">
                <span class="swatch" style="background:<?= htmlspecialchars($m['hex_color']) ?>;width:20px;height:20px;"></span>
              </div>
            <?php endif; ?>
            <div>
              <div class="mat-name"><?= htmlspecialchars($m['color_name']) ?></div>
              <div class="mat-sub">
                <span class="swatch" style="background:<?= htmlspecialchars($m['hex_color']) ?>"></span>
                <?= htmlspecialchars($m['hex_color']) ?>
              </div>
            </div>
          </div>
        </td>
        <td><strong><?= (int)$m['quantity'] ?></strong> rolls</td>
        <td><?= (int)$m['min_stock'] ?> rolls</td>
        <td>
          <div class="progress-wrap">
            <div class="progress-bar <?= $pCls ?>" style="width:<?= $pct ?>%"></div>
          </div>
          <span style="font-size:11px;color:var(--text-hint);margin-left:5px;"><?= $pct ?>%</span>
        </td>
        <td><?= statusBadge($status) ?></td>
        <td style="font-size:12px;color:var(--text-muted);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
          <?= htmlspecialchars($m['notes'] ?: '—') ?>
        </td>
        <td style="font-size:12px;color:var(--text-hint);"><?= date('M j', strtotime($m['updated_at'])) ?></td>
        <td>
          <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">

            <!-- Use -->
            <button class="btn btn-sm btn-ghost"
              onclick="document.getElementById('use-id').value=<?= $m['id'] ?>;
                       document.getElementById('use-title').textContent='Use — <?= $cn ?>';
                       document.getElementById('use-avail').textContent='(<?= $m['quantity'] ?> rolls available)';
                       openModal('modal-use')">Use</button>

            <!-- Restock -->
            <button class="btn btn-sm btn-sage"
              onclick="document.getElementById('rs-id').value=<?= $m['id'] ?>;
                       document.getElementById('rs-title').textContent='Restock — <?= $cn ?>';
                       openModal('modal-restock')">+ Restock</button>

            <!-- Update photo — BOTH admin and manager -->
            <button class="btn btn-sm btn-photo"
              onclick="document.getElementById('qp-id').value=<?= $m['id'] ?>;
                       document.getElementById('qp-title').textContent='Update Photo — <?= $cn ?>';
                       document.getElementById('photo-preview-quick').style.display='none';
                       document.getElementById('photo-file-quick').value='';
                       openModal('modal-photo')">📷 Photo</button>

            <?php if (isAdmin()): ?>
            <!-- Edit -->
            <button class="btn btn-sm"
              onclick="document.getElementById('edit-id').value=<?= $m['id'] ?>;
                       document.getElementById('edit-color').value='<?= $cn ?>';
                       document.getElementById('edit-hex').value='<?= $m['hex_color'] ?>';
                       document.getElementById('edit-min').value=<?= $m['min_stock'] ?>;
                       document.getElementById('edit-notes').value='<?= addslashes($m['notes']) ?>';
                       document.getElementById('hex-preview-edit').style.background='<?= $m['hex_color'] ?>';
                       openModal('modal-edit')">Edit</button>

            <!-- Delete -->
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $m['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit"
                data-confirm="Delete <?= htmlspecialchars($m['color_name']) ?>? This cannot be undone.">✕</button>
            </form>
            <?php endif; ?>

          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<!-- ══════════════════════════════════════════════════════════
     MODALS
     ══════════════════════════════════════════════════════════ -->

<!-- Update Photo Modal (Admin + Manager) -->
<div class="modal-overlay" id="modal-photo">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="qp-title">Update Photo</div>
      <div class="modal-sub">JPG, PNG or WEBP · Max 10MB</div>
    </div>
    <form method="POST" action="materials.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload_photo">
      <input type="hidden" name="id" id="qp-id">
      <div class="form-group">
        <div class="upload-zone" onclick="document.getElementById('photo-file-quick').click()">
          <input type="file" id="photo-file-quick" name="photo_file_quick" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="upload-zone-icon">📷</div>
          <div class="upload-zone-text">Click to browse or drag & drop<br><small>JPG, PNG, WEBP, GIF — up to 10MB</small></div>
          <img id="photo-preview-quick" class="upload-preview" src="" alt="Preview">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-photo')">Cancel</button>
        <button type="submit" class="btn btn-primary">📷 Save photo</button>
      </div>
    </form>
  </div>
</div>

<!-- Restock Modal -->
<div class="modal-overlay" id="modal-restock">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="rs-title">Restock</div>
      <div class="modal-sub">Add incoming rolls to stock</div>
    </div>
    <form method="POST" action="materials.php">
      <input type="hidden" name="action" value="restock">
      <input type="hidden" name="id" id="rs-id">
      <div class="form-group">
        <label class="form-label">Rolls to add</label>
        <input class="form-control" type="number" name="restock_qty" min="1" placeholder="e.g. 10" required>
      </div>
      <div class="form-group">
        <label class="form-label">Supplier / notes</label>
        <input class="form-control" type="text" name="restock_note" placeholder="e.g. Shopee order #123">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-restock')">Cancel</button>
        <button type="submit" class="btn btn-primary">Confirm restock</button>
      </div>
    </form>
  </div>
</div>

<!-- Use Modal -->
<div class="modal-overlay" id="modal-use">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="use-title">Use material</div>
      <div class="modal-sub" id="use-avail"></div>
    </div>
    <form method="POST" action="materials.php">
      <input type="hidden" name="action" value="use">
      <input type="hidden" name="id" id="use-id">
      <div class="form-group">
        <label class="form-label">Rolls to deduct</label>
        <input class="form-control" type="number" name="use_qty" min="1" placeholder="e.g. 2" required>
      </div>
      <div class="form-group">
        <label class="form-label">Reason / order reference</label>
        <input class="form-control" type="text" name="use_note" placeholder="e.g. Order #14 custom bouquet">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-use')">Cancel</button>
        <button type="submit" class="btn btn-primary">Confirm</button>
      </div>
    </form>
  </div>
</div>

<?php if (isAdmin()): ?>
<!-- Add Material Modal -->
<div class="modal-overlay" id="modal-add">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Add material</div>
      <div class="modal-sub">Add a new fuzzy wire color to inventory</div>
    </div>
    <form method="POST" action="materials.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Color name</label>
        <input class="form-control" type="text" name="color_name" placeholder="e.g. Blush Pink" required>
      </div>
      <div class="form-row-2">
        <div class="form-group">
          <label class="form-label">Hex color</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input class="form-control" type="text" name="hex_color" id="hex_color" value="#F2C4CE" maxlength="7" placeholder="#F2C4CE">
            <span id="hex-preview" style="width:34px;height:34px;border-radius:50%;background:#F2C4CE;border:1.5px solid var(--border-md);flex-shrink:0;"></span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Initial qty (rolls)</label>
          <input class="form-control" type="number" name="quantity" min="0" value="0">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Min. stock threshold</label>
        <input class="form-control" type="number" name="min_stock" min="1" value="5">
      </div>
      <div class="form-group">
        <label class="form-label">Notes (optional)</label>
        <input class="form-control" type="text" name="notes" placeholder="Best seller, seasonal…">
      </div>
      <div class="form-group">
        <label class="form-label">Photo (optional)</label>
        <div class="upload-zone" onclick="document.getElementById('photo-file').click()">
          <input type="file" id="photo-file" name="photo_file" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="upload-zone-icon">🌸</div>
          <div class="upload-zone-text">Click to upload a photo<br><small>JPG, PNG, WEBP — up to 10MB</small></div>
          <img id="photo-preview" class="upload-preview" src="" alt="Preview">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-add')">Cancel</button>
        <button type="submit" class="btn btn-primary">🌿 Add material</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Material Modal -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit material</div>
      <div class="modal-sub">Update color details and threshold</div>
    </div>
    <form method="POST" action="materials.php">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="form-group">
        <label class="form-label">Color name</label>
        <input class="form-control" type="text" name="color_name" id="edit-color" required>
      </div>
      <div class="form-row-2">
        <div class="form-group">
          <label class="form-label">Hex color</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input class="form-control" type="text" name="hex_color" id="edit-hex" maxlength="7">
            <span id="hex-preview-edit" style="width:34px;height:34px;border-radius:50%;background:#F2C4CE;border:1.5px solid var(--border-md);flex-shrink:0;"></span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Min. stock</label>
          <input class="form-control" type="number" name="min_stock" id="edit-min" min="1">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <input class="form-control" type="text" name="notes" id="edit-notes">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="closeModal('modal-edit')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save changes</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>