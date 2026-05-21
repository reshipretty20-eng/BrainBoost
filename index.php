<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BrainBoost - Cognitive Training for Students</title>

    <?php
    session_start();
    include 'conn.php';

    // Helper function to send OTP email using PHPMailer
    if (!function_exists('sendOtpEmail')) {
        function sendOtpEmail($to, $otp, $name) {
            require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
            require_once __DIR__ . '/PHPMailer/src/SMTP.php';
            require_once __DIR__ . '/PHPMailer/src/Exception.php';
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'cutiesmiling@gmail.com';
                $mail->Password = 'ealv whiy sbas snks';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;
                $mail->setFrom('cutiesmiling@gmail.com', 'BrainBoost OTP');
                $mail->addAddress($to, $name);
                $mail->isHTML(true);
                $mail->Subject = 'BrainBoost Registration: Your One-Time Password (OTP)';
                $mail->Body = '<div style="font-family:Segoe UI,Arial,sans-serif;background:#f8fafd;padding:32px 0;text-align:center;">
    <div style="max-width:480px;margin:0 auto;background:#fff;border-radius:16px;box-shadow:0 4px 24px #0001;padding:32px 32px 24px 32px;">
        <div style="background:linear-gradient(90deg,#5EB3FF 0%,#7B61FF 100%);border-radius:12px 12px 0 0;padding:18px 0 12px 0;">
            <span style="font-size:2.2rem;font-weight:700;color:#fff;letter-spacing:-1px;display:flex;align-items:center;justify-content:center;gap:10px;">
                <span style="font-size:2.2rem;">🧠</span> BrainBoost
            </span>
        </div>
        <div style="padding:28px 0 0 0;text-align:left;">
            <p style="font-size:1.1rem;color:#222;margin-bottom:18px;">Hello,<br><br>Thank you for registering with <b>BrainBoost</b>! We\'re excited to have you join our cognitive training platform.<br><br>To complete your registration, please enter the following One-Time Password (OTP) in the verification field:</p>
            <div style="background:#f4f8ff;border-radius:10px;padding:18px 0;margin:18px 0 18px 0;text-align:center;">
                <span style="font-size:2.2rem;letter-spacing:8px;font-weight:700;color:#5EB3FF;">' . $otp . '</span>
            </div>
            <div style="margin-bottom:18px;text-align:left;">
                <b>Important Security Notice:</b>
                <ul style="margin:10px 0 0 18px;padding:0;font-size:1rem;color:#222;">
                    <li>This OTP is valid for <b>10 minutes</b></li>
                    <li>Never share this code with anyone</li>
                    <li>BrainBoost staff will never ask for your OTP</li>
                </ul>
            </div>
            <p style="font-size:1rem;color:#222;">If you did not request this OTP, please ignore this email or contact our support team.</p>
            <p style="margin-top:24px;font-size:1rem;color:#222;">Best regards,<br><b>The BrainBoost Team</b></p>
        </div>
    </div>
</div>';
                $mail->send();
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
    }

    $error = '';
    $success = false;
    $isLogin = false; // Default to register mode

    $showOtpForm = false;
    $maskedEmail = '';
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $isLogin = isset($_POST['login']);
        if (isset($_POST['register'])) {
            $name = trim($_POST['studentName']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'] ?? '';
            $grade = $_POST['gradeLevel'];

            if (empty($name) || empty($email) || empty($password) || empty($grade) || empty($confirm_password)) {
                $error = 'All fields are required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } else {
                // Check if user already exists
                $stmt_check = $conn->prepare("SELECT id FROM users WHERE name = ? OR email = ?");
                $stmt_check->bind_param("ss", $name, $email);
                $stmt_check->execute();
                $result = $stmt_check->get_result();

                if ($result->num_rows > 0) {
                    $error = 'Username or email already exists.';
                } else {
                    // Generate OTP and store pending registration in session
                    $otp = rand(100000, 999999);
                    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    $conn->query("DELETE FROM otp_verifications WHERE email = '" . $conn->real_escape_string($email) . "'");
                    $stmt_insert = $conn->prepare("INSERT INTO otp_verifications (email, otp_code, expires_at) VALUES (?, ?, ?)");
                    $stmt_insert->bind_param("sss", $email, $otp, $expires);
                    $stmt_insert->execute();
                    $stmt_insert->close();
                    $_SESSION['pending_reg'] = [
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'grade' => $grade
                    ];
                    sendOtpEmail($email, $otp, $name);
                    $showOtpForm = true;
                    $maskedEmail = substr($email, 0, 2) . str_repeat('*', max(1, strpos($email, '@') - 2)) . substr($email, strpos($email, '@'));
                }
                $stmt_check->close();
            }
        } elseif (isset($_POST['verify_otp'])) {
            $entered_otp = trim($_POST['otp_code']);
            $pending = $_SESSION['pending_reg'] ?? null;
            if (!$pending) {
                $error = 'Session expired. Please register again.';
            } elseif (empty($entered_otp) || strlen($entered_otp) !== 6) {
                $error = 'Please enter the 6-digit OTP code.';
                $showOtpForm = true;
            } else {
                $email = $pending['email'];
                $now_php = date('Y-m-d H:i:s');
                $stmt = $conn->prepare("SELECT id FROM otp_verifications WHERE email = ? AND otp_code = ? AND used = 0 AND expires_at > ?");
                $stmt->bind_param("sss", $email, $entered_otp, $now_php);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows === 1) {
                    $upd = $conn->prepare("UPDATE otp_verifications SET used = 1 WHERE email = ?");
                    $upd->bind_param("s", $email);
                    $upd->execute();
                    $hashed = password_hash($pending['password'], PASSWORD_DEFAULT);
                    $now = date('Y-m-d H:i:s');
                    $ins = $conn->prepare("INSERT INTO users (name, email, password, grade, join_date, last_login_date, current_streak) VALUES (?, ?, ?, ?, ?, ?, 1)");
                    $ins->bind_param("ssssss", $pending['name'], $pending['email'], $hashed, $pending['grade'], $now, $now);
                    if ($ins->execute()) {
                        $new_id = $conn->insert_id;
                        unset($_SESSION['pending_reg']);
                        $success = true;
                        $_SESSION['user_id'] = $new_id;
                        $_SESSION['user_name'] = $pending['name'];
                        $_SESSION['user_grade'] = $pending['grade'];
                    } else {
                        $error = 'Registration failed. Please try again.';
                        $showOtpForm = true;
                    }
                } else {
                    $error = 'Invalid or expired OTP. Please try again.';
                    $showOtpForm = true;
                }
                $stmt->close();
            }
        } elseif (isset($_POST['login'])) {
            $name = trim($_POST['studentName']);
            $password = $_POST['password'];

            if (empty($name) || empty($password)) {
                $error = 'Username and password are required.';
            } else {
                // Check for admin login in the JSON file
                $admin_passwords = json_decode(file_get_contents('admin_passwords.json'), true);
                if (isset($admin_passwords[$name]) && $password === $admin_passwords[$name]) {
                    if ($name === 'admin') {
                        $_SESSION['admin_type'] = 'all';
                    } elseif ($name === 'admin_jhs') {
                        $_SESSION['admin_type'] = 'jhs';
                    } elseif ($name === 'admin_shs') {
                        $_SESSION['admin_type'] = 'shs';
                    } elseif ($name === 'admin_college') {
                        $_SESSION['admin_type'] = 'college';
                    }
                    $_SESSION['admin_name'] = $name;
                    $_SESSION['user_name'] = $name;
                    header('Location: admin.php');
                    exit;
                }
                
                // Check user
                $stmt = $conn->prepare("SELECT id, password, grade, last_login_date, current_streak, user_status, deactivation_reason FROM users WHERE name = ?");
                $stmt->bind_param("s", $name);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows == 1) {
                    $user = $result->fetch_assoc();
                    if ($user['user_status'] !== 'Active') {
                        $reason = $user['deactivation_reason'] ?? '';
                        $error = 'Your account has been deactivated.                    Reason: ' . ($reason ?? '');
                         
                    } elseif (password_verify($password, $user['password'])) {
                        // Set timezone to Philippines
                        date_default_timezone_set('Asia/Manila');
                        $current_date = date('Y-m-d');
                        // Calculate streak
                        $last_login = $user['last_login_date'] ? date('Y-m-d', strtotime($user['last_login_date'])) : null;
                        $streak = $user['current_streak'] ?? 0;
                        if ($last_login === null) {
                            $streak = 1;
                        } elseif ($last_login === $current_date) {
                            // Already logged in today, keep streak
                        } elseif ($last_login === date('Y-m-d', strtotime('-1 day'))) {
                            $streak += 1;
                        } else {
                            $streak = 1;
                        }
                        // Update last_login_date and streak
                        $update_stmt = $conn->prepare("UPDATE users SET last_login_date = NOW(), current_streak = ? WHERE id = ?");
                        $update_stmt->bind_param("ii", $streak, $user['id']);
                        $update_stmt->execute();
                        $update_stmt->close();
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_grade'] = $user['grade'];
                        header('Location: index.php');
                        exit;
                    } else {
                        $error = 'Invalid password.';
                    }
                } else {
                    $error = 'User not found.';
                }
                $stmt->close();
            }
        }
    }

    // Handle password reset request
    if (isset($_POST['request_reset']) && isset($_POST['reset_username'])) {
        $reset_username = trim($_POST['reset_username']);
        $reset_success = false;
        if (!empty($reset_username)) {
            // Check if user exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE name = ?");
            $stmt->bind_param("s", $reset_username);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 1) {
                // Check if already requested
                $stmt->close();
                $stmt = $conn->prepare("SELECT id FROM reset_requests WHERE username = ?");
                $stmt->bind_param("s", $reset_username);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows == 0) {
                    // Insert request
                    $stmt->close();
                    $stmt = $conn->prepare("INSERT INTO reset_requests (username, requested_at) VALUES (?, NOW())");
                    $stmt->bind_param("s", $reset_username);
                    $stmt->execute();
                    $stmt->close();
                    $reset_message = 'Password reset request submitted successfully. Please wait 24 hours';
                    $reset_success = true;
                } else {
                    $reset_message = 'Reset request already pending for this user.';
                }
            } else {
                $reset_message = 'User not found.';
            }
        }
    }

    // Check if logged in
    $loggedIn = isset($_SESSION['user_id']);
    $userName = $loggedIn ? $_SESSION['user_name'] : '';
    $userGrade = $loggedIn ? $_SESSION['user_grade'] : '';
    
    // Fetch user stats from database
    $totalScore = 0;
    $gamesPlayed = 0;
    if ($loggedIn) {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT COALESCE(SUM(score), 0) as total, COUNT(*) as games FROM game_scores WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $totalScore = $row['total'];
            $gamesPlayed = $row['games'];
        }
        $stmt->close();
    }
    ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #0F1419;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            text-align: center;
            max-width: 500px;
            width: 100%;
        }

        /* ============ LOGIN FORM PAGE ============ */
        .login-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
        }

        .header {
            margin-bottom: 50px;
        }

        .logo {
            width: 90px;
            height: 90px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #1A1F24 0%, #5EB3FF 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            box-shadow: 0 10px 30px rgba(77, 163, 255, 0.15);
        }

        h1 {
            color: #E8EAED;
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        .subtitle {
            color: #E8EAED;
            font-size: 18px;
            font-weight: 400;
        }

        .form-container {
            background: #1A1F24;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid #2A3038;
            width: 100%;
        }

        .form-title {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .form-subtitle {
            color: #E8EAED;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }

        .form-label {
            display: block;
            color: #E8EAED;
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 12px 16px;
            background: #2A3038;
            border: 1px solid #3A4048;
            border-radius: 10px;
            color: #E8EAED;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-input {
            position: relative;
        }

        .form-input::before {
            content: '👤';
            position: absolute;
            left: 12px;
            font-size: 16px;
        }

        .form-input input {
            width: calc(100% - 30px);
            margin-left: 20px;
            background: transparent;
            border: none;
            color: #E8EAED;
            outline: none;
        }

        .form-input input::placeholder {
            color: #8A8E94;
        }

        .password-input {
            position: relative;
        }

        .password-input input {
            width: calc(100% - 60px);
            margin-left: 20px;
            padding-right: 40px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #8A8E94;
            cursor: pointer;
            font-size: 16px;
            padding: 4px;
            border-radius: 4px;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #5EB3FF;
        }

        .form-select {
            background: #2A3038;
            cursor: pointer;
            position: relative;
            padding: 0;
        }

        .select-wrapper {
            position: relative;
            width: 100%;
        }

        .select-button {
            width: 100%;
            padding: 12px 16px;
            background: #2A3038;
            border: 1px solid #3A4048;
            border-radius: 10px;
            color: #E8EAED;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: space-between;
        }

        .select-button:hover {
            background: #3A4048;
            border-color: #5EB3FF;
        }

        .select-button.active {
            background: #3A4048;
            border-color: #5EB3FF;
        }

        .select-option-icon {
            font-size: 16px;
        }

        .select-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #1A1F24;
            border: 1px solid #5EB3FF;
            border-top: none;
            border-radius: 0 0 10px 10px;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 10;
            margin-top: -1px;
        }

        .select-dropdown.show {
            max-height: 300px;
            opacity: 1;
            visibility: visible;
        }

        .select-option {
            padding: 14px 16px;
            color: #E8EAED;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .select-option:first-child {
            background: #3A4048;
        }

        .select-option:hover {
            background: #5EB3FF;
            color: #0F1419;
        }

        .submit-btn {
            width: 100%;
            padding: 14px 20px;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 10px;
            color: #0F1419;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.25);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(94, 179, 255, 0.35);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .arrow-icon {
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .submit-btn:hover .arrow-icon {
            transform: translateX(3px);
        }

        .toggle-link {
            color: #5EB3FF;
            cursor: pointer;
            font-size: 14px;
            margin-top: 20px;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .toggle-link:hover {
            color: #7BC4FF;
        }

        .toggle-container {
            display: flex;
            background: #2A3038;
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 30px;
            position: relative;
        }

        .toggle-btn {
            flex: 1;
            padding: 12px 20px;
            background: transparent;
            border: none;
            color: #8A8E94;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
        }

        .toggle-btn.active {
            color: #E8EAED;
        }

        .toggle-slider {
            position: absolute;
            top: 4px;
            left: 4px;
            width: calc(50% - 4px);
            height: calc(100% - 8px);
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border-radius: 8px;
            transition: transform 0.3s ease;
            z-index: 1;
        }

        .toggle-slider.login {
            transform: translateX(100%);
        }

        .error-message {
            color: #CC0000;
            font-size: 14px;
            margin-top: 10px;
            text-align: center;
        }

        .floating-notification {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0);
            background: #1A1F24;
            border: 2px solid #5EB3FF;
            border-radius: 20px;
            padding: 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            z-index: 1000;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .floating-notification.show {
            animation: floatIn 0.5s ease-out forwards;
            opacity: 1;
            pointer-events: auto;
        }

        .floating-notification.hide {
            animation: floatOut 0.5s ease-out forwards;
        }

        @keyframes floatIn {
            from {
                transform: translate(-50%, -50%) scale(0);
                opacity: 0;
            }
            to {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
        }

        @keyframes floatOut {
            from {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
            to {
                transform: translate(-50%, -50%) scale(0);
                opacity: 0;
            }
        }

        .notification-icon {
            font-size: 60px;
            animation: bounce 0.6s ease-out;
        }

        @keyframes bounce {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        .notification-title {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
        }

        .notification-message {
            color: #E8EAED;
            font-size: 14px;
            text-align: center;
            max-width: 250px;
        }

        /* ============ TRAINING PAGE ============ */
        .training-page {
            display: none;
            width: 100%;
            max-width: 100%;
            padding-bottom: 100px;
        }

        .training-page.active {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
        }

        body.show-training {
            align-items: flex-start;
            padding-top: 20px;
        }

        .training-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }

        .greeting-section {
            margin-bottom: 30px;
            text-align: left;
        }

        .greeting-text {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .daily-message {
            color: #E8EAED;
            font-size: 14px;
        }

        .daily-fact-box {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #5EB3FF;
            text-align: left;
        }

        .daily-fact-label {
            color: #5EB3FF;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .daily-fact-text {
            color: #E8EAED;
            font-size: 14px;
            line-height: 1.6;
            font-style: italic;
        }

        .stats-container {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            flex: 1;
            background: #1A1F24;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #2A3038;
            text-align: center;
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .stat-number {
            color: #5EB3FF;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #8A8E94;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .training-modules-title {
            color: #E8EAED;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .help-button {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #5EB3FF;
            background: #2A3038;
            color: #5EB3FF;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .help-button:hover {
            background: #5EB3FF;
            border-color: #5EB3FF;
            color: #0F1419;
        }

        .help-panel {
            display: none;
            background: #1A1F24;
            border: 1px solid #2A3038;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
            color: #E8EAED;
            max-width: 100%;
            text-align: left;
            font-size: 14px;
        }

        .help-panel.visible {
            display: block;
        }

        .help-panel h3 {
            margin-bottom: 8px;
            color: #5EB3FF;
            font-size: 15px;
        }

        .help-panel li {
            margin-bottom: 6px;
        }

        .modules-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .module-card {
            background: #1A1F24;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #2A3038;
            display: flex;
            align-items: center;
            gap: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: left;
            user-select: none;
        }

        .module-card:hover {
            background: #2A3038;
            border-color: #5EB3FF;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.15);
        }

        .module-card:active {
            transform: translateY(0);
        }

        .module-icon {
            font-size: 32px;
            min-width: 50px;
            text-align: center;
        }

        .module-content {
            flex: 1;
        }

        .module-title {
            color: #E8EAED;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .module-description {
            color: #8A8E94;
            font-size: 13px;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #1A1F24;
            border-top: 1px solid #2A3038;
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            z-index: 100;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #8A8E94;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            padding: 10px;
        }

        .nav-item:hover {
            color: #5EB3FF;
        }

        .nav-item.active {
            color: #5EB3FF;
        }

        .nav-icon {
            font-size: 24px;
        }

        .nav-label {
            font-size: 12px;
            font-weight: 500;
        }

        /* ============ MEMORY MATRIX GAME ============ */

        @media (max-width: 480px) {

        @media (max-width: 480px) {
            .form-container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 36px;
            }

            .subtitle {
                font-size: 16px;
            }

            .form-title {
                font-size: 20px;
            }

            .greeting-text {
                font-size: 24px;
            }

            .module-card {
                padding: 16px;
                gap: 12px;
            }

            .module-icon {
                font-size: 28px;
                min-width: 40px;
            }

            .module-title {
                font-size: 15px;
            }

            .module-description {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- LOGIN PAGE -->
        <div class="login-page" id="loginPage" style="display: <?php echo $loggedIn ? 'none' : 'flex'; ?>;">
            <div class="header">
                <div class="logo">🧠</div>
                <h1>BrainBoost</h1>
                <p class="subtitle">Cognitive Training for Students</p>
            </div>


            <?php if ($showOtpForm): ?>
            <div id="otpModal" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:#18191A;display:flex;align-items:center;justify-content:center;z-index:9999;">
                <div class="otp-modal-content">
                    <div class="otp-modal-icon">
                        <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="48" height="48" rx="12" fill="#E6F2FA"/>
                                        <g>
                                            <rect x="12" y="16" width="24" height="16" rx="3" fill="#fff" stroke="#5EB3FF" stroke-width="2"/>
                                            <rect x="12" y="16" width="24" height="6" rx="3" fill="#BFE3FF"/>
                                            <rect x="22" y="22" width="4" height="4" rx="2" fill="#5EB3FF"/>
                                        </g>
                                    </svg>
                    </div>
                    <h2 class="otp-modal-title">Check your email</h2>
                    <div class="otp-modal-desc">We sent a 6-digit code to<br><b><?php echo htmlspecialchars($maskedEmail); ?></b></div>
                    <div class="otp-modal-subdesc">Enter it below to verify your account.</div>
                    <form method="POST" id="otpForm" autocomplete="off" style="margin-bottom:0;">
                        <div class="otp-inputs">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required autofocus name="otp_1">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required name="otp_2">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required name="otp_3">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required name="otp_4">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required name="otp_5">
                            <input type="text" inputmode="numeric" maxlength="1" class="otp-input" required name="otp_6">
                        </div>
                        <input type="hidden" name="otp_code" id="otp_code">
                        <button type="submit" name="verify_otp" class="otp-btn">Verify & Create Account &rarr;</button>
                    </form>
                    <div class="otp-modal-footer">
                        <span id="resendText">Didn't receive it? Resend in <span id="resendTimer">51</span>s</span>
                        <br>
                        <a href="?" class="otp-back-link">&larr; Back to Register</a>
                    </div>
                    <?php if ($error): ?><div class="error-message" style="margin-top:10px;"> <?php echo htmlspecialchars($error); ?> </div><?php endif; ?>
                </div>
            </div>
            <style>
            .otp-modal-content {
                background: #18191A;
                border-radius: 18px;
                max-width: 400px;
                width: 100%;
                box-shadow: 0 8px 32px #0002;
                text-align: center;
                padding: 36px 28px 24px 28px;
                position: relative;
                font-family: inherit;
            }
            .otp-modal-icon { margin-bottom: 12px; }
            .otp-modal-title {
                font-size: 2rem;
                font-weight: 700;
                margin-bottom: 6px;
                color: #fff;
                font-family: inherit;
            }
            .otp-modal-desc {
                font-size: 1.1rem;
                color: #fff;
                margin-bottom: 2px;
            }
            .otp-modal-subdesc {
                font-size: 1rem;
                color: #b0b0b0;
                margin-bottom: 18px;
            }
            .otp-inputs {
                display: flex;
                gap: 10px;
                justify-content: center;
                margin-bottom: 18px;
            }
            .otp-input {
                width: 44px;
                height: 54px;
                border-radius: 10px;
                border: 2px solid #5EB3FF;
                background: #18191A;
                color: #5EB3FF;
                font-size: 2rem;
                text-align: center;
                outline: none;
                transition: border-color 0.2s, background 0.2s;
                font-family: inherit;
            }
            .otp-input:focus {
                border-color: #fff;
                background: #232526;
                color: #5EB3FF;
            }
            .otp-btn {
                width: 100%;
                background: #5EB3FF;
                color: #fff;
                border: none;
                border-radius: 8px;
                font-size: 1.1rem;
                font-weight: 600;
                padding: 14px 0;
                margin-bottom: 10px;
                cursor: pointer;
                transition: background 0.2s;
                font-family: inherit;
            }
            .otp-btn:hover {
                background: #3498db;
            }
            .otp-modal-footer {
                font-size: 0.98rem;
                color: #b0b0b0;
                margin-top: 8px;
            }
            .otp-back-link {
                color: #5EB3FF;
                text-decoration: none;
                font-weight: 500;
                margin-top: 8px;
                display: inline-block;
                transition: color 0.2s;
            }
            .otp-back-link:hover {
                color: #3498db;
            }
            </style>
            <script>
            // OTP input auto-focus and move
            const otpInputs = document.querySelectorAll('.otp-input');
            otpInputs.forEach((input, idx) => {
                input.addEventListener('input', function() {
                    if (this.value.length === 1 && idx < otpInputs.length - 1) {
                        otpInputs[idx + 1].focus();
                    }
                    if (this.value.length > 1) {
                        this.value = this.value.slice(0, 1);
                    }
                });
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Backspace' && !this.value && idx > 0) {
                        otpInputs[idx - 1].focus();
                    }
                });
            });
            // On submit, combine values
            document.getElementById('otpForm').addEventListener('submit', function(e) {
                let code = '';
                otpInputs.forEach(inp => { code += inp.value; });
                document.getElementById('otp_code').value = code;
            });
            // Focus first input
            otpInputs[0].focus();
            // Resend timer
            let timer = 51;
            const timerSpan = document.getElementById('resendTimer');
            const resendText = document.getElementById('resendText');
            const resendLink = document.createElement('a');
            resendLink.textContent = 'Resend code';
            resendLink.href = '?resend_otp=1';
            resendLink.style.color = '#34A853';
            resendLink.style.fontWeight = '500';
            resendLink.style.marginLeft = '4px';
            resendLink.style.textDecoration = 'none';
            resendLink.addEventListener('mouseover', function(){this.style.color='#24913c'});
            resendLink.addEventListener('mouseout', function(){this.style.color='#34A853'});
            let interval = setInterval(function() {
                timer--;
                timerSpan.textContent = timer;
                if (timer <= 0) {
                    clearInterval(interval);
                    resendText.innerHTML = '';
                    resendText.appendChild(resendLink);
                }
            }, 1000);
            </script>
            <style>
            /* OTP modal overlays, registration form stays interactive */
            #otpModal { pointer-events: auto !important; }
            </style>
            <script>
            // Focus OTP input immediately
            var otpInput = document.querySelector('#otpModal input[name="otp_code"]');
            if (otpInput) otpInput.focus();
            // Optional: Close modal on Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.location.href = window.location.pathname;
                }
            });
            </script>
            <?php else: ?>
            <form class="form-container" method="POST" id="authForm">
                <div class="toggle-container">
                    <button type="button" class="toggle-btn active" id="registerBtn">Register</button>
                    <button type="button" class="toggle-btn" id="loginBtn">Login</button>
                    <div class="toggle-slider" id="toggleSlider"></div>
                </div>

                <h2 class="form-title" id="formTitle">Create Account</h2>
                <p class="form-subtitle" id="formSubtitle">Join to track your brain scores</p>

                <div class="form-group">
                    <label class="form-label" for="studentName">Student Name</label>
                    <div class="form-input">
                        <input type="text" id="studentName" name="studentName" placeholder="Enter your name" required>
                    </div>
                </div>

                <div class="form-group" id="emailGroup">
                    <label class="form-label" for="email">Email Address</label>
                    <div class="form-input">
                        <input type="email" id="email" name="email" placeholder="Enter your email" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Create Password</label>
                    <div class="form-input password-input">
                        <input type="password" id="password" name="password" placeholder="Create a password" pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z0-9]{8,}$" required title="Password must contain at least 8 characters with uppercase, lowercase, and numbers (no special characters)">
                        <button type="button" class="password-toggle" id="passwordToggle" title="Show password">👁️</button>
                    </div>
                    <div id="passwordStrengthInfo" style="font-size: 12px; color: #a0aec0; margin-top: 5px; display: none;">
                        <span id="pw-length-x">✗</span> At least 8 characters<br>
                        <span id="pw-upper-x">✗</span> Uppercase (A-Z)<br>
                        <span id="pw-lower-x">✗</span> Lowercase (a-z)<br>
                        <span id="pw-num-x">✗</span> Numbers (0-9)
                    </div>
                </div>
                <div class="form-group" id="confirmPasswordGroup">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <div class="form-input password-input">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        <button type="button" class="password-toggle" id="confirmPasswordToggle" title="Show password">👁️</button>
                    </div>
                </div>

                <div class="form-group" id="forgotPasswordGroup">
                    <a href="forgot_password.php" id="forgotPasswordLink" style="color: #5EB3FF; text-decoration: none; font-size: 14px;">Forgot Password?</a>
                </div>

                <div class="form-group" id="gradeGroup">
                    <label class="form-label">Grade Level</label>
                    <div class="select-wrapper">
                        <button type="button" class="select-button" id="selectButton">
                            <span class="select-option-icon">🎮</span>
                            <span id="selectedValue">Junior High (6 Games)</span>
                            <span style="margin-left: auto;">▼</span>
                        </button>
                        <div class="select-dropdown" id="selectDropdown">
                            <div class="select-option" data-value="Junior High (6 Games)">
                                <span class="select-option-icon">🎮</span>
                                Junior High (6 Games)
                            </div>
                            <div class="select-option" data-value="Senior High (6 Games)">
                                <span class="select-option-icon">🎮</span>
                                Senior High (6 Games)
                            </div>
                            <div class="select-option" data-value="College (6 Games)">
                                <span class="select-option-icon">🎮</span>
                                College (6 Games)
                            </div>
                        </div>
                        <input type="hidden" id="gradeLevel" name="gradeLevel" value="Junior High (6 Games)">
                    </div>
                </div>

                <div class="form-group" id="termsGroup">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #E8EAED;">
                        <input type="checkbox" id="termsCheckbox" name="terms" required style="width:18px;height:18px;vertical-align:middle;">
                        I agree to the <a href="#" id="showTerms" style="color:#5EB3FF;text-decoration:underline;">Terms & Conditions</a>
                    </label>
                </div>

                <button type="submit" class="submit-btn" id="submitBtn" name="register" style="display: block; width: 100%;" tabindex="0">
                    Send Verification Code
                    <span class="arrow-icon">→</span>
                </button>

                                <?php if ($error && strpos($error, '__SHOW_DEACTIVATED_POPUP__') === 0): ?>
                                <div id="deactivatedModal" class="modal">
                                    <div class="modal-content">
                                        <button class="close-x" onclick="closeModal()">&times;</button>
                                        <h2>Oops!</h2>
                                        <p>Your account is deactivated.</p>
                                        <?php 
                                            $reason = '';
                                            if (strpos($error, '__SHOW_DEACTIVATED_POPUP__') === 0) {
                                                $reason = substr($error, strlen('__SHOW_DEACTIVATED_POPUP__'));
                                            }
                                        ?>
                                        <?php if (!empty($reason)): ?>
                                            <p><b>Reason:</b> <?php echo htmlspecialchars($reason); ?></p>
                                        <?php endif; ?>
                                        <p>Please contact your admin.</p>
                                        <button onclick="closeModal()">Close</button>
                                    </div>
                                </div>
                                <style>
                                .modal {
                                    display: block;
                                    position: fixed;
                                    z-index: 9999;
                                    left: 0;
                                    top: 0;
                                    width: 100vw;
                                    height: 100vh;
                                    overflow: auto;
                                    background: rgba(0,0,0,0.7);
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                }
                                .modal-content {
                                    background: #fff;
                                    padding: 30px 40px;
                                    border-radius: 12px;
                                    text-align: center;
                                    color: #b30000;
                                    font-family: Arial, sans-serif;
                                    min-width: 320px;
                                    box-shadow: 0 2px 16px #0002;
                                    position: relative;
                                }
                                .modal-content h2 {
                                    margin-top: 0;
                                    color: #b30000;
                                    font-size: 2em;
                                    font-weight: bold;
                                }
                                .modal-content b {
                                    color: #b30000;
                                }
                                .modal-content button {
                                    margin-top: 18px;
                                    padding: 8px 24px;
                                    border: none;
                                    background: #b30000;
                                    color: #fff;
                                    border-radius: 6px;
                                    cursor: pointer;
                                    font-size: 1em;
                                }
                                .modal-content .close-x {
                                    position: absolute;
                                    top: 18px;
                                    right: 24px;
                                    font-size: 2em;
                                    color: #b30000;
                                    cursor: pointer;
                                    font-weight: bold;
                                    line-height: 1;
                                    background: none;
                                    border: none;
                                }
                                </style>
                                <script>
                                function closeModal() {
                                    document.getElementById('deactivatedModal').style.display = 'none';
                                }
                                </script>
                                <?php elseif ($error): ?>
                                <div class="error-message"><?php echo $error; ?></div>
                                <?php endif; ?>
                        <!-- Terms Modal -->
                        <div id="termsModal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(24,25,26,0.95);z-index:10000;align-items:center;justify-content:center;">
                            <div style="background:#18191A;border-radius:18px;max-width:500px;width:90vw;box-shadow:0 8px 32px #0002;text-align:left;padding:36px 28px 24px 28px;position:relative;color:#E8EAED;overflow-y:auto;max-height:80vh;">
                                <h2 style="font-size:1.5rem;font-weight:700;margin-bottom:12px;">Terms & Conditions</h2>
                                <div style="font-size:1rem;line-height:1.6;max-height:60vh;overflow-y:auto;">
                                    <p>By creating an account, you agree to use BrainBoost for educational and personal development purposes only. You agree not to misuse the platform, attempt to disrupt its services, or share your account credentials with others. Your data will be handled in accordance with our privacy policy. For full details, contact the administrator.</p>
                                    <ul style="margin-left:18px;">
                                        <li>Respect other users and do not engage in cheating or disruptive behavior.</li>
                                        <li>Do not attempt to hack, reverse engineer, or exploit the system.</li>
                                        <li>All scores and progress are subject to review by administrators.</li>
                                        <li>By registering, you consent to receive emails related to your account and platform updates.</li>
                                    </ul>
                                    <p style="margin-top:12px;">If you do not agree to these terms, please do not register.</p>
                                </div>
                                <button id="closeTerms" style="margin-top:18px;background:#5EB3FF;color:#fff;border:none;border-radius:8px;font-size:1rem;font-weight:600;padding:10px 24px;cursor:pointer;float:right;">Close</button>
                            </div>
                        </div>
            </form>
            <?php endif; ?>

            <!-- Hidden form for password reset request -->
            <form id="resetForm" method="POST" style="display: none;">
                <input type="hidden" name="request_reset" value="1">
                <input type="hidden" id="resetUsername" name="reset_username" value="">
            </form>
        </div>
    <script>
    // Terms modal logic
    document.getElementById('showTerms').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('termsModal').style.display = 'flex';
    });
    document.getElementById('closeTerms').addEventListener('click', function() {
        document.getElementById('termsModal').style.display = 'none';
    });
    // Prevent form submit if terms not checked (extra safety)
    document.getElementById('authForm').addEventListener('submit', function(e) {
        // Only block submit if REGISTER mode and terms not checked
        if (!isLoginMode && !document.getElementById('termsCheckbox').checked) {
            e.preventDefault();
            showNotification('error', 'Terms Required', 'You must agree to the Terms & Conditions to register.');
            return false;
        }
        // In login mode, allow submit
    });
    </script>

        <!-- TRAINING PAGE -->
        <div class="training-page" id="trainingPage" style="display: <?php echo $loggedIn ? 'flex' : 'none'; ?>;">
            <div class="training-container">
                <div class="greeting-section">
                    <div class="greeting-text">Hello, <span id="userGreeting"><?php echo htmlspecialchars($userName); ?></span></div>
                    <div class="daily-message">✨ Ready for your daily workout?</div>
                </div>

                <div class="daily-fact-box">
                    <div class="daily-fact-label">💡 DAILY FACT</div>
                    <div class="daily-fact-text" id="dailyFactText">
                        Loading daily fact...
                    </div>
                </div>

                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number" id="totalScoreStat"><?php echo $totalScore; ?></div>
                        <div class="stat-label">TOTAL SCORE</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📈</div>
                        <div class="stat-number" id="sessionsStat"><?php echo $gamesPlayed; ?></div>
                        <div class="stat-label">SESSIONS</div>
                    </div>
                </div>

                <div class="training-modules-title">
                    <span>⚡</span> Training Modules
                    <button class="help-button" id="modulesHelpBtn" title="Learn how to play each game">?</button>
                </div>

                <div class="help-panel" id="modulesHelpPanel">
                    <h3>Game Guides</h3>
                    <ul id="guideList">
                    </ul>
                </div>

                <div class="modules-list">
                    <div class="module-card" data-grade="jhs" onclick="window.location.href='memory_matrix.php'">
                        <div class="module-icon">🧩</div>
                        <div class="module-content">
                            <div class="module-title">Memory Matrix</div>
                            <div class="module-description">Train Visuospatial Memory</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="jhs" onclick="window.location.href='speed_match.php'">
                        <div class="module-icon">⚡</div>
                        <div class="module-content">
                            <div class="module-title">Speed Match</div>
                            <div class="module-description">Improve Processing Speed</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="jhs" onclick="window.location.href='Color_Memory.php'">
                        <div class="module-icon">🎨</div>
                        <div class="module-content">
                            <div class="module-title">Color Memory</div>
                            <div class="module-description">Repeat the color sequence</div>
                        </div>
                    </div>

                    <!-- New JHS Games -->
                    <div class="module-card" data-grade="jhs" onclick="window.location.href='Shape_Shifter.php'">
                        <div class="module-icon">🔷</div>
                        <div class="module-content">
                            <div class="module-title">Shape Shifter</div>
                            <div class="module-description">Find the odd shape out</div>
                        </div>
                    </div>
                    <div class="module-card" data-grade="jhs" onclick="window.location.href='Word_Bridge.php'">
                        <div class="module-icon">🌉</div>
                        <div class="module-content">
                            <div class="module-title">Word Bridge</div>
                            <div class="module-description">Connect the words logically</div>
                        </div>
                    </div>
                    <div class="module-card" data-grade="jhs" onclick="window.location.href='Quick_Sorter.php'">
                        <div class="module-icon">↕️</div>
                        <div class="module-content">
                            <div class="module-title">Quick Sorter</div>
                            <div class="module-description">Sort items as fast as you can</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="shs" onclick="window.location.href='mental_math.php'">
                        <div class="module-icon">🧮</div>
                        <div class="module-content">
                            <div class="module-title">Mental Math</div>
                            <div class="module-description">Enhance Calculation Speed</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="shs" onclick="window.location.href='focus_flow.php'">
                        <div class="module-icon">🎯</div>
                        <div class="module-content">
                            <div class="module-title">Focus Flow</div>
                            <div class="module-description">Test Reaction Time</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="shs" onclick="window.location.href='word_wizard.php'">
                        <div class="module-icon">📝</div>
                        <div class="module-content">
                            <div class="module-title">Word Wizard</div>
                            <div class="module-description">Verbal Fluency Challenge</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="shs" onclick="window.location.href='logic_sequence.php'">
                        <div class="module-icon">🔢</div>
                        <div class="module-content">
                            <div class="module-title">Logic Sequence</div>
                            <div class="module-description">Deductive Reasoning</div>
                        </div>
                    </div>

                    <!-- Bagong laro: Logic Ladder -->
                    <div class="module-card" data-grade="shs" onclick="window.location.href='logic_ladder.php'">
                        <div class="module-icon">🪜</div>
                        <div class="module-content">
                            <div class="module-title">Logic Ladder</div>
                            <div class="module-description">Critical thinking challenge</div>
                        </div>
                    </div>
                    <!-- Bagong laro: Number Tap (SHS) -->
                    <div class="module-card" data-grade="shs" onclick="window.location.href='Number_Tap.php'">
                        <div class="module-icon">🔢</div>
                        <div class="module-content">
                            <div class="module-title">Number Tap</div>
                            <div class="module-description">Tap numbers in order as fast as you can</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='stroop_Effect.php'">
                        <div class="module-icon">🎨</div>
                        <div class="module-content">
                            <div class="module-title">Stroop Effect</div>
                            <div class="module-description">Inhibitory control & attention</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='word_wrap.php'">
                        <div class="module-icon">🧩</div>
                        <div class="module-content">
                            <div class="module-title">Word Wrap</div>
                            <div class="module-description">Language processing challenge</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='Reflex_Racer.php'">
                        <div class="module-icon">🏎️</div>
                        <div class="module-content">
                            <div class="module-title">Reflex Racer</div>
                            <div class="module-description">Speed and decision making</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='Reaction_Master.php'">
                        <div class="module-icon">⚡</div>
                        <div class="module-content">
                            <div class="module-title">Reaction Master</div>
                            <div class="module-description">Fast stimuli response</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='memory_card_flip.php'">
                        <div class="module-icon">🃏</div>
                        <div class="module-content">
                            <div class="module-title">Memory Card Flip</div>
                            <div class="module-description">Visual memory matching</div>
                        </div>
                    </div>

                    <div class="module-card" data-grade="college" onclick="window.location.href='Focus_Finder.php'">
                        <div class="module-icon">🎯</div>
                        <div class="module-content">
                            <div class="module-title">Focus Finder</div>
                            <div class="module-description">Sustained attention training</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FLOATING NOTIFICATION -->
        <div class="floating-notification" id="floatingNotification">
            <div class="notification-icon" id="notificationIcon"></div>
            <div class="notification-title" id="notificationTitle"></div>
            <div class="notification-message" id="notificationMessage"></div>
        </div>

        <!-- BOTTOM NAVIGATION -->
        <div class="bottom-nav" id="bottomNav" style="display: <?php echo $loggedIn ? 'flex' : 'none'; ?>;">
            <div class="nav-item active" id="homeNav" onclick="window.location.href='index.php'">
                <div class="nav-icon">🏠</div>
                <div class="nav-label">HOME</div>
            </div>
            <div class="nav-item" id="analysisNav" onclick="window.location.href='analysis.php'">
                <div class="nav-icon">📊</div>
                <div class="nav-label">STATS</div>
            </div>
            <div class="nav-item" id="profileNav" onclick="window.location.href='profile.php'">
                <div class="nav-icon">👤</div>
                <div class="nav-label">PROFILE</div>
            </div>
        </div>
    </div>

    <script>
        // Daily facts array
        const dailyFacts = [
            "Your brain literally rewires itself every time you learn something new. When you're mastering a new skill like playing an instrument or learning a new language, your brain isn't just storing information; it's actively strengthening the specific neural connections you use for that task, making those pathways faster and more efficient—a process called \"neuroplasticity\".",
            "The human brain uses about 20% of the body's total energy despite being only 2% of body weight. This is why glucose (from food) is so important for cognitive function—your brain is an energy-hungry powerhouse that needs consistent fuel to perform optimally.",
            "You have more neural connections in your brain than there are stars in the universe. Your brain contains roughly 86 billion neurons, each connected to thousands of others, creating trillions of synaptic connections that form the basis of your thoughts, memories, and learning.",
            "Sleeping is when your brain consolidates memories. During sleep, especially during REM (rapid eye movement) sleep, your brain replays the day's experiences and transfers them from short-term to long-term memory—making sleep essential for learning and retention.",
            "The brain can form new neurons throughout your entire life, a process called neurogenesis. This is particularly active in the hippocampus, the region responsible for memory formation, and is enhanced by physical exercise, learning, and mental stimulation.",
            "Multitasking actually reduces your efficiency by up to 40%. When you switch between tasks, your brain needs time to refocus, and you lose productivity and make more mistakes. Focusing on one task at a time leverages your brain's working memory more effectively.",
            "Your brain is on 'autopilot' about 47% of the time. This default mode network activation (when you're mind-wandering) is actually crucial for creativity, problem-solving, and consolidating memories—so daydreaming isn't a waste; it's productive thinking.",
            "Learning a new skill increases gray matter density in specific brain regions. Research shows that learning to play an instrument, speak a language, or master a sport physically changes the structure of your brain, making it larger and more efficient in relevant areas.",
            "Your brain processes visual information faster than any other sensory input. It takes only 13 milliseconds to process an image your eyes see, which is why visual memory tends to be stronger than memory for abstract information.",
            "Stress hormones like cortisol can shrink the hippocampus, your brain's memory center. Chronic stress impairs learning and memory formation, while relaxation techniques and exercise help reduce cortisol levels and protect cognitive function."
        ];

        const selectButton = document.getElementById('selectButton');
        const selectDropdown = document.getElementById('selectDropdown');
        const selectedValue = document.getElementById('selectedValue');
        const gradeLevelInput = document.getElementById('gradeLevel');
        const options = document.querySelectorAll('.select-option');

        // Toggle functionality
        const registerBtn = document.getElementById('registerBtn');
        const loginBtn = document.getElementById('loginBtn');
        const toggleSlider = document.getElementById('toggleSlider');
        const formTitle = document.getElementById('formTitle');
        const formSubtitle = document.getElementById('formSubtitle');
        const passwordLabel = document.querySelector('label[for="password"]');
        const passwordInput = document.getElementById('password');
        const passwordStrengthInfo = document.getElementById('passwordStrengthInfo');
        const gradeGroup = document.getElementById('gradeGroup');
        const submitBtn = document.getElementById('submitBtn');

        let isLoginMode = false;

        function toggleMode(loginMode) {
            isLoginMode = loginMode;

            const confirmPasswordGroup = document.getElementById('confirmPasswordGroup');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const emailGroup = document.getElementById('emailGroup');

            if (loginMode) {
                registerBtn.classList.remove('active');
                loginBtn.classList.add('active');
                toggleSlider.classList.add('login');
                formTitle.textContent = 'Login';
                formSubtitle.textContent = 'Welcome back!';
                passwordLabel.textContent = 'Password';
                passwordInput.placeholder = 'Enter password';
                passwordInput.removeAttribute('pattern');
                passwordInput.removeAttribute('required');
                if (passwordStrengthInfo) {
                    passwordStrengthInfo.style.display = 'none';
                }
                gradeGroup.style.display = 'none';
                forgotPasswordGroup.style.display = 'block';
                submitBtn.name = 'login';
                submitBtn.innerHTML = 'Login <span class="arrow-icon">→</span>';
                submitBtn.type = 'submit';
                submitBtn.disabled = false;
                submitBtn.style.display = 'block';
                // Remove confirm password field from DOM in login mode
                if (confirmPasswordGroup) confirmPasswordGroup.parentNode.removeChild(confirmPasswordGroup);
                // Remove email field from DOM in login mode
                if (emailGroup) emailGroup.parentNode.removeChild(emailGroup);
            } else {
                loginBtn.classList.remove('active');
                registerBtn.classList.add('active');
                toggleSlider.classList.remove('login');
                formTitle.textContent = 'Create Account';
                formSubtitle.textContent = 'Join to track your brain scores';
                passwordLabel.textContent = 'Create Password';
                passwordInput.placeholder = 'Create a password';
                passwordInput.setAttribute('pattern', '^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)[a-zA-Z0-9]{8,}$');
                passwordInput.setAttribute('required', 'required');
                if (passwordStrengthInfo) {
                    passwordStrengthInfo.style.display = 'none';
                }
                gradeGroup.style.display = 'block';
                forgotPasswordGroup.style.display = 'none';
                submitBtn.name = 'register';
                submitBtn.innerHTML = 'Send Verification Code <span class="arrow-icon">→</span>';
                submitBtn.type = 'submit';
                submitBtn.disabled = false;
                submitBtn.style.display = 'block';
                // Re-insert confirm password and email fields if missing
                const form = document.getElementById('authForm');
                if (!document.getElementById('confirmPasswordGroup')) {
                    const confirmDiv = document.createElement('div');
                    confirmDiv.className = 'form-group';
                    confirmDiv.id = 'confirmPasswordGroup';
                    confirmDiv.innerHTML = `
                        <label class="form-label" for="confirm_password">Confirm Password</label>
                        <div class="form-input password-input">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                            <button type="button" class="password-toggle" id="confirmPasswordToggle" title="Show password">👁️</button>
                        </div>
                    `;
                    form.insertBefore(confirmDiv, document.getElementById('forgotPasswordGroup'));
                }
                if (!document.getElementById('emailGroup')) {
                    const emailDiv = document.createElement('div');
                    emailDiv.className = 'form-group';
                    emailDiv.id = 'emailGroup';
                    emailDiv.innerHTML = `
                        <label class="form-label" for="email">Email Address</label>
                        <div class="form-input">
                            <input type="email" id="email" name="email" placeholder="Enter your email" required>
                        </div>
                    `;
                    form.insertBefore(emailDiv, document.getElementById('password').parentNode.parentNode.nextSibling);
                }
            }

            // Re-attach password toggle listeners every mode switch
            resetToggleButton('passwordToggle', 'password');
            resetToggleButton('confirmPasswordToggle', 'confirm_password');
        }

        // Utility function to reset password toggle listeners
        function resetToggleButton(toggleId, inputId) {
            const oldToggle = document.getElementById(toggleId);
            if (!oldToggle) return;
            const newToggle = oldToggle.cloneNode(true);
            oldToggle.parentNode.replaceChild(newToggle, oldToggle);
            const input = document.getElementById(inputId);
            if (newToggle && input) {
                newToggle.addEventListener('click', function () {
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    this.textContent = isPassword ? '🙈' : '👁️';
                    this.title = isPassword ? 'Hide password' : 'Show password';
                });
            }
        }

        // Attach password toggle listeners on initial page load
        document.addEventListener('DOMContentLoaded', function() {
            resetToggleButton('passwordToggle', 'password');
            resetToggleButton('confirmPasswordToggle', 'confirm_password');
               // Ensure correct submit button name on page load
               // If login button is active, set to login, else register
               if (loginBtn.classList.contains('active')) {
                   toggleMode(true);
               } else {
                   toggleMode(false);
               }
        });

        registerBtn.addEventListener('click', () => toggleMode(false));
        loginBtn.addEventListener('click', () => toggleMode(true));

        // Password strength info display
        passwordInput.addEventListener('focus', () => {
            if (!isLoginMode && passwordStrengthInfo) {
                passwordStrengthInfo.style.display = 'block';
            }
        });

        passwordInput.addEventListener('blur', () => {
            if (passwordInput.value === '' && passwordStrengthInfo) {
                passwordStrengthInfo.style.display = 'none';
            }
        });

        // Show/hide password for password and confirm password fields
        function setupPasswordToggle(toggleId, inputId) {
            const toggle = document.getElementById(toggleId);
            const input = document.getElementById(inputId);
            if (toggle && input) {
                toggle.addEventListener('click', function () {
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    this.textContent = isPassword ? '🙈' : '👁️';
                    this.title = isPassword ? 'Hide password' : 'Show password';
                });
            }
        }
        setupPasswordToggle('passwordToggle', 'password');
        setupPasswordToggle('confirmPasswordToggle', 'confirm_password');

        // Show info on input change in register mode and validate password
        passwordInput.addEventListener('input', () => {
            if (!isLoginMode && passwordStrengthInfo) {
                passwordStrengthInfo.style.display = 'block';
                const val = passwordInput.value;
                // Validation checks
                const hasUpper = /[A-Z]/.test(val);
                const hasLower = /[a-z]/.test(val);
                const hasNum = /[0-9]/.test(val);
                const hasLen = val.length >= 8;

                document.getElementById('pw-length-x').textContent = hasLen ? '✓' : '✗';
                document.getElementById('pw-length-x').style.color = hasLen ? '#4caf50' : '#ff6b6b';
                document.getElementById('pw-upper-x').textContent = hasUpper ? '✓' : '✗';
                document.getElementById('pw-upper-x').style.color = hasUpper ? '#4caf50' : '#ff6b6b';
                document.getElementById('pw-lower-x').textContent = hasLower ? '✓' : '✗';
                document.getElementById('pw-lower-x').style.color = hasLower ? '#4caf50' : '#ff6b6b';
                document.getElementById('pw-num-x').textContent = hasNum ? '✓' : '✗';
                document.getElementById('pw-num-x').style.color = hasNum ? '#4caf50' : '#ff6b6b';
            }
        });

        // Preserve email field value on form toggle (optional, for better UX)
        const emailInput = document.getElementById('email');
        if (emailInput) {
            emailInput.value = emailInput.value || '';
        }

        // Optional: Email validation feedback (basic)
        if (emailInput) {
            emailInput.addEventListener('input', function() {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailPattern.test(emailInput.value)) {
                    emailInput.style.borderColor = '#ff6b6b';
                } else {
                    emailInput.style.borderColor = '';
                }
            });
        }

        // Forgot password link now goes directly to forgot_password.php

        // Floating Notification
        const floatingNotification = document.getElementById('floatingNotification');
        const notificationIcon = document.getElementById('notificationIcon');
        const notificationTitle = document.getElementById('notificationTitle');
        const notificationMessage = document.getElementById('notificationMessage');

        function showNotification(type, title, message) {
            if (type === 'success') {
                notificationIcon.textContent = '✓';
                notificationIcon.style.color = '#4caf50';
                notificationTitle.textContent = title;
                notificationMessage.textContent = message;
            } else if (type === 'error') {
                notificationIcon.textContent = '✕';
                notificationIcon.style.color = '#ff6b6b';
                notificationTitle.textContent = title;
                notificationMessage.textContent = message;
            }

            floatingNotification.classList.remove('hide');
            floatingNotification.classList.add('show');

            setTimeout(() => {
                if (type === 'success') {
                    // Clear the form
                    document.getElementById('studentName').value = '';
                    document.getElementById('password').value = '';
                    selectedValue.textContent = 'Junior High (2 Games)';
                    gradeLevelInput.value = 'Junior High (2 Games)';
                    
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 1500);
                } else {
                    floatingNotification.classList.remove('show');
                    floatingNotification.classList.add('hide');
                }
            }, 2000);
        }

        // Check for notifications on page load
        window.addEventListener('DOMContentLoaded', () => {
            <?php if ($success): ?>
            showNotification('success', 'Account Created!', 'Your account has been successfully created. Get ready to train!');
            <?php elseif ($error): ?>
            showNotification('error', 'Oops!', '<?php echo addslashes($error); ?>');
            <?php elseif (isset($reset_message)): ?>
            <?php if ($reset_success): ?>
            showNotification('success', 'Reset Requested', '<?php echo addslashes($reset_message); ?>');
            <?php else: ?>
            showNotification('error', 'Oops!', '<?php echo addslashes($reset_message); ?>');
            <?php endif; ?>
            <?php endif; ?>

            <?php if ($loggedIn): ?>
            // Load daily fact (refresh once every 24 hours)
            const savedFact = localStorage.getItem('dailyFact');
            const savedTimestamp = parseInt(localStorage.getItem('dailyFactTimestamp') || '0', 10);
            const now = Date.now();
            const oneDayMs = 24 * 60 * 60 * 1000;

            if (savedFact && savedTimestamp && (now - savedTimestamp < oneDayMs)) {
                dailyFactText.textContent = savedFact;
            } else {
                const fact = getRandomDailyFact();
                dailyFactText.textContent = fact;
                localStorage.setItem('dailyFact', fact);
                localStorage.setItem('dailyFactTimestamp', now.toString());
            }

            // Filter modules based on grade level
            const grade = '<?php echo addslashes($userGrade); ?>';
            filterModulesByGrade(grade);
            renderHelpGuides(grade);
            <?php endif; ?>

            // Attach password toggle listeners on initial page load
            resetToggleButton('passwordToggle', 'password');
            resetToggleButton('confirmPasswordToggle', 'confirm_password');
        });

        // Store game history
        let gameHistory = [];

        // Function to shuffle and get a random daily fact
        function getRandomDailyFact() {
            const randomIndex = Math.floor(Math.random() * dailyFacts.length);
            return dailyFacts[randomIndex];
        }

        // Function to toggle game help panel
        const modulesHelpBtn = document.getElementById('modulesHelpBtn');
        const modulesHelpPanel = document.getElementById('modulesHelpPanel');
        const guideList = document.getElementById('guideList');

        const guides = [
            {id: 1, grade: 'jhs', title: 'Memory Matrix', text: 'Remember grid sequences and repeat them. Difficulty and grid size increase as you progress.'},
            {id: 2, grade: 'jhs', title: 'Speed Match', text: 'Quickly compare shapes and tap the matching pair with minimal mistakes.'},
            {id: 15, grade: 'jhs', title: 'Shape Shifter', text: 'Find and click the shape that is different from the rest in each round.'},
            {id: 16, grade: 'jhs', title: 'Word Bridge', text: 'Type the missing word that logically connects the two given words.'},
            {id: 17, grade: 'jhs', title: 'Quick Sorter', text: 'Drag and drop the items to sort them in the correct order as fast as you can.'},
            {id: 18, grade: 'jhs', title: 'Color Memory', text: 'Watch the color sequence, then repeat it by clicking the tiles in the same order.'},
            {id: 3, grade: 'shs', title: 'Mental Math', text: 'Solve arithmetic challenges fast. Each right answer gives points.'},
            {id: 4, grade: 'shs', title: 'Focus Flow', text: 'Wait for green, then tap. Fast and accurate reactions are rewarded; early taps penalize.'},
            {id: 5, grade: 'shs', title: 'Word Wizard', text: 'Unscramble words. Use letter patterns, prefixes, and suffixes to solve quickly.'},
            {id: 6, grade: 'shs', title: 'Logic Sequence', text: 'Find the next number in a pattern. Analyze differences and progression rules before choosing.'},
            {id: 14, grade: 'shs', title: 'Logic Ladder', text: 'Answer logic-based questions. Think critically and deduce the correct answer.'},
            {id: 20, grade: 'shs', title: 'Number Tap', text: 'Tap all numbers from 1 to 20 in order as fast as you can. The timer starts on your first tap. Try to finish as quickly as possible!'},
            {id: 7, grade: 'college', title: 'Stroop Effect', text: 'Name the ink color, not the word; this trains inhibitory control.'},
            {id: 8, grade: 'college', title: 'Word Wrap', text: 'Text manipulation under time pressure improves language processing.'},
            {id: 9, grade: 'college', title: 'Reflex Racer', text: 'React quickly to cues in a fun speed race setting.'},
            {id: 10, grade: 'college', title: 'Reaction Master', text: 'Sharpen response time with fast stimulus challenges.'},
            {id: 11, grade: 'college', title: 'Memory Card Flip', text: 'Flip cards to match pairs and boost visual memory.'},
            {id: 12, grade: 'college', title: 'Focus Finder', text: 'Hone sustained attention through concentrated targets.'}
        ];

        function renderHelpGuides(grade) {
            guideList.innerHTML = '';
            let filteredGuides = [];

            if (grade.includes('Junior')) {
                filteredGuides = guides.filter(g => g.grade === 'jhs');
            } else if (grade.includes('Senior')) {
                filteredGuides = guides.filter(g => g.grade === 'shs');
            } else if (grade.includes('College')) {
                filteredGuides = guides.filter(g => g.grade === 'college');
            } else {
                filteredGuides = guides.slice(0, 6); // fallback
            }

            filteredGuides.forEach(g => {
                const li = document.createElement('li');
                li.innerHTML = `<strong>${g.title}</strong>: ${g.text}`;
                guideList.appendChild(li);
            });
        }

        modulesHelpBtn.addEventListener('click', () => {
            modulesHelpPanel.classList.toggle('visible');
        });

        // Function to filter modules based on grade level
        function filterModulesByGrade(grade) {
            const moduleCards = document.querySelectorAll('.module-card');
            moduleCards.forEach(card => {
                const cardGrades = card.dataset.grade ? card.dataset.grade.split(',') : [];

                if (grade.includes('Junior')) {
                    card.style.display = cardGrades.includes('jhs') ? 'flex' : 'none';
                } else if (grade.includes('Senior')) {
                    card.style.display = cardGrades.includes('shs') ? 'flex' : 'none';
                } else if (grade.includes('College')) {
                    card.style.display = cardGrades.includes('college') ? 'flex' : 'none';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Toggle dropdown
        selectButton.addEventListener('click', (e) => {
            e.preventDefault();
            selectDropdown.classList.toggle('show');
            selectButton.classList.toggle('active');
        });

        // Select option
        options.forEach(option => {
            option.addEventListener('click', (e) => {
                e.preventDefault();
                const value = option.getAttribute('data-value');
                selectedValue.textContent = value;
                gradeLevelInput.value = value;
                selectDropdown.classList.remove('show');
                selectButton.classList.remove('active');
            });
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.select-wrapper') && !e.target.closest('.select-button')) {
                selectDropdown.classList.remove('show');
                selectButton.classList.remove('active');
            }
        });

        // Sign out function
        function signOut() {
            window.location.href = 'logout.php';
        }

        const trainingPage = document.getElementById('trainingPage');
        const loginPage = document.getElementById('loginPage');
        const bottomNav = document.getElementById('bottomNav');
        const userGreeting = document.getElementById('userGreeting');
        const dailyFactText = document.getElementById('dailyFactText');
        const navItems = document.querySelectorAll('.nav-item');
        const homeNav = document.getElementById('homeNav');
        const statsNav = document.getElementById('statsNav');
        const profileNav = document.getElementById('profileNav');

        navItems.forEach(item => {
            item.addEventListener('click', () => {
                navItems.forEach(nav => nav.classList.remove('active'));
                item.classList.add('active');

                // Navigate to separate pages
                if (item === homeNav) {
                    // Stay on home page
                } else if (item === statsNav) {
                    window.location.href = 'analysis.php';
                } else if (item === profileNav) {
                    window.location.href = 'profile.php';
                }
            });
        });

        // Function to add a game score
        function completeGame(gameName, score) {
            const gameKey = gameName.toLowerCase().replace(/\s+/g, '');
            gameHistory.push({
                game: gameName,
                score: score,
                timestamp: new Date()
            });
        }
    </script>
</body>
</html>
