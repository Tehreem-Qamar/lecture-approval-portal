<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Sign In — <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f5f5f0;--surface:#fff;--border:#e2e0d8;--text:#1a1a18;--muted:#6b6960;--primary:#1e3a5f;--primary-lt:#2a5280;--err:#8b2c2c;--err-bg:#fce8e8;--r:6px;--sh:0 1px 3px rgba(0,0,0,.06)}
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center}
        .box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);width:380px;padding:2rem}
        .brand{text-align:center;margin-bottom:1.5rem}
        .brand h1{font-size:1.15rem;font-weight:700;color:var(--primary)}
        .brand p{font-size:.8rem;color:var(--muted);margin-top:.25rem}
        .fg{margin-bottom:1rem}
        .fg label{display:block;font-size:.8rem;font-weight:600;margin-bottom:.3rem}
        .fg input{width:100%;padding:.6rem .75rem;border:1px solid var(--border);border-radius:var(--r);font-family:inherit;font-size:.85rem}
        .fg input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(30,58,95,.1)}
        .btn{width:100%;padding:.6rem;background:var(--primary);color:#fff;border:none;border-radius:var(--r);font-family:inherit;font-size:.85rem;font-weight:600;cursor:pointer}
        .btn:hover{background:var(--primary-lt)}
        .err{background:var(--err-bg);color:var(--err);padding:.5rem .75rem;border-radius:var(--r);font-size:.8rem;margin-bottom:1rem}
        .sep{border-top:1px solid var(--border);margin:1.25rem 0}
        .link{text-align:center;font-size:.8rem;color:var(--muted)}
        .link a{color:var(--primary);font-weight:600;text-decoration:none}
    </style>
</head>
<body>
<div class="box">
    <div class="brand"><h1><?= SITE_NAME ?></h1><p>Sign in to track lecture reviews</p></div>
    <?php if ($error): ?><div class="err"><?= $error ?></div><?php endif; ?>
    <form method="POST">
        <div class="fg"><label>Email</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
        <div class="fg"><label>Password</label><input type="password" name="password" required></div>
        <button class="btn">Sign In</button>
    </form>
    <div class="sep"></div>
    <div class="link">No account? <a href="register.php">Register as faculty</a></div>
</div>
</body>
</html>
