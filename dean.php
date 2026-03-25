<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
if ($user['role'] !== 'dean') { header('Location: dashboard.php'); exit; }

$pageTitle = 'All Departments — ' . SITE_NAME;
$db = getDB();

$filterDept = intval($_GET['dept'] ?? 0);
$filterStatus = $_GET['status'] ?? 'all';
$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Summary per department
$summary = $db->query("
    SELECT d.id, d.name, d.code, COUNT(lr.id) as total,
           SUM(lr.status='approved') as approved, SUM(lr.status='sent') as sent,
           SUM(lr.status='revision_needed') as revision
    FROM departments d
    LEFT JOIN courses c ON c.department_id = d.id
    LEFT JOIN lecture_reviews lr ON lr.course_id = c.id
    GROUP BY d.id ORDER BY d.name
")->fetchAll();

$where = "WHERE 1=1";
$params = [];
if ($filterDept) { $where .= " AND d.id = ?"; $params[] = $filterDept; }
if ($filterStatus !== 'all') { $where .= " AND lr.status = ?"; $params[] = $filterStatus; }

$rows = $db->prepare("
    SELECT lr.*, c.code as course_code, u.full_name as sender_name,
           rv.full_name as reviewer_name, d.name as dept_name, d.code as dept_code
    FROM lecture_reviews lr
    JOIN courses c ON lr.course_id = c.id
    JOIN departments d ON c.department_id = d.id
    JOIN users u ON lr.sent_by = u.id
    JOIN users rv ON lr.reviewer_id = rv.id
    $where ORDER BY lr.sent_at DESC LIMIT 100
");
$rows->execute($params);
$reviews = $rows->fetchAll();

include 'includes/header.php';
?>

<h1 class="page-title">Department-wise Review Tracking</h1>

<div class="stats-row" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
    <?php foreach ($summary as $d): ?>
    <div class="stat-card">
        <div style="display:flex;justify-content:space-between;align-items:baseline">
            <div class="stat-val"><?= $d['total'] ?: 0 ?></div>
            <span class="course-tag"><?= htmlspecialchars($d['code']) ?></span>
        </div>
        <div class="stat-lbl"><?= htmlspecialchars($d['name']) ?></div>
        <div style="display:flex;gap:.5rem;margin-top:.5rem;flex-wrap:wrap">
            <span class="badge badge-approved" style="font-size:.65rem"><?= $d['approved'] ?: 0 ?> approved</span>
            <span class="badge badge-sent" style="font-size:.65rem"><?= $d['sent'] ?: 0 ?> awaiting</span>
            <?php if ($d['revision']): ?><span class="badge badge-revision_needed" style="font-size:.65rem"><?= $d['revision'] ?> revision</span><?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="filter-bar">
    <span class="text-sm text-muted">Filter:</span>
    <select onchange="applyF()" id="fD"><option value="0">All Departments</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>" <?= $filterDept===$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select>
    <select onchange="applyF()" id="fS"><option value="all" <?= $filterStatus==='all'?'selected':'' ?>>All</option><option value="sent" <?= $filterStatus==='sent'?'selected':'' ?>>Awaiting</option><option value="approved" <?= $filterStatus==='approved'?'selected':'' ?>>Approved</option><option value="revision_needed" <?= $filterStatus==='revision_needed'?'selected':'' ?>>Revision</option></select>
</div>
<script>function applyF(){let u='dean.php?status='+document.getElementById('fS').value;const d=document.getElementById('fD').value;if(d!=='0')u+='&dept='+d;location=u}</script>

<div class="card">
    <?php if (empty($reviews)): ?>
        <div class="empty-state"><p>No reviews match filters.</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Dept</th><th>Lecture</th><th>Course</th><th>Sent By</th><th>Reviewer</th><th>Status</th><th>Sent</th><th>Reviewed</th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
            <tr>
                <td><span class="course-tag"><?= htmlspecialchars($r['dept_code']) ?></span></td>
                <td><strong><?= htmlspecialchars($r['title']) ?></strong></td>
                <td class="text-sm"><?= htmlspecialchars($r['course_code']) ?></td>
                <td class="text-sm"><?= htmlspecialchars($r['sender_name']) ?></td>
                <td class="text-sm"><?= htmlspecialchars($r['reviewer_name']) ?></td>
                <td><span class="badge badge-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                <td class="text-sm text-muted"><?= date('d M', strtotime($r['sent_at'])) ?></td>
                <td class="text-sm text-muted"><?= $r['reviewed_at'] ? date('d M', strtotime($r['reviewed_at'])) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
