
<?php
session_start();
include 'conn.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_POST['email'])) {
    header('Location: forgot_password.php');
    exit;
}

$email = $_POST['email'];
// Check if user exists
$stmt = $conn->prepare('SELECT name FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo "<script>alert('Email not found!');window.location='forgot_password.php';</script>";
    exit();
}
$stmt->bind_result($name);
$stmt->fetch();
$stmt->close();

// Generate token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Store token in DB (create table if not exists: password_resets)
$conn->query("CREATE TABLE IF NOT EXISTS password_resets (email VARCHAR(255), token VARCHAR(64), expires_at DATETIME, used TINYINT DEFAULT 0)");
// Remove old tokens
$conn->query("DELETE FROM password_resets WHERE email = '" . $conn->real_escape_string($email) . "'");
$stmt = $conn->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $email, $token, $expires);
$stmt->execute();
$stmt->close();

// Send email
$link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=$token";
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'cutiesmiling@gmail.com';
    $mail->Password = 'ealv whiy sbas snks';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;
    $mail->setFrom('cutiesmiling@gmail.com', 'BrainBoost');
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Reset Your BrainBoost Password';
    $mail->Body = "<h2>Hi $name,</h2>" .
        "<p>We received a request to reset the password for your account linked to <b>$email</b>.<br>Click the button below to set a new password.</p>" .
        "<p><a href='$link' style='display:inline-block;padding:1rem 2rem;background:#2196f3;color:#fff;text-decoration:none;border-radius:12px;font-weight:600;font-size:1.2rem;margin:1rem 0;'>Reset My Password</a></p>" .
        "<p style='margin:1.5rem 0 0 0;font-size:0.95rem;'>Or copy and paste this link into your browser:<br><span style='background:#f5f5f5;padding:0.5rem 1rem;border-radius:8px;display:inline-block;'>$link</span></p>" .
        "<div style='margin:1.5rem 0 0 0;padding:1rem 1rem 1rem 2.5rem;background:#fff3cd;border:1px solid #ffeeba;border-radius:8px;color:#856404;'><b>⏰ This link expires at " . date('h:i A \o\n F j, Y', strtotime($expires)) . ".</b><br>If you didn't request a password reset, you can safely ignore this email — your password will not change.</div>" .
        "<p style='margin-top:2rem;font-size:0.9rem;color:#888;'>For security, this link can only be used once. If you need a new one, visit the <a href='" . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/forgot_password.php' style='color:#2196f3;'>forgot password page</a>.</p>";
    $mail->send();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reset Link Sent</title><style>body{background:#181a1b;color:#fff;font-family:Arial,sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;} .modal{background:#23272a;padding:2.5rem 2.5rem 2rem 2.5rem;border-radius:18px;box-shadow:0 2px 24px rgba(0,0,0,0.18);text-align:center;max-width:350px;width:100%;} .modal h2{font-size:1.5rem;margin-bottom:1rem;} .modal p{color:#cfcfcf;margin-bottom:2rem;} .modal button{padding:0.7rem 2.5rem;background:#2196f3;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;} .modal button:hover{background:#1769aa;}</style></head><body><div class="modal"><h2>Check Your Email</h2><p>A reset link has been sent to <b>' . htmlspecialchars($email) . '</b>.<br>Please check your inbox and follow the instructions to reset your password.</p><button onclick="window.location.href=\'index.php\'">OK</button></div></body></html>';
    exit();
} catch (Exception $e) {
    echo "<script>alert('Mailer Error: {$mail->ErrorInfo}');window.location='forgot_password.php';</script>";
}
