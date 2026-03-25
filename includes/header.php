<?php $user = currentUser(); $flash = getFlash(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#f5f5f0; --surface:#fff; --surface-alt:#fafaf7; --border:#e2e0d8; --text:#1a1a18; --muted:#6b6960; --primary:#1e3a5f; --primary-lt:#2a5280; --accent:#c8a84e; --accent-lt:#f0e6c8; --ok:#2d6a4f; --ok-bg:#eaf5ee; --warn:#b8860b; --warn-bg:#fef9e7; --err:#8b2c2c; --err-bg:#fce8e8; --info:#1e3a5f; --info-bg:#e8eef5; --r:6px; --sh:0 1px 3px rgba(0,0,0,.06); }
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:var(--primary);color:#fff;padding:0 2rem;height:56px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
        .topbar-brand{font-weight:700;font-size:1.05rem;letter-spacing:-.02em;display:flex;align-items:center;gap:.5rem}
        .topbar-nav{display:flex;gap:.25rem;align-items:center}
        .topbar-nav a{color:rgba(255,255,255,.7);text-decoration:none;padding:.4rem .75rem;border-radius:var(--r);font-size:.85rem;font-weight:500;transition:.15s}
        .topbar-nav a:hover,.topbar-nav a.active{color:#fff;background:rgba(255,255,255,.12)}
        .topbar-user{display:flex;align-items:center;gap:.75rem;font-size:.85rem}
        .role-badge{background:var(--accent);color:var(--primary);padding:.15rem .5rem;border-radius:3px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
        .topbar-user a{color:rgba(255,255,255,.7);text-decoration:none;font-size:.8rem}
        .topbar-user a:hover{color:#fff}
        .page-wrap{max-width:1100px;margin:0 auto;padding:1.5rem 2rem 3rem}
        .page-title{font-size:1.35rem;font-weight:700;letter-spacing:-.02em;margin-bottom:1.25rem;color:var(--primary)}
        .card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);padding:1.25rem 1.5rem;margin-bottom:1rem}
        .card-header{font-weight:600;font-size:.95rem;margin-bottom:.75rem;display:flex;align-items:center;justify-content:space-between}
        .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;margin-bottom:1.5rem}
        .stat-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:1rem 1.25rem;box-shadow:var(--sh)}
        .stat-val{font-size:1.6rem;font-weight:700;color:var(--primary);font-family:'JetBrains Mono',monospace}
        .stat-lbl{font-size:.75rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-top:.15rem}
        table{width:100%;border-collapse:collapse;font-size:.85rem}
        th{text-align:left;padding:.6rem .75rem;background:var(--surface-alt);border-bottom:2px solid var(--border);font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
        td{padding:.65rem .75rem;border-bottom:1px solid var(--border);vertical-align:middle}
        tr:hover td{background:var(--surface-alt)}
        .badge{display:inline-block;padding:.2rem .55rem;border-radius:3px;font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
        .badge-sent{background:var(--info-bg);color:var(--info)}
        .badge-approved{background:var(--ok-bg);color:var(--ok)}
        .badge-revision_needed{background:var(--err-bg);color:var(--err)}
        .form-group{margin-bottom:1rem}
        .form-group label{display:block;font-size:.8rem;font-weight:600;margin-bottom:.3rem}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:.55rem .75rem;border:1px solid var(--border);border-radius:var(--r);font-family:inherit;font-size:.85rem;background:var(--surface);transition:.15s}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(30,58,95,.1)}
        .form-group textarea{resize:vertical;min-height:80px}
        .btn{display:inline-flex;align-items:center;gap:.35rem;padding:.5rem 1rem;border:1px solid transparent;border-radius:var(--r);font-family:inherit;font-size:.8rem;font-weight:600;cursor:pointer;text-decoration:none;transition:.15s}
        .btn-primary{background:var(--primary);color:#fff}.btn-primary:hover{background:var(--primary-lt)}
        .btn-ok{background:var(--ok);color:#fff}.btn-ok:hover{opacity:.9}
        .btn-err{background:var(--err);color:#fff}.btn-err:hover{opacity:.9}
        .btn-outline{background:transparent;border-color:var(--border);color:var(--text)}.btn-outline:hover{background:var(--surface-alt)}
        .btn-sm{padding:.3rem .65rem;font-size:.75rem}
        .flash{padding:.65rem 1rem;border-radius:var(--r);margin-bottom:1rem;font-size:.85rem;font-weight:500}
        .flash-success{background:var(--ok-bg);color:var(--ok);border:1px solid #b7dfc5}
        .flash-error{background:var(--err-bg);color:var(--err);border:1px solid #f0c0c0}
        .flash-info{background:var(--info-bg);color:var(--info);border:1px solid #b8cde0}
        .text-muted{color:var(--muted)}.text-sm{font-size:.8rem}.mt-1{margin-top:.5rem}.mb-1{margin-bottom:.5rem}
        .flex-between{display:flex;justify-content:space-between;align-items:center}
        .course-tag{display:inline-block;background:var(--accent-lt);color:var(--primary);padding:.15rem .45rem;border-radius:3px;font-size:.72rem;font-weight:600;font-family:'JetBrains Mono',monospace}
        .empty-state{text-align:center;padding:2.5rem 1rem;color:var(--muted);font-size:.9rem}
        .filter-bar{display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center}
        .filter-bar select{padding:.4rem .65rem;border:1px solid var(--border);border-radius:var(--r);font-family:inherit;font-size:.8rem;background:var(--surface)}
        .notif-dot{position:absolute;top:-5px;right:-5px;background:#e24b4a;color:#fff;font-size:.6rem;font-weight:700;padding:1px 4px;border-radius:8px;min-width:14px;text-align:center;line-height:1.3}
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-brand">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <?= SITE_NAME ?>
    </div>
    <?php if ($user): ?>
    <div class="topbar-nav">
        <?php if (in_array($user['role'], ['lecturer','chairperson','dean'])): ?>
            <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>">My Lectures</a>
            <a href="send.php" class="<?= basename($_SERVER['PHP_SELF'])==='send.php'?'active':'' ?>">Send for Review</a>
            <a href="my_reviews.php" class="<?= basename($_SERVER['PHP_SELF'])==='my_reviews.php'?'active':'' ?>">Reviews</a>
        <?php endif; ?>
        <?php if ($user['role']==='chairperson'): ?>
            <a href="chairperson.php" class="<?= basename($_SERVER['PHP_SELF'])==='chairperson.php'?'active':'' ?>">Department</a>
        <?php endif; ?>
        <?php if ($user['role']==='dean'): ?>
            <a href="dean.php" class="<?= basename($_SERVER['PHP_SELF'])==='dean.php'?'active':'' ?>">All Departments</a>
        <?php endif; ?>
        <?php if ($user['role']==='admin'): ?>
            <a href="admin.php" class="<?= basename($_SERVER['PHP_SELF'])==='admin.php'?'active':'' ?>">Admin</a>
        <?php endif; ?>
    </div>
    <div class="topbar-user">
        <?php $unread = getUnreadCount($user['id']); ?>
        <a href="notifications.php" style="position:relative;color:rgba(255,255,255,.8);text-decoration:none" title="Notifications">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unread): ?><span class="notif-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
        </a>
        <span><?= htmlspecialchars($user['full_name']) ?></span>
        <span class="role-badge"><?= ucfirst($user['role']) ?></span>
        <a href="logout.php">Sign out</a>
    </div>
    <?php endif; ?>
</div>
<div class="page-wrap">
    <?php if ($flash): ?><div class="flash flash-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>
