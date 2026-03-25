<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Notifications — ' . SITE_NAME;
$db = getDB();

if (isset($_GET['mark_read'])) {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user['id']]);
    header('Location: notifications.php'); exit;
}

$notifs = $db->prepare("SELECT n.*, lr.title as lecture_title FROM notifications n JOIN lecture_reviews lr ON n.review_id = lr.id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 50");
$notifs->execute([$user['id']]);
$list = $notifs->fetchAll();

// Mark viewed ones as read
$db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user['id']]);

include 'includes/header.php';
?>

<div class="flex-between mb-1"><h1 class="page-title" style="margin-bottom:0">Notifications</h1></div>

<?php if (empty($list)): ?>
    <div class="card"><div class="empty-state"><p>No notifications yet.</p></div></div>
<?php else: ?>
    <div class="card" style="padding:0">
        <?php foreach ($list as $n): ?>
            <div style="padding:.85rem 1.25rem;border-bottom:1px solid var(--border);<?= !$n['is_read']?'background:var(--info-bg);':'' ?>">
                <div class="flex-between">
                    <strong class="text-sm"><?= htmlspecialchars($n['lecture_title']) ?></strong>
                    <span class="text-sm text-muted"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></span>
                </div>
                <div class="text-sm" style="margin-top:.25rem;color:var(--muted)"><?= htmlspecialchars($n['message']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
