<?php
session_start();
require_once __DIR__ . '/conn.php';

$show_form = false;
$error = '';
$email = '';
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $stmt = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (strtotime($row['expires_at']) > time()) {
            $show_form = true;
            $email = $row['email'];
        } else {
            $error = 'Reset link expired.';
        }
    } else {
        $error = 'Invalid reset link.';
    }
    $stmt->close();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $email = $row['email'];
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt2->bind_param('ss', $hashed_password, $email);
        if ($stmt2->execute()) {
            // Invalidate token
            $conn->query("DELETE FROM password_resets WHERE token = '" . $conn->real_escape_string($token) . "'");
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Password Reset Successful</title><style>body{background:#181a1b;color:#fff;font-family:Arial,sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;} .modal{background:#23272a;padding:2.5rem 2.5rem 2rem 2.5rem;border-radius:18px;box-shadow:0 2px 24px rgba(0,0,0,0.18);text-align:center;max-width:350px;width:100%;} .modal h2{font-size:1.5rem;margin-bottom:1rem;} .modal p{color:#cfcfcf;margin-bottom:2rem;} .modal button{padding:0.7rem 2.5rem;background:#2196f3;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;} .modal button:hover{background:#1769aa;}</style></head><body><div class="modal"><h2>Password Reset Successful</h2><p>Your password has been updated!<br>Please log in with your new password.</p><button onclick="window.location.href=\'index.php\'">OK</button></div></body></html>';
            exit();
        } else {
            $error = 'Failed to reset password.';
        }
        $stmt2->close();
    } else {
        $error = 'Invalid or expired reset link.';
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Password</title>
    <style>
                /* Enhanced mobile responsiveness */
                @media (max-width: 480px) {
                    .container {
                        max-width: 98vw;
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
            background: var(--bg, #181a1b);
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: var(--container-bg, #23272a);
            padding: 2.2rem 1.5rem 2.2rem 1.5rem;
            border-radius: 18px;
            box-shadow: 0 2px 24px rgba(0,0,0,0.18);
            text-align: center;
            width: 100%;
            max-width: 340px;
        }
        h2 {
            font-size: 2.4rem;
            margin-bottom: 0.5rem;
            font-family: 'Montserrat', Arial, sans-serif;
            font-weight: 700;
            color: var(--heading, #fff);
            letter-spacing: 0.5px;
        }
        p {
            color: var(--text, #cfcfcf);
            margin-bottom: 1.5rem;
            font-size: 1.08rem;
        }
        label {
            color: var(--label, #fff);
            font-size: 1.08rem;
        }
        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .input-group input[type="password"],
        .input-group input[type="text"] {
            width: 100%;
            padding: 0.65rem 2.2rem 0.65rem 1rem;
            border-radius: 8px;
            border: 1.5px solid var(--input-border, #444);
            font-size: 1rem;
            background: var(--input-bg, #23272a);
            color: var(--input-text, #fff);
            outline: none;
            transition: border 0.2s;
            box-sizing: border-box;
        }
        .input-group input[type="password"]:focus,
        .input-group input[type="text"]:focus {
            border: 1.5px solid var(--btn-bg, #2196f3);
        }
        .toggle-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            height: 24px;
            width: 24px;
        }
        .toggle-eye svg {
            width: 22px;
            height: 22px;
            fill: #90caf9;
        }
        button[type="submit"] {
            width: 100%;
            padding: 1rem;
            background: #2196f3 !important;
            color: #fff !important;
            border: none;
            border-radius: 10px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
        }
        button[type="submit"]:hover {
            background: #1769aa !important;
        }
        a {
            color: #2196f3 !important;
            text-decoration: none;
            font-size: 1.08rem;
            display: block;
            margin-top: 1.2rem;
        }
        ul {
            color: var(--text, #cfcfcf);
            text-align: left;
            margin-left: 0.5rem;
            margin-bottom: 2rem;
            font-size: 1.01rem;
        }
        ul li {
            margin-bottom: 0.2rem;
        }
        /* System theme support */
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f7f7f7;
                --container-bg: #fff;
                --heading: #111;
                --text: #7a7a7a;
                --label: #111;
                --input-bg: #fff;
                --input-border: #d1d1d1;
                --input-text: #111;
                --btn-bg: #2196f3;
                --btn-hover: #1769aa;
                --btn-text: #fff;
                --link: #2196f3;
            }
        }
        /* System theme support */
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #181a1b;
                --container-bg: #23272a;
                --heading: #fff;
                --text: #cfcfcf;
                --label: #fff;
                --input-bg: #23272a;
                --input-border: #444;
                --input-text: #fff;
                --btn-bg: #2196f3;
                --btn-hover: #1769aa;
                --btn-text: #fff;
                --link: #90caf9;
            }
        }
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f7f7f7;
                --container-bg: #fff;
                --heading: #111;
                --text: #7a7a7a;
                --label: #111;
                --input-bg: #fff;
                --input-border: #d1d1d1;
                --input-text: #111;
                --btn-bg: #2196f3;
                --btn-hover: #1769aa;
                --btn-text: #fff;
                --link: #2196f3;
            }
        }
    </style>
</head>
<body>
    <div class="container">
    <?php if ($show_form): ?>
        <form action="reset_password.php" method="POST" style="text-align:left;" onsubmit="return validatePassword();">
            <div style="text-align:center;">
                <img src="https://img.icons8.com/color/96/000000/lock--v1.png" alt="Lock Icon" style="width:64px;margin-bottom:1rem;">
                <h2 style="font-family:'Montserrat',Arial,sans-serif;font-weight:700;font-size:2rem;margin-bottom:0.5rem;text-align:center;">Set New Password</h2>
                <p style="color:#7a7a7a;margin-bottom:1.5rem;text-align:center;">Hi <b><?php echo htmlspecialchars(explode('@', $email)[0]); ?></b>, choose a strong new password for your account.</p>
            </div>
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <label for="new_password" style="font-weight:600;display:block;margin-bottom:0.5rem;">New Password</label>
            <div class="input-group">
                <input type="password" id="new_password" name="new_password" placeholder="Min 8 chars, letters + numbers" required>
                <button type="button" class="toggle-eye" onclick="togglePassword('new_password', this)">
                    <span class="eye-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5C21.27 7.61 17 4.5 12 4.5zm0 13c-3.31 0-6-2.69-6-6s2.69-6 6-6 6 2.69 6 6-2.69 6-6 6zm0-10a4 4 0 100 8 4 4 0 000-8z"/></svg>
                    </span>
                </button>
            </div>
            <ul style="margin:0 0 1.5rem 0.5rem;padding:0 0 0 1.2rem;color:#7a7a7a;font-size:0.97rem;">
                <li>At least 8 characters</li>
                <li>Contains a letter</li>
                <li>Contains a number</li>
            </ul>
            <label for="confirm_password" style="font-weight:600;display:block;margin-bottom:0.5rem;">Confirm New Password</label>
            <div class="input-group" style="margin-bottom:2rem;">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" required>
                <button type="button" class="toggle-eye" onclick="togglePassword('confirm_password', this)">
                    <span class="eye-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5C21.27 7.61 17 4.5 12 4.5zm0 13c-3.31 0-6-2.69-6-6s2.69-6 6-6 6 2.69 6 6-2.69 6-6 6zm0-10a4 4 0 100 8 4 4 0 000-8z"/></svg>
                    </span>
                </button>
            </div>
            <button type="submit" style="width:100%;padding:0.9rem;background:#1db954;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;">Update Password &rarr;</button>
            <a href="index.php" style="display:block;margin-top:1.2rem;color:#159c43;text-decoration:none;font-size:1rem;text-align:center;">&larr; Back to Login</a>
        </form>
        <script>
        function togglePassword(id, btn) {
            var input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
                btn.querySelector('svg').innerHTML = '<path d="M12 6.5c-3.31 0-6 2.69-6 6 0 1.13.31 2.19.85 3.09l-2.54 2.54a.996.996 0 101.41 1.41l16-16a.996.996 0 10-1.41-1.41l-2.54 2.54A7.963 7.963 0 0012 6.5zm0 13c-4.42 0-8-3.58-8-8 0-1.13.31-2.19.85-3.09l2.54-2.54a.996.996 0 011.41 1.41l-2.54 2.54A7.963 7.963 0 0012 17.5c3.31 0 6-2.69 6-6 0-1.13-.31-2.19-.85-3.09l2.54-2.54a.996.996 0 10-1.41-1.41l-2.54 2.54A7.963 7.963 0 0012 6.5z"/>';
            } else {
                input.type = "password";
                btn.querySelector('svg').innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5C21.27 7.61 17 4.5 12 4.5zm0 13c-3.31 0-6-2.69-6-6s2.69-6 6-6 6 2.69 6 6-2.69 6-6 6zm0-10a4 4 0 100 8 4 4 0 000-8z"/>';
            }
        }

        function validatePassword() {
            var pwd = document.getElementById('new_password').value;
            var cpwd = document.getElementById('confirm_password').value;
            var errors = [];
            if (pwd.length < 8) errors.push('At least 8 characters');
            if (!/[A-Za-z]/.test(pwd)) errors.push('Contains a letter');
            if (!/[0-9]/.test(pwd)) errors.push('Contains a number');
            if (pwd !== cpwd) errors.push('Passwords do not match');
            if (errors.length > 0) {
                alert('Password requirements not met:\n- ' + errors.join('\n- '));
                return false;
            }
            return true;
        }
        </script>
    <?php else: ?>
        <h2>Reset Password</h2>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
        <a href="forgot_password.php">&larr; Back to Forgot Password</a>
    <?php endif; ?>
    </div>
</body>
</html>
