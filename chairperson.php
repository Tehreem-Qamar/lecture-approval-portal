<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
if (!in_array($user['role'], ['chairperson','dean'])) { header('Location: dashboard.php'); exit; }

$pageTitle = 'Department Reviews — ' . SITE_NAME;
$db = getDB();

$filterStatus = $_GET['status'] ?? 'all';
$filterCourse = intval($_GET['course'] ?? 0);

$courses = $db->prepare("SELECT * FROM courses WHERE department_id = ? ORDER BY code");
$courses->execute([$user['department_id']]);
$courseList = $courses->fetchAll();

$where = "WHERE c.department_id = ?";
$params = [$user['department_id']];
if ($filterStatus !== 'all') { $where .= " AND lr.status = ?"; $params[] = $filterStatus; }
if ($filterCourse) { $where .= " AND lr.course_id = ?"; $params[] = $filterCourse; }

$rows = $db->prepare("
    SELECT lr.*, c.code as course_code, c.title as course_title,
           u.full_name as sender_name, rv.full_name as reviewer_name
    FROM lecture_reviews lr
    JOIN courses c ON lr.course_id = c.id
    JOIN users u ON lr.sent_by = u.id
    JOIN users rv ON lr.reviewer_id = rv.id
    $where ORDER BY lr.sent_at DESC
");
$rows->execute($params);
$reviews = $rows->fetchAll();

$s = $db->prepare("SELECT COUNT(*) as total, SUM(lr.status='approved') as approved, SUM(lr.status='sent') as sent, SUM(lr.status='revision_needed') as revision FROM lecture_reviews lr JOIN courses c ON lr.course_id=c.id WHERE c.department_id=?");
$s->execute([$user['department_id']]);
$stats = $s->fetch();

include 'includes/header.php';
?>

<h1 class="page-title"><?= htmlspecialchars($user['dept_name']) ?> — Review Tracking</h1>

<div class="stats-row">
    <div class="stat-card"><div class="stat-val"><?= $stats['total'] ?></div><div class="stat-lbl">Total</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['approved'] ?></div><div class="stat-lbl">Approved</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['sent'] ?></div><div class="stat-lbl">Awaiting</div></div>
    <div class="stat-card"><div class="stat-val"><?= $stats['revision'] ?></div><div class="stat-lbl">Revision</div></div>
</div>

<div class="filter-bar">
    <span class="text-sm text-muted">Filter:</span>
    <select onchange="applyF()" id="fS">
        <option value="all" <?= $filterStatus==='all'?'selected':'' ?>>All Statuses</option>
        <option value="sent" <?= $filterStatus==='sent'?'selected':'' ?>>Awaiting Review</option>
        <option value="approved" <?= $filterStatus==='approved'?'selected':'' ?>>Approved</option>
        <option value="revision_needed" <?= $filterStatus==='revision_needed'?'selected':'' ?>>Needs Revision</option>
    </select>
    <select onchange="applyF()" id="fC">
        <option value="0">All Courses</option>
        <?php foreach ($courseList as $c): ?><option value="<?= $c['id'] ?>" <?= $filterCourse===$c['id']?'selected':'' ?>><?= htmlspecialchars($c['code']) ?></option><?php endforeach; ?>
    </select>
</div>
<script>function applyF(){let u='chairperson.php?status='+document.getElementById('fS').value;const c=document.getElementById('fC').value;if(c!=='0')u+='&course='+c;location=u}</script>

<div class="card">
    <?php if (empty($reviews)): ?>
        <div class="empty-state"><p>No reviews match the selected filters.</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Lecture</th><th>Course</th><th>Sent By</th><th>Reviewer</th><th>Status</th><th>Sent</th><th>Reviewed</th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
            <tr>
                <td><strong><?= htmlspecialchars($r['title']) ?></strong><br><span class="text-sm text-muted"><?= htmlspecialchars($r['file_name']) ?></span></td>
                <td><span class="course-tag"><?= htmlspecialchars($r['course_code']) ?></span></td>
                <td class="text-sm"><?= htmlspecialchars($r['sender_name']) ?></td>
                <td class="text-sm"><?= htmlspecialchars($r['reviewer_name']) ?></td>
                <td><span class="badge badge-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                <td class="text-sm text-muted"><?= date('d M', strtotime($r['sent_at'])) ?></td>
                <td class="text-sm text-muted"><?= $r['reviewed_at'] ? date('d M', strtotime($r['reviewed_at'])) : '—' ?></td>
            </tr>
            <?php if ($r['reviewer_comments']): ?>
            <tr><td colspan="7" style="padding:.3rem .75rem .5rem;background:var(--surface-alt);font-size:.78rem;font-style:italic;color:var(--muted)">Comments: <?= htmlspecialchars($r['reviewer_comments']) ?></td></tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
