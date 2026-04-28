<?php
// login.php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header('Location: index.php'); exit;
        } else { $error = 'Invalid username or password.'; }
    } else { $error = 'Please fill in all fields.'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in — Florea</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Decorative petals -->
<div style="position:fixed;top:5%;left:3%;font-size:90px;opacity:0.07;pointer-events:none;user-select:none;transform:rotate(-20deg);">🌸</div>
<div style="position:fixed;bottom:8%;right:4%;font-size:110px;opacity:0.07;pointer-events:none;user-select:none;transform:rotate(15deg);">🌺</div>
<div style="position:fixed;top:40%;left:1%;font-size:60px;opacity:0.05;pointer-events:none;user-select:none;transform:rotate(30deg);">🌷</div>

<div class="login-wrap">
  <div class="login-card">
    <div class="login-icon">🌸</div>
    <div class="login-logo">Florea</div>
    <div class="login-tagline">Inventory System</div>

    <?php if ($error): ?>
      <div class="login-error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input class="form-control" type="text" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               placeholder="Enter your username" autocomplete="username" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-control" type="password" name="password"
               placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary" type="submit">Sign in →</button>
    </form>

    <div style="margin:1.25rem 0;display:flex;align-items:center;gap:10px;">
      <span style="flex:1;height:0.5px;background:var(--border-md);"></span>
      <span style="font-size:11px;color:var(--text-muted);">no account yet?</span>
      <span style="flex:1;height:0.5px;background:var(--border-md);"></span>
    </div>
    <a href="register.php"
       style="display:block;text-align:center;padding:9px;font-size:13px;font-weight:500;
              color:var(--pink-600);border:0.5px solid var(--border-md);border-radius:var(--radius);
              text-decoration:none;transition:background 0.15s;"
       onmouseover="this.style.background='var(--pink-50)'"
       onmouseout="this.style.background='transparent'">
      Create an account →
    </a>
  </div>
</div>
</body>
</html>