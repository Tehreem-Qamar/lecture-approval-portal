<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'lecture_approval');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'http://localhost/lecture-approval/');
define('SITE_NAME', 'Lecture Approval Portal');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $pdo;
}

function isLoggedIn() { return isset($_SESSION['user_id']); }

function requireLogin() {
    if (!isLoggedIn()) { header('Location: login.php'); exit; }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    static $cache = null;
    if ($cache) return $cache;
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, d.name as dept_name, d.code as dept_code FROM users u JOIN departments d ON u.department_id = d.id WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cache = $stmt->fetch();
    return $cache;
}

function setFlash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'message' => $msg]; }

function getFlash() {
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function getUnreadCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function notify($userId, $reviewId, $message) {
    $db = getDB();
    $db->prepare("INSERT INTO notifications (user_id, review_id, message) VALUES (?, ?, ?)")->execute([$userId, $reviewId, $message]);
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function getSmtpSettings() {
    $db = getDB();
    $rows = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%'")->fetchAll();
    $s = [];
    foreach ($rows as $r) $s[$r['setting_key']] = $r['setting_value'];
    return $s;
}

function isEmailEnabled() {
    $s = getSmtpSettings();
    return !empty($s['smtp_enabled']) && $s['smtp_enabled'] === '1' 
        && !empty($s['smtp_user']) && !empty($s['smtp_pass'])
        && file_exists(__DIR__ . '/../phpmailer/PHPMailer.php');
}

/**
 * Send email with optional file attachment.
 * $attachmentPath: temporary file path (will be attached then deleted)
 * $attachmentName: original filename
 */
function sendEmail($toEmail, $toName, $subject, $bodyHtml, $attachmentPath = null, $attachmentName = null) {
    if (!isEmailEnabled()) return false;

    $s = getSmtpSettings();
    require_once __DIR__ . '/../phpmailer/Exception.php';
    require_once __DIR__ . '/../phpmailer/PHPMailer.php';
    require_once __DIR__ . '/../phpmailer/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $s['smtp_host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $s['smtp_user'];
        $mail->Password   = $s['smtp_pass'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = intval($s['smtp_port'] ?? 587);
        $mail->setFrom($s['smtp_user'], $s['smtp_from_name'] ?? SITE_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>'], "\n", $bodyHtml));

        if ($attachmentPath && file_exists($attachmentPath)) {
            $mail->addAttachment($attachmentPath, $attachmentName ?? basename($attachmentPath));
        }

        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log("Mail error: " . $mail->ErrorInfo);
        return $mail->ErrorInfo;
    }
}
