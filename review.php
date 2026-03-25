<?php
require_once 'includes/config.php';

$db = getDB();
$token = $_GET['token'] ?? '';
$action = $_GET['action'] ?? '';

if (!$token) { die('Invalid review link.'); }

// Look up the review
$stmt = $db->prepare("
    SELECT lr.*, c.code as course_code, c.title as course_title,
           u.full_name as sender_name, u.email as sender_email, u.id as sender_id,
           rv.full_name as reviewer_name, rv.email as reviewer_email
    FROM lecture_reviews lr
    JOIN courses c ON lr.course_id = c.id
    JOIN users u ON lr.sent_by = u.id
    JOIN users rv ON lr.reviewer_id = rv.id
    WHERE lr.review_token = ?
");
$stmt->execute([$token]);
$review = $stmt->fetch();

if (!$review) { die('Review not found or link has expired.'); }

$alreadyReviewed = ($review['status'] !== 'sent');
$submitted = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyReviewed) {
    $decision = $_POST['decision'] ?? '';
    $comments = trim($_POST['comments'] ?? '');

    if (in_array($decision, ['approved', 'revision_needed'])) {
        // Update the review record
        $db->prepare("UPDATE lecture_reviews SET status = ?, reviewer_comments = ?, reviewed_at = NOW() WHERE id = ?")
           ->execute([$decision, $comments, $review['id']]);

        // Notify lecturer in portal
        $statusLabel = ($decision === 'approved') ? 'Approved' : 'Needs Revision';
        $msg = "{$review['reviewer_name']} reviewed your lecture \"{$review['title']}\" — {$statusLabel}.";
        if ($comments) $msg .= " Comments: {$comments}";
        notify($review['sender_id'], $review['id'], $msg);

        // Email lecturer
        $link = BASE_URL . "dashboard.php";
        $statusColor = ($decision === 'approved') ? '#2d6a4f' : '#8b2c2c';
        $statusBg    = ($decision === 'approved') ? '#eaf5ee' : '#fce8e8';
        $commentsHtml = $comments ? "<div style='background:#f5f5f0;padding:12px 16px;border-radius:6px;margin:12px 0;font-style:italic;color:#444'>" . nl2br(htmlspecialchars($comments)) . "</div>" : '';

        $emailBody = "
        <div style='font-family:Arial,sans-serif;max-width:560px;margin:0 auto'>
            <div style='background:#1e3a5f;color:#fff;padding:16px 24px;border-radius:6px 6px 0 0'>
                <h2 style='margin:0;font-size:16px'>Review Complete</h2>
            </div>
            <div style='padding:24px;border:1px solid #e2e0d8;border-top:none;border-radius:0 0 6px 6px'>
                <p>Dear <strong>{$review['sender_name']}</strong>,</p>
                <p>Your lecture <strong>\"{$review['title']}\"</strong> has been reviewed by <strong>{$review['reviewer_name']}</strong>.</p>
                <p style='margin:16px 0'><span style='display:inline-block;background:{$statusBg};color:{$statusColor};padding:6px 16px;border-radius:4px;font-weight:600'>{$statusLabel}</span></p>
                {$commentsHtml}
                <p style='text-align:center;margin:24px 0'>
                    <a href='{$link}' style='display:inline-block;background:#1e3a5f;color:#fff;padding:10px 28px;border-radius:6px;text-decoration:none;font-weight:600'>View in Portal</a>
                </p>
            </div>
        </div>";

        sendEmail($review['sender_email'], $review['sender_name'], "Review Complete: {$review['title']} — {$statusLabel}", $emailBody);

        $submitted = true;
        $review['status'] = $decision;
        $review['reviewer_comments'] = $comments;
    }
}

$preselect = '';
if ($action === 'approve') $preselect = 'approved';
elseif ($action === 'revise') $preselect = 'revision_needed';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Review: <?= htmlspecialchars($review['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f5f5f0;--surface:#fff;--border:#e2e0d8;--text:#1a1a18;--muted:#6b6960;--primary:#1e3a5f;--ok:#2d6a4f;--ok-bg:#eaf5ee;--err:#8b2c2c;--err-bg:#fce8e8;--r:6px;--sh:0 1px 3px rgba(0,0,0,.06)}
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}
        .wrap{max-width:520px;width:100%}
        .card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);padding:1.5rem 2rem;margin-bottom:1rem}
        h1{font-size:1.2rem;font-weight:700;color:var(--primary);margin-bottom:1rem;letter-spacing:-.02em}
        .info-row{display:flex;padding:.5rem 0;border-bottom:1px solid var(--border);font-size:.85rem}
        .info-row:last-child{border:none}
        .info-label{font-weight:600;width:110px;flex-shrink:0;color:var(--muted)}
        .badge{display:inline-block;padding:.2rem .55rem;border-radius:3px;font-size:.7rem;font-weight:600;text-transform:uppercase}
        .badge-sent{background:#e8eef5;color:#1e3a5f}
        .badge-approved{background:var(--ok-bg);color:var(--ok)}
        .badge-revision_needed{background:var(--err-bg);color:var(--err)}
        .fg{margin-bottom:1rem}
        .fg label{display:block;font-size:.8rem;font-weight:600;margin-bottom:.3rem}
        .fg select,.fg textarea{width:100%;padding:.55rem .75rem;border:1px solid var(--border);border-radius:var(--r);font-family:inherit;font-size:.85rem}
        .fg select:focus,.fg textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 2px rgba(30,58,95,.1)}
        .fg textarea{resize:vertical;min-height:100px}
        .btn{display:inline-flex;padding:.6rem 1.5rem;border:none;border-radius:var(--r);font-family:inherit;font-size:.85rem;font-weight:600;cursor:pointer;text-decoration:none}
        .btn-primary{background:var(--primary);color:#fff}
        .btn-primary:hover{opacity:.9}
        .success-box{background:var(--ok-bg);color:var(--ok);padding:1.25rem;border-radius:var(--r);text-align:center;font-weight:600;border:1px solid #b7dfc5}
        .done-box{background:#f0f0ec;color:var(--muted);padding:1.25rem;border-radius:var(--r);text-align:center}
        .course-tag{display:inline-block;background:#f0e6c8;color:var(--primary);padding:.15rem .45rem;border-radius:3px;font-size:.72rem;font-weight:600;font-family:'JetBrains Mono',monospace}
        .comments-box{background:var(--bg);padding:.75rem 1rem;border-radius:var(--r);margin-top:.5rem;font-size:.85rem;font-style:italic;color:#555}
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1><?= htmlspecialchars($review['title']) ?></h1>
        <div class="info-row"><span class="info-label">Course</span><span><span class="course-tag"><?= htmlspecialchars($review['course_code']) ?></span> <?= htmlspecialchars($review['course_title']) ?></span></div>
        <div class="info-row"><span class="info-label">Sent by</span><span><?= htmlspecialchars($review['sender_name']) ?></span></div>
        <div class="info-row"><span class="info-label">Reviewer</span><span><?= htmlspecialchars($review['reviewer_name']) ?></span></div>
        <div class="info-row"><span class="info-label">File</span><span><?= htmlspecialchars($review['file_name']) ?></span></div>
        <div class="info-row"><span class="info-label">Sent on</span><span><?= date('d M Y, h:i A', strtotime($review['sent_at'])) ?></span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="badge badge-<?= $review['status'] ?>"><?= str_replace('_', ' ', $review['status']) ?></span></div>
        <?php if ($review['reviewer_comments']): ?>
            <div class="comments-box"><?= nl2br(htmlspecialchars($review['reviewer_comments'])) ?></div>
        <?php endif; ?>
    </div>

    <?php if ($submitted): ?>
        <div class="success-box">Review submitted successfully. The lecturer has been notified.</div>
    <?php elseif ($alreadyReviewed): ?>
        <div class="done-box">This lecture has already been reviewed on <?= date('d M Y', strtotime($review['reviewed_at'])) ?>.</div>
    <?php else: ?>
        <div class="card" style="border-left:3px solid #c8a84e">
            <h2 style="font-size:.95rem;font-weight:600;margin-bottom:.75rem">Submit Your Review</h2>
            <form method="POST">
                <div class="fg">
                    <label>Decision *</label>
                    <select name="decision" required>
                        <option value="">— Select —</option>
                        <option value="approved" <?= $preselect==='approved'?'selected':'' ?>>Approve</option>
                        <option value="revision_needed" <?= $preselect==='revision_needed'?'selected':'' ?>>Needs Revision</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Comments (optional)</label>
                    <textarea name="comments" placeholder="Your feedback for the lecturer..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </form>
        </div>
    <?php endif; ?>

    <p style="text-align:center;color:#999;font-size:.75rem;margin-top:1rem"><?= SITE_NAME ?></p>
</div>
</body>
</html>
