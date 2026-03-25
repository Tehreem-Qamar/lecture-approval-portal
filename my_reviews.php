<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Reviews — ' . SITE_NAME;
$db = getDB();

$filterStatus = $_GET['status'] ?? 'all';

$where = "WHERE lr.reviewer_id = ?";
$params = [$user['id']];
if ($filterStatus === 'pending') { $where .= " AND lr.status = 'sent'"; }
elseif ($filterStatus === 'completed') { $where .= " AND lr.status IN ('approved','revision_needed')"; }

$rows = $db->prepare("
    SELECT lr.*, c.code as course_code, c.title as course_title,
           u.full_name as sender_name, u.email as sender_email
    FROM lecture_reviews lr
    JOIN courses c ON lr.course_id = c.id
    JOIN users u ON lr.sent_by = u.id
    $where
    ORDER BY FIELD(lr.status, 'sent', 'revision_needed', 'approved'), lr.sent_at DESC
");
$rows->execute($params);
$reviews = $rows->fetchAll();

// Stats
$s = $db->prepare("SELECT COUNT(*) as total, SUM(status='sent') as pending, SUM(status='approved') as approved, SUM(status='revision_needed') as revision FROM lecture_reviews WHERE reviewer_id = ?");
$s->execute([$user['id']]);
$stats = $s->fetch();

include 'includes/header.php';
?>

<h1 class="page-title">Lectures to Review</h1>

<div class="stats-row">
    <div class="stat-card"><div class="stat-val"><?= $stats['total'] ?></div><div class="stat-lbl">Total Assigned</div></div>
    <div class="stat-card" style="border-left:3px solid var(--warn)"><div class="stat-val"><?= $stats['pending'] ?></div><div class="stat-lbl">Awaiting Review</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['approved'] ?></div><div class="stat-lbl">Approved</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['revision'] ?></div><div class="stat-lbl">Revision Needed</div></div>
</div>

<div class="filter-bar">
    <a href="my_reviews.php" class="btn btn-sm <?= $filterStatus==='all'?'btn-primary':'btn-outline' ?>">All</a>
    <a href="my_reviews.php?status=pending" class="btn btn-sm <?= $filterStatus==='pending'?'btn-primary':'btn-outline' ?>">Awaiting Review</a>
    <a href="my_reviews.php?status=completed" class="btn btn-sm <?= $filterStatus==='completed'?'btn-primary':'btn-outline' ?>">Completed</a>
</div>

<?php if (empty($reviews)): ?>
    <div class="card"><div class="empty-state"><p>No lectures assigned to you for review.</p></div></div>
<?php else: ?>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Lecture</th>
                    <th>Course</th>
                    <th>Sent By</th>
                    <th>File</th>
                    <th>Status</th>
                    <th>Sent</th>
                    <th>Reviewed</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['title']) ?></strong></td>
                    <td><span class="course-tag"><?= htmlspecialchars($r['course_code']) ?></span></td>
                    <td class="text-sm"><?= htmlspecialchars($r['sender_name']) ?><br><span class="text-muted"><?= htmlspecialchars($r['sender_email']) ?></span></td>
                    <td class="text-sm text-muted"><?= htmlspecialchars($r['file_name']) ?></td>
                    <td>
                        <span class="badge badge-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span>
                        <?php if ($r['status'] === 'sent' && !$r['email_sent']): ?>
                            <br><span class="text-sm text-muted">check email</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-sm text-muted"><?= date('d M Y', strtotime($r['sent_at'])) ?></td>
                    <td class="text-sm text-muted"><?= $r['reviewed_at'] ? date('d M Y', strtotime($r['reviewed_at'])) : '—' ?></td>
                </tr>
                <?php if ($r['reviewer_comments']): ?>
                <tr>
                    <td colspan="7" style="padding:.4rem .75rem .6rem;background:var(--surface-alt);font-size:.8rem;font-style:italic;color:var(--muted)">
                        Your comments: <?= htmlspecialchars($r['reviewer_comments']) ?>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
