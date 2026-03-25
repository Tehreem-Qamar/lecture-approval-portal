<?php
require_once 'includes/config.php';

echo "<pre style='font-family:monospace;padding:2rem;max-width:600px;margin:2rem auto;line-height:1.8'>";
echo "=== Email Debug ===\n\n";

// 1. Check PHPMailer path
$path = __DIR__ . '/phpmailer/PHPMailer.php';
echo "PHPMailer path: {$path}\n";
echo "PHPMailer exists: " . (file_exists($path) ? "YES" : "NO") . "\n";

// Check from includes/ perspective (how config.php sees it)
$pathFromIncludes = __DIR__ . '/includes/../phpmailer/PHPMailer.php';
echo "Path from includes/: " . (file_exists($pathFromIncludes) ? "YES" : "NO") . "\n\n";

// 2. Check settings
$s = getSmtpSettings();
echo "--- SMTP Settings ---\n";
echo "Enabled:   " . ($s['smtp_enabled'] ?? 'not set') . "\n";
echo "Host:      " . ($s['smtp_host'] ?? 'not set') . "\n";
echo "Port:      " . ($s['smtp_port'] ?? 'not set') . "\n";
echo "User:      " . ($s['smtp_user'] ?? 'not set') . "\n";
echo "Pass:      " . (empty($s['smtp_pass']) ? 'EMPTY' : str_repeat('*', strlen($s['smtp_pass'])) . ' (' . strlen($s['smtp_pass']) . ' chars)') . "\n";
echo "From Name: " . ($s['smtp_from_name'] ?? 'not set') . "\n\n";

// 3. Check isEmailEnabled
echo "isEmailEnabled(): " . (isEmailEnabled() ? "TRUE" : "FALSE") . "\n\n";

// 4. Try sending a test email
if (isEmailEnabled()) {
    echo "--- Sending test email to {$s['smtp_user']} ---\n";
    $result = sendEmail($s['smtp_user'], 'Test', 'Lecture Portal - Test Email', '<h2>It works!</h2><p>SMTP is configured correctly.</p>');
    if ($result === true) {
        echo "SUCCESS! Check your inbox.\n";
    } else {
        echo "FAILED: {$result}\n";
    }
} else {
    echo "Cannot test — isEmailEnabled() returned FALSE.\n";
    echo "\nChecking why:\n";
    echo "  smtp_enabled = '1'? " . ((!empty($s['smtp_enabled']) && $s['smtp_enabled'] === '1') ? 'YES' : 'NO') . "\n";
    echo "  smtp_user not empty? " . (!empty($s['smtp_user']) ? 'YES' : 'NO') . "\n";
    echo "  smtp_pass not empty? " . (!empty($s['smtp_pass']) ? 'YES' : 'NO') . "\n";
    echo "  PHPMailer file exists? " . (file_exists(__DIR__ . '/includes/../phpmailer/PHPMailer.php') ? 'YES' : 'NO') . "\n";
}

echo "\n** Delete this file after debugging **\n";
echo "</pre>";
