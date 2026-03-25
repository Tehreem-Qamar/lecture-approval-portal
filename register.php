<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$db = getDB();
$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $deptId = intval($_POST['department_id'] ?? 0);

    if (!$name) $errors[] = 'Full name required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!$deptId) $errors[] = 'Select a department.';

    if (!$errors) {
        $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) { $errors[] = 'Email already registered.'; }
        else {
            $db->prepare("INSERT INTO users (full_name, email, password, department_id) VALUES (?, ?, ?, ?)")
               ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $deptId]);
            setFlash('success', 'Account created. Please sign in.');
            header('Location: login.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Register — <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f5f5f0;--surface:#fff;--border:#e2e0d8;--text:#1a1a18;--muted:#6b6960;--primary:#1e3a5f;--primary-lt:#2a5280;--err:#8b2c2c;--err-bg:#fce8e8;--r:6px;--sh:0 1px 3px rgba(0,0,0,.06)}
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center}
        .box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);width:400px;padding:2rem}
        .brand{text-align:center;margin-bottom:1.5rem}
        .brand h1{font-size:1.15rem;font-weight:700;color:var(--primary)}
        .brand p{font-size:.8rem;color:var(--muted);margin-top:.25rem}
        .fg{margin-bottom:1rem}
        .fg label{display:block;font-size:.8rem;font-weight:600;margin-bottom:.3rem}
        .fg input,.fg select{width:100%;padding:.6rem .75rem;border:1px solid var(--border);border-radius:var(--r);font-family:inherit;font-size:.85rem}
        .fg input:focus,.fg select:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(30,58,95,.1)}
        .btn{width:100%;padding:.6rem;background:var(--primary);color:#fff;border:none;border-radius:var(--r);font-family:inherit;font-size:.85rem;font-weight:600;cursor:pointer}
        .btn:hover{background:var(--primary-lt)}
        .errs{background:var(--err-bg);color:var(--err);padding:.6rem .75rem;border-radius:var(--r);font-size:.8rem;margin-bottom:1rem;list-style:none}
        .errs li::before{content:"• "}
        .sep{border-top:1px solid var(--border);margin:1.25rem 0}
        .link{text-align:center;font-size:.8rem;color:var(--muted)}.link a{color:var(--primary);font-weight:600;text-decoration:none}
    </style>
</head>
<body>
<div class="box">
    <div class="brand"><h1>Create Account</h1><p>Register as faculty</p></div>
    <?php if ($errors): ?><ul class="errs"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="POST">
        <div class="fg"><label>Full Name</label><input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"></div>
        <div class="fg"><label>Email</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
        <div class="fg"><label>Department</label><select name="department_id" required><option value="">— Select —</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>" <?= intval($_POST['department_id'] ?? 0)===$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="fg"><label>Password (min 6 chars)</label><input type="password" name="password" required minlength="6"></div>
        <button class="btn">Create Account</button>
    </form>
    <div class="sep"></div>
    <div class="link">Already registered? <a href="login.php">Sign in</a></div>
</div>
</body>
</html>
