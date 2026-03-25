<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$pageTitle = 'My Lectures — ' . SITE_NAME;
$db = getDB();

// Stats
$s = $db->prepare("SELECT COUNT(*) as total, SUM(status='approved') as approved, SUM(status='sent') as sent, SUM(status='revision_needed') as revision FROM lecture_reviews WHERE sent_by = ?");
$s->execute([$user['id']]);
$stats = $s->fetch();

// Reviews grouped by course
$rows = $db->prepare("
    SELECT lr.*, c.code as course_code, c.title as course_title, rv.full_name as reviewer_name
    FROM lecture_reviews lr
    JOIN courses c ON lr.course_id = c.id
    JOIN users rv ON lr.reviewer_id = rv.id
    WHERE lr.sent_by = ?
    ORDER BY c.code, lr.sent_at DESC
");
$rows->execute([$user['id']]);
$all = $rows->fetchAll();

$grouped = [];
foreach ($all as $r) {
    $key = $r['course_code'] . ' — ' . $r['course_title'];
    $grouped[$key][] = $r;
}

include 'includes/header.php';
?>

<div class="flex-between mb-1">
    <h1 class="page-title">My Lectures</h1>
    <a href="send.php" class="btn btn-primary">+ Send for Review</a>
</div>

<div class="stats-row">
    <div class="stat-card"><div class="stat-val"><?= $stats['total'] ?></div><div class="stat-lbl">Total Sent</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['approved'] ?></div><div class="stat-lbl">Approved</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['sent'] ?></div><div class="stat-lbl">Awaiting Review</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['revision'] ?></div><div class="stat-lbl">Needs Revision</div></div>
</div>

<?php if (empty($grouped)): ?>
    <div class="card"><div class="empty-state"><p>No lectures sent for review yet.</p><a href="send.php" class="btn btn-primary btn-sm mt-1">Send your first lecture</a></div></div>
<?php else: ?>
    <?php foreach ($grouped as $label => $items): ?>
        <div class="card">
            <div class="card-header">
                <span><span class="course-tag"><?= htmlspecialchars(explode(' — ', $label)[0]) ?></span> &nbsp;<?= htmlspecialchars(explode(' — ', $label)[1] ?? '') ?></span>
                <span class="text-muted text-sm"><?= count($items) ?> lecture<?= count($items)!==1?'s':'' ?></span>
            </div>
            <table>
                <thead><tr><th>Title</th><th>File Sent</th><th>Reviewer</th><th>Status</th><th>Sent</th><th>Reviewed</th></tr></thead>
                <tbody>
                <?php foreach ($items as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['title']) ?></strong></td>
                        <td class="text-sm text-muted"><?= htmlspecialchars($r['file_name']) ?></td>
                        <td class="text-sm"><?= htmlspecialchars($r['reviewer_name']) ?></td>
                        <td><span class="badge badge-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                        <td class="text-sm text-muted"><?= date('d M Y', strtotime($r['sent_at'])) ?></td>
                        <td class="text-sm text-muted"><?= $r['reviewed_at'] ? date('d M Y', strtotime($r['reviewed_at'])) : '—' ?></td>
                    </tr>
                    <?php if ($r['reviewer_comments']): ?>
                    <tr><td colspan="6" style="padding:.4rem .75rem .6rem;background:var(--surface-alt);font-size:.8rem;font-style:italic;color:var(--muted)">Review comments: <?= htmlspecialchars($r['reviewer_comments']) ?></td></tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
