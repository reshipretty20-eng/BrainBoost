<?php
session_start();
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');


if (!isset($_POST['email'])) {
    header('Location: forgot_password.php');
    exit;
}

$email = $_POST['email'];
$otp = rand(100000, 999999);
$otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
$_SESSION['otp'] = $otp;
$_SESSION['otp_email'] = $email;
$_SESSION['otp_expiry'] = $otp_expiry;

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com'; // Change to your SMTP server
    $mail->SMTPAuth = true;
    $mail->Username = 'cutiesmiling@gmail.com'; // Change to your email
    $mail->Password = 'ealv whiy sbas snks'; // Change to your email password or app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('cutiesmiling@gmail.com', 'BrainBoost OTP');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'Your BrainBoost OTP Code';
    $mail->Body = "<h2>Your OTP is: <b>$otp</b></h2>";

    $mail->send();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>OTP Sent</title><style>body{font-family:Arial,sans-serif;background:#f7f7f7;display:flex;justify-content:center;align-items:center;height:100vh;}.modal{background:#fff;padding:2rem 2.5rem;border-radius:12px;box-shadow:0 2px 16px rgba(0,0,0,0.18);text-align:center;width:350px;position:relative;}h2{font-size:2rem;margin-bottom:0.5rem;}p{color:#7a7a7a;margin-bottom:1.5rem;}button{width:100%;padding:0.9rem;background:#1db954;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;}button:hover{background:#159c43;}</style></head><body><div class="modal"><h2>OTP Sent!</h2><p>Please check your email for the OTP code.<br>Once you receive it, click below to enter the OTP and reset your password.</p><form action="verify_otp.php" method="get"><button type="submit">Enter OTP &rarr;</button></form></div></body></html>';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>OTP Sent</title><style>body{font-family:Arial,sans-serif;background:#f7f7f7;display:flex;justify-content:center;align-items:center;height:100vh;}.modal{background:#fff;padding:2rem 2.5rem;border-radius:12px;box-shadow:0 2px 16px rgba(0,0,0,0.18);text-align:center;width:350px;position:relative;}h2{font-size:2rem;margin-bottom:0.5rem;}p{color:#7a7a7a;margin-bottom:1.5rem;}button{width:100%;padding:0.9rem;background:#1db954;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;}button:hover{background:#159c43;}@media (max-width:480px){.modal{max-width:98vw;padding:1.2rem 0.5rem;}h2{font-size:1.1rem;}button{font-size:1rem;padding:0.7rem;}}html{font-size:16px;}@media (max-width:375px){html{font-size:14px;}}</style></head><body><div class="modal"><h2>OTP Sent!</h2><p>Please check your email for the OTP code.<br>Once you receive it, click below to enter the OTP and reset your password.</p><form action="verify_otp.php" method="get"><button type="submit">Enter OTP &rarr;</button></form></div></body></html>';
    exit();
} catch (Exception $e) {
    echo "<script>alert('Mailer Error: {$mail->ErrorInfo}');window.location='forgot_password.php';</script>";
}
