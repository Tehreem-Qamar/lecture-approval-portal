<?php
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Send for Review — ' . SITE_NAME;
$db = getDB();

// Courses in department
$courses = $db->prepare("SELECT * FROM courses WHERE department_id = ? ORDER BY code");
$courses->execute([$user['department_id']]);
$courseList = $courses->fetchAll();

// Faculty in department (excluding self)
$faculty = $db->prepare("SELECT id, full_name, email FROM users WHERE department_id = ? AND id != ? AND is_active = 1 ORDER BY full_name");
$faculty->execute([$user['department_id'], $user['id']]);
$facultyList = $faculty->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = trim($_POST['title'] ?? '');
    $courseId    = intval($_POST['course_id'] ?? 0);
    $newCode    = strtoupper(trim($_POST['new_course_code'] ?? ''));
    $newTitle   = trim($_POST['new_course_title'] ?? '');
    $reviewerId = intval($_POST['reviewer_id'] ?? 0);

    if (!$title) $errors[] = 'Lecture title is required.';

    // Course: existing or new
    if ($courseId === -1) {
        if (!$newCode) $errors[] = 'New course code required.';
        if (!$newTitle) $errors[] = 'New course title required.';
        if ($newCode && $newTitle && !$errors) {
            $chk = $db->prepare("SELECT id FROM courses WHERE code = ?");
            $chk->execute([$newCode]);
            $existing = $chk->fetch();
            if ($existing) { $courseId = $existing['id']; }
            else {
                $db->prepare("INSERT INTO courses (code, title, department_id) VALUES (?, ?, ?)")->execute([$newCode, $newTitle, $user['department_id']]);
                $courseId = $db->lastInsertId();
            }
        }
    } elseif (!$courseId) {
        $errors[] = 'Select a course or add a new one.';
    }

    // Reviewer
    if (!$reviewerId) $errors[] = 'Select a reviewer.';
    $reviewer = null;
    if ($reviewerId) {
        $rev = $db->prepare("SELECT id, full_name, email FROM users WHERE id = ? AND is_active = 1");
        $rev->execute([$reviewerId]);
        $reviewer = $rev->fetch();
        if (!$reviewer) $errors[] = 'Reviewer not found.';
        elseif ($reviewer['id'] == $user['id']) $errors[] = 'You cannot review your own lecture.';
    }

    // File (required but not stored — just passed to email)
    $fileTmpPath = null;
    $fileName = null;
    if (!isset($_FILES['lecture_file']) || $_FILES['lecture_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Attach the lecture file.';
    } else {
        $allowed = ['pdf','docx','doc','pptx','ppt','txt','zip'];
        $ext = strtolower(pathinfo($_FILES['lecture_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) $errors[] = 'File type not allowed. Use: ' . implode(', ', $allowed);
        if ($_FILES['lecture_file']['size'] > 25 * 1024 * 1024) $errors[] = 'File too large (max 25 MB for email attachment).';
        $fileTmpPath = $_FILES['lecture_file']['tmp_name'];
        $fileName = $_FILES['lecture_file']['name'];
    }

    if (!$errors) {
        $token = generateToken();

        // Record the review transaction
        $stmt = $db->prepare("INSERT INTO lecture_reviews (title, course_id, sent_by, reviewer_id, file_name, review_token, status) VALUES (?, ?, ?, ?, ?, ?, 'sent')");
        $stmt->execute([$title, $courseId, $user['id'], $reviewer['id'], $fileName, $token]);
        $reviewId = $db->lastInsertId();

        // Get course info for email
        $crs = $db->prepare("SELECT code, title FROM courses WHERE id = ?");
        $crs->execute([$courseId]);
        $c = $crs->fetch();

        // Build review links
        $approveUrl = BASE_URL . "review.php?token={$token}&action=approve";
        $reviseUrl  = BASE_URL . "review.php?token={$token}&action=revise";

        // Build email
        $emailBody = "
        <div style='font-family:Arial,sans-serif;max-width:560px;margin:0 auto'>
            <div style='background:#1e3a5f;color:#fff;padding:16px 24px;border-radius:6px 6px 0 0'>
                <h2 style='margin:0;font-size:16px'>Lecture Review Request</h2>
            </div>
            <div style='padding:24px;border:1px solid #e2e0d8;border-top:none;border-radius:0 0 6px 6px'>
                <p>Dear <strong>{$reviewer['full_name']}</strong>,</p>
                <p><strong>{$user['full_name']}</strong> has sent you a lecture for review. The file is attached to this email.</p>
                <table style='width:100%;border-collapse:collapse;margin:16px 0'>
                    <tr><td style='padding:8px;font-weight:600;color:#6b6960;width:100px'>Lecture</td><td style='padding:8px'>{$title}</td></tr>
                    <tr><td style='padding:8px;font-weight:600;color:#6b6960'>Course</td><td style='padding:8px'>{$c['code']} — {$c['title']}</td></tr>
                    <tr><td style='padding:8px;font-weight:600;color:#6b6960'>File</td><td style='padding:8px'>{$fileName}</td></tr>
                </table>
                <p>After reviewing, please click one of the buttons below:</p>
                <p style='text-align:center;margin:24px 0'>
                    <a href='{$approveUrl}' style='display:inline-block;background:#2d6a4f;color:#fff;padding:12px 32px;border-radius:6px;text-decoration:none;font-weight:600;margin:0 8px'>Approve</a>
                    <a href='{$reviseUrl}' style='display:inline-block;background:#8b2c2c;color:#fff;padding:12px 32px;border-radius:6px;text-decoration:none;font-weight:600;margin:0 8px'>Needs Revision</a>
                </p>
                <p style='color:#6b6960;font-size:13px'>You can also add comments after clicking.</p>
            </div>
            <p style='color:#999;font-size:11px;text-align:center;margin-top:16px'>" . SITE_NAME . "</p>
        </div>";

        // Send email with file attached
        $emailResult = sendEmail($reviewer['email'], $reviewer['full_name'], "Review Request: {$title}", $emailBody, $fileTmpPath, $fileName);

        // Update email_sent status
        $sent = ($emailResult === true) ? 1 : 0;
        $db->prepare("UPDATE lecture_reviews SET email_sent = ? WHERE id = ?")->execute([$sent, $reviewId]);

        // In-portal notification to reviewer
        notify($reviewer['id'], $reviewId, "{$user['full_name']} sent you \"{$title}\" ({$c['code']}) for review.");

        // Flash
        if ($emailResult === true) {
            setFlash('success', "Lecture sent to {$reviewer['full_name']} via email with file attached.");
        } else {
            setFlash('info', "Review recorded. Email could not be sent (SMTP not configured). Reviewer has been notified in the portal.");
        }
        header('Location: dashboard.php');
        exit;
    }
}

include 'includes/header.php';
?>

<h1 class="page-title">Send Lecture for Review</h1>

<div class="card" style="max-width:620px">
    <?php if ($errors): ?>
        <div class="flash flash-error"><?php foreach($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Lecture Title *</label>
            <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="e.g., Week 3 — Classification Algorithms">
        </div>

        <div class="form-group">
            <label>Course *</label>
            <select name="course_id" id="courseSelect" required onchange="toggleNew()">
                <option value="">— Select course —</option>
                <?php foreach ($courseList as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= intval($_POST['course_id'] ?? 0)===$c['id']?'selected':'' ?>><?= htmlspecialchars($c['code'].' — '.$c['title']) ?></option>
                <?php endforeach; ?>
                <option value="-1" <?= intval($_POST['course_id'] ?? 0)===-1?'selected':'' ?>>+ Add new course</option>
            </select>
        </div>

        <div id="newCourse" style="display:<?= intval($_POST['course_id'] ?? 0)===-1?'block':'none' ?>;background:var(--surface-alt);padding:1rem;border-radius:var(--r);margin-bottom:1rem;border:1px dashed var(--border)">
            <div class="form-group" style="margin-bottom:.75rem">
                <label>Course Code *</label>
                <input type="text" name="new_course_code" value="<?= htmlspecialchars($_POST['new_course_code'] ?? '') ?>" placeholder="e.g., CS3170" style="font-family:'JetBrains Mono',monospace;text-transform:uppercase">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label>Course Title *</label>
                <input type="text" name="new_course_title" value="<?= htmlspecialchars($_POST['new_course_title'] ?? '') ?>" placeholder="e.g., Machine Learning">
            </div>
        </div>

        <div class="form-group">
            <label>Reviewer *</label>
            <select name="reviewer_id" required>
                <option value="">— Select reviewer —</option>
                <?php foreach ($facultyList as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= intval($_POST['reviewer_id'] ?? 0)===$f['id']?'selected':'' ?>><?= htmlspecialchars($f['full_name']) ?> (<?= htmlspecialchars($f['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Lecture File * <span class="text-muted text-sm">(PDF, DOCX, PPTX, ZIP — max 25 MB)</span></label>
            <input type="file" name="lecture_file" required accept=".pdf,.docx,.doc,.pptx,.ppt,.txt,.zip">
            <div class="text-muted text-sm mt-1">The file will be emailed as an attachment to the reviewer. It is not stored in the portal.</div>
        </div>

        <div style="display:flex;gap:.5rem;margin-top:1.25rem">
            <button type="submit" class="btn btn-primary">Send for Review</button>
            <a href="dashboard.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<script>
function toggleNew() {
    document.getElementById('newCourse').style.display = document.getElementById('courseSelect').value === '-1' ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
