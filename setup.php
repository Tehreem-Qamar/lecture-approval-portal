<?php
require_once 'includes/config.php';
$pw = 'password123';
echo "<pre style='font-family:monospace;padding:2rem;max-width:600px;margin:2rem auto;line-height:1.8'>";
echo "=== Lecture Approval Portal — Setup ===\n\n";
try {
    $db = getDB();
    echo "[OK] Database connected.\n";
} catch (Exception $e) { echo "[FAIL] " . $e->getMessage() . "\n</pre>"; exit; }

$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('users', $tables)) {
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE password LIKE '%placeholder%'");
    $stmt->execute([$hash]);
    echo "[OK] Passwords set to: {$pw}\n\n";
    echo "--- Users ---\n";
    foreach ($db->query("SELECT email, role FROM users ORDER BY role")->fetchAll() as $u)
        printf("  %-30s [%s]\n", $u['email'], $u['role']);
} else {
    echo "[WARN] Import database.sql first via phpMyAdmin.\n";
}
if (!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads', 0755, true);
echo "\n[OK] Ready.\n";
echo "\nLogin: " . BASE_URL . "login.php\n";
echo "Admin: admin@juw.edu.pk / {$pw}\n";
echo "\n** Delete this file after setup **\n</pre>";
