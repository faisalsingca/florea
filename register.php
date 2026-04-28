<?php
// register.php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username']  ?? '');
    $password = trim($_POST['password']  ?? '');
    $confirm  = trim($_POST['confirm']   ?? '');
    $role     = $_POST['role'] ?? 'manager';

    if (!$fullName || !$username || !$password || !$confirm) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, ['admin', 'manager'])) {
        $error = 'Invalid role selected.';
    } else {
        $db = getDB();

        // Check if username already exists
        $check = $db->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $check->execute([$username]);
        if ($check->fetch()) {
            $error = 'Username already taken. Please choose another.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare(
                "INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$username, $hash, $fullName, $role]);
            $success = 'Account created! You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — Florea Inventory</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .role-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 1rem; }
  .role-card {
    padding: 12px; border: 0.5px solid var(--border-md); border-radius: var(--radius);
    cursor: pointer; transition: all 0.15s; text-align: left; background: var(--surface);
    display: flex; align-items: flex-start; gap: 10px;
  }
  .role-card:hover { background: var(--gray-50); }
  .role-card input[type=radio] { margin-top: 3px; accent-color: var(--pink-400); }
  .role-card-title { font-size: 13px; font-weight: 500; color: var(--text); }
  .role-card-desc  { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
  .role-card.selected { border-color: var(--pink-400); background: var(--pink-50); }
  .success-msg {
    background: var(--green-50); color: var(--green-800);
    border: 0.5px solid var(--green-100); border-radius: var(--radius);
    padding: 10px 14px; font-size: 13px; margin-bottom: 1rem; text-align: left;
  }
  .divider { display: flex; align-items: center; gap: 10px; margin: 1.2rem 0; }
  .divider span { flex: 1; height: 0.5px; background: var(--border-md); }
  .divider p { font-size: 11px; color: var(--text-muted); white-space: nowrap; }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">Florea</div>
    <div class="login-tagline">Create an account</div>

    <?php if ($error): ?>
      <div class="login-error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="success-msg">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" action="register.php">

      <div class="form-group">
        <label class="form-label">Full name</label>
        <input class="form-control" type="text" name="full_name"
               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
               placeholder="e.g. Maria Santos" required>
      </div>

      <div class="form-group">
        <label class="form-label">Username</label>
        <input class="form-control" type="text" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               placeholder="e.g. maria" required>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-control" type="password" name="password"
               placeholder="Min. 6 characters" required>
      </div>

      <div class="form-group">
        <label class="form-label">Confirm password</label>
        <input class="form-control" type="password" name="confirm"
               placeholder="Repeat your password" required>
      </div>

      <div class="form-group">
        <label class="form-label">Role</label>
        <div class="role-cards">
          <label class="role-card <?= (($_POST['role'] ?? 'manager') === 'admin') ? 'selected' : '' ?>">
            <input type="radio" name="role" value="admin"
                   <?= (($_POST['role'] ?? 'manager') === 'admin') ? 'checked' : '' ?>>
            <div>
              <div class="role-card-title">👑 Admin</div>
              <div class="role-card-desc">Full access</div>
            </div>
          </label>
          <label class="role-card <?= (($_POST['role'] ?? 'manager') === 'manager') ? 'selected' : '' ?>">
            <input type="radio" name="role" value="manager"
                   <?= (($_POST['role'] ?? 'manager') === 'manager') ? 'checked' : '' ?>>
            <div>
              <div class="role-card-title">📋 Manager</div>
              <div class="role-card-desc">View & restock</div>
            </div>
          </label>
        </div>
      </div>

      <button class="btn btn-primary" type="submit">Create account</button>
    </form>
    <?php endif; ?>

    <div class="divider">
      <span></span><p>already have an account?</p><span></span>
    </div>
    <a href="login.php" style="display:block;text-align:center;font-size:13px;color:var(--pink-600);text-decoration:none;font-weight:500;">
      ← Back to login
    </a>

  </div>
</div>

<script>
// Highlight selected role card
document.querySelectorAll('.role-card input[type=radio]').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
    this.closest('.role-card').classList.add('selected');
  });
});
</script>
</body>
</html>