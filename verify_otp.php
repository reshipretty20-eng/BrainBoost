<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_otp = $_POST['otp'];
    $session_otp = $_SESSION['otp'] ?? '';
    $otp_expiry = $_SESSION['otp_expiry'] ?? '';
    $now = date('Y-m-d H:i:s');
    if ($user_otp == $session_otp && $now <= $otp_expiry) {
        // OTP is correct and not expired
        $_SESSION['otp_verified'] = true;
        header('Location: reset_password.php');
        exit();
    } else {
        echo "<script>alert('Invalid or expired OTP!');window.location='verify_otp.php';</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <style>
                /* Enhanced mobile responsiveness */
                @media (max-width: 480px) {
                    .container {
                        width: 98vw;
                        padding: 1.2rem 0.5rem;
                    }
                    h2 {
                        font-size: 1.3rem;
                    }
                    button {
                        font-size: 1rem;
                        padding: 0.7rem;
                    }
                }
                html { font-size: 16px; }
                @media (max-width: 375px) { html { font-size: 14px; } }
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 2rem 2.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.08);
            text-align: center;
            width: 350px;
        }
        h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-family: 'Montserrat', Arial, sans-serif;
            font-weight: 700;
        }
        p {
            color: #7a7a7a;
            margin-bottom: 1.5rem;
        }
        input[type="text"] {
            width: 100%;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid #d1d1d1;
            margin-bottom: 1.5rem;
            font-size: 1rem;
            text-align: center;
            letter-spacing: 0.2em;
        }
        button {
            width: 100%;
            padding: 0.9rem;
            background: #1db954;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover {
            background: #159c43;
        }
        a {
            display: block;
            margin-top: 1.2rem;
            color: #159c43;
            text-decoration: none;
            font-size: 1rem;
        }
    </style>
</head>
<body>
    <form class="container" action="verify_otp.php" method="POST">
        <h2>Verify OTP</h2>
        <p>Enter the 6-digit OTP sent to your email address. After verification, you can set a new password.</p>
        <input type="text" name="otp" maxlength="6" pattern="\d{6}" placeholder="Enter OTP" required>
        <button type="submit">Verify OTP &rarr;</button>
        <a href="forgot_password.php">&larr; Back</a>
    </form>
</body>
</html>
