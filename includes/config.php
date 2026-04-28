<?php
// includes/config.php — Database connection & app config

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password
define('DB_NAME', 'florea_inventory');
define('APP_NAME', 'Florea Inventory');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create PDO connection
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;color:#c00;">
                <h2>Database Connection Error</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Make sure XAMPP is running and you have imported <strong>florea_db.sql</strong> via phpMyAdmin.</p>
            </div>');
        }
    }
    return $pdo;
}

// Auth helpers
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function currentUser(): array {
    return [
        'id'        => $_SESSION['user_id']   ?? 0,
        'username'  => $_SESSION['username']  ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role']      ?? '',
    ];
}

// Log an inventory action
function logAction(int $materialId, string $actionType, int $quantity, string $notes = ''): void {
    $db = getDB();
    $userId = $_SESSION['user_id'] ?? 1;
    $stmt = $db->prepare(
        "INSERT INTO activity_log (material_id, user_id, action_type, quantity, notes)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$materialId, $userId, $actionType, $quantity, $notes]);
}

// Status helper
function getStockStatus(int $qty, int $min): string {
    if ($qty === 0)              return 'out';
    if ($qty <= (int)($min * 0.3)) return 'critical';
    if ($qty <= $min)            return 'low';
    return 'ok';
}

function statusBadge(string $status): string {
    $map = [
        'ok'       => ['badge-ok',       'In Stock'],
        'low'      => ['badge-low',      'Low Stock'],
        'critical' => ['badge-critical', 'Critical'],
        'out'      => ['badge-out',      'Out of Stock'],
    ];
    [$cls, $label] = $map[$status] ?? ['badge-ok', 'In Stock'];
    return "<span class=\"badge $cls\">$label</span>";
}