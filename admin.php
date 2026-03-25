<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
if ($user['role'] !== 'admin') { header('Location: dashboard.php'); exit; }

$pageTitle = 'Admin — ' . SITE_NAME;
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $tid = intval($_POST['user_id'] ?? 0);

    if ($_POST['action'] === 'change_role') {
        $role = $_POST['new_role'] ?? '';
        if (in_array($role, ['lecturer','chairperson','dean','admin']) && $tid && $tid !== $user['id']) {
            $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $tid]);
            setFlash('success', 'Role updated.');
        }
    } elseif ($_POST['action'] === 'toggle_active') {
        if ($tid && $tid !== $user['id']) {
            $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$tid]);
            setFlash('success', 'Status updated.');
        }
    } elseif ($_POST['action'] === 'save_smtp') {
        foreach (['smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from_name'] as $f) {
            $v = trim($_POST[$f] ?? '');
            $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$f, $v]);
        }
        $en = isset($_POST['smtp_enabled']) ? '1' : '0';
        $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('smtp_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$en]);
        setFlash('success', 'Email settings saved.');
    }
    header('Location: admin.php'); exit;
}

$users = $db->query("SELECT u.*, d.name as dept_name, d.code as dept_code FROM users u JOIN departments d ON u.department_id = d.id ORDER BY d.name, u.role, u.full_name")->fetchAll();
$smtp = getSmtpSettings();
$phpmailerOk = file_exists(__DIR__ . '/phpmailer/PHPMailer.php');

include 'includes/header.php';
?>

<h1 class="page-title">User Management</h1>

<div class="card">
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Role</th><th>Status</th><th>Change Role</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr style="<?= !$u['is_active']?'opacity:.5;':'' ?>">
                <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                <td class="text-sm"><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="course-tag"><?= htmlspecialchars($u['dept_code']) ?></span></td>
                <td><span class="role-badge"><?= ucfirst($u['role']) ?></span></td>
                <td class="text-sm"><?= $u['is_active']?'<span style="color:var(--ok)">Active</span>':'<span style="color:var(--err)">Inactive</span>' ?></td>
                <td>
                    <?php if ($u['id'] !== $user['id']): ?>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="change_role"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <select name="new_role" onchange="this.form.submit()" style="padding:.25rem .4rem;border:1px solid var(--border);border-radius:var(--r);font-size:.75rem;font-family:inherit">
                            <?php foreach(['lecturer','chairperson','dean','admin'] as $ro): ?><option value="<?= $ro ?>" <?= $u['role']===$ro?'selected':'' ?>><?= ucfirst($ro) ?></option><?php endforeach; ?>
                        </select>
                    </form>
                    <?php else: ?><span class="text-sm text-muted">You</span><?php endif; ?>
                </td>
                <td><?php if ($u['id'] !== $user['id']): ?>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= $u['is_active']?'btn-outline':'btn-ok' ?>"><?= $u['is_active']?'Deactivate':'Activate' ?></button>
                    </form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 class="page-title" style="margin-top:2rem">Email Settings</h2>

<div style="display:grid;grid-template-columns:1fr 320px;gap:1rem;align-items:start">
    <div class="card">
        <div class="card-header">SMTP Configuration</div>
        <form method="POST">
            <input type="hidden" name="action" value="save_smtp">
            <input type="hidden" name="user_id" value="0">
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
                    <input type="checkbox" name="smtp_enabled" value="1" <?= ($smtp['smtp_enabled'] ?? '0')==='1'?'checked':'' ?> style="width:auto"> Enable email notifications
                </label>
                <div class="text-muted text-sm mt-1">When off, only in-portal notifications are used.</div>
            </div>
            <div class="form-group"><label>SMTP Host</label><input type="text" name="smtp_host" value="<?= htmlspecialchars($smtp['smtp_host'] ?? 'smtp.gmail.com') ?>"></div>
            <div class="form-group"><label>SMTP Port</label><input type="number" name="smtp_port" value="<?= htmlspecialchars($smtp['smtp_port'] ?? '587') ?>"></div>
            <div class="form-group"><label>SMTP Username (sender email)</label><input type="email" name="smtp_user" value="<?= htmlspecialchars($smtp['smtp_user'] ?? '') ?>" placeholder="juw.lectures@gmail.com">
                <div class="text-muted text-sm mt-1">This is the system's sending address — not individual users' emails.</div></div>
            <div class="form-group"><label>SMTP Password / App Password</label><input type="password" name="smtp_pass" value="<?= htmlspecialchars($smtp['smtp_pass'] ?? '') ?>">
                <div class="text-muted text-sm mt-1">For Gmail: use an <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color:var(--primary)">App Password</a>.</div></div>
            <div class="form-group"><label>From Name</label><input type="text" name="smtp_from_name" value="<?= htmlspecialchars($smtp['smtp_from_name'] ?? SITE_NAME) ?>"></div>
            <button type="submit" class="btn btn-primary">Save</button>
        </form>
    </div>
    <div>
        <div class="card" style="border-left:3px solid <?= $phpmailerOk?'var(--ok)':'var(--warn)' ?>">
            <div class="card-header">Status</div>
            <p class="text-sm" style="margin-bottom:.5rem"><strong>PHPMailer:</strong> <?= $phpmailerOk?'<span style="color:var(--ok)">Installed</span>':'<span style="color:var(--warn)">Not installed</span>' ?></p>
            <p class="text-sm" style="margin-bottom:.5rem"><strong>SMTP:</strong> <?= ($smtp['smtp_enabled'] ?? '0')==='1' && !empty($smtp['smtp_user']) ? '<span style="color:var(--ok)">Enabled</span>' : '<span class="text-muted">Disabled</span>' ?></p>
            <p class="text-sm"><strong>Portal notifications:</strong> <span style="color:var(--ok)">Always active</span></p>
        </div>
        <?php if (!$phpmailerOk): ?>
        <div class="card">
            <div class="card-header">Install PHPMailer</div>
            <ol style="font-size:.8rem;padding-left:1.25rem;color:var(--muted);line-height:1.7">
                <li>Download from <a href="https://github.com/PHPMailer/PHPMailer/releases" target="_blank" style="color:var(--primary)">GitHub releases</a></li>
                <li>Extract the zip</li>
                <li>Copy the <code style="background:var(--surface-alt);padding:.1rem .3rem;border-radius:3px">src</code> folder contents into:<br><code>lecture-approval/phpmailer/</code></li>
                <li>You need 3 files: <code>PHPMailer.php</code>, <code>SMTP.php</code>, <code>Exception.php</code></li>
                <li>Refresh this page</li>
            </ol>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
