<?php
session_start();
include 'conn.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_picture'])) {
    $file = $_FILES['profile_picture'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $filename = 'profile_' . $user_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Delete old profile picture if exists
            $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $old_user = $result->fetch_assoc();
                $stmt->close();
                
                if ($old_user && $old_user['profile_picture']) {
                    $old_file = __DIR__ . '/uploads/' . basename($old_user['profile_picture']);
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            }
            
            // Update database
            $pic_path = 'uploads/' . $filename;
            $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $pic_path, $user_id);
                if ($stmt->execute()) {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'message' => 'Profile picture updated!', 'image_url' => $pic_path]);
                        exit;
                    }
                    $message = 'Profile picture updated successfully!';
                    $message_type = 'success';
                } else {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'message' => 'Failed to update profile.']);
                        exit;
                    }
                    $message = 'Failed to update profile.';
                    $message_type = 'error';
                }
                $stmt->close();
            }
        } else {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to upload file.']);
                exit;
            }
            $message = 'Failed to upload file.';
            $message_type = 'error';
        }
    } else {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid file. Must be JPG, PNG, or GIF under 5MB.']);
            exit;
        }
        $message = 'Invalid file. Must be JPG, PNG, or GIF under 5MB.';
        $message_type = 'error';
    }
}

// Handle password change request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'All fields are required.';
        $message_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = 'New passwords do not match.';
        $message_type = 'error';
    } else {
        // Validate strong password
        $passwordPattern = '/^(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/';
        if (!preg_match($passwordPattern, $new_password)) {
            $message = 'Password must be at least 8 characters with uppercase letter and number.';
            $message_type = 'error';
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();

                if ($user && password_verify($current_password, $user['password'])) {
                    // Update password
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt) {
                        $stmt->bind_param("si", $new_password_hash, $user_id);
                        if ($stmt->execute()) {
                            $message = 'Password changed successfully!';
                            $message_type = 'success';
                        } else {
                            $message = 'Failed to change password. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    } else {
                        $message = 'Database error occurred.';
                        $message_type = 'error';
                        error_log("Password update error: " . $conn->error);
                    }
                } else {
                    $message = 'Current password is incorrect.';
                    $message_type = 'error';
                }
            } else {
                $message = 'Database error occurred.';
                $message_type = 'error';
                error_log("Password verification error: " . $conn->error);
            }
        }
    }

    // Return JSON for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => $message_type === 'success', 'message' => $message]);
        exit;
    }
}

// Get user data

// Handle grade level change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_grade'])) {
    $new_grade = $_POST['grade_level'] ?? '';
    $allowed_grades = [
        'Junior High (6 Games)',
        'Senior High (6 Games)',
        'College (6 Games)'
    ];
    if (in_array($new_grade, $allowed_grades)) {
        // Insert grade change request instead of updating directly
        $stmt = $conn->prepare("INSERT INTO grade_change_requests (user_id, requested_grade) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("is", $user_id, $new_grade);
            if ($stmt->execute()) {
                $message = 'Grade change request submitted. Awaiting admin approval.';
                $message_type = 'success';
            } else {
                $message = 'Failed to submit grade change request.';
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = 'Database error.';
            $message_type = 'error';
        }
    } else {
        $message = 'Invalid grade selection.';
        $message_type = 'error';
    }
    // For AJAX
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => $message_type === 'success', 'message' => $message, 'grade' => $new_grade]);
        exit;
    }
}

$stmt = $conn->prepare("SELECT name, grade, join_date, current_streak, profile_picture FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_result = $stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    $stmt->close();
} else {
    $user_data = [];
    error_log("Profile query error: " . $conn->error);
}

// Get game statistics
$stats_data = ['totalScore' => 0, 'gamesPlayed' => 0];
$stmt = $conn->prepare("SELECT SUM(score) as totalScore, COUNT(*) as gamesPlayed FROM game_scores WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats_result = $stmt->get_result();
    $stats_data = $stats_result->fetch_assoc();
    $stmt->close();
} else {
    error_log("Stats query error: " . $conn->error);
}

$streak = $user_data['current_streak'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
    <link rel="icon" type="image/png" href="logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - BrainBoost</title>
    <style>
                /* Responsive styles */
                @media (max-width: 1024px) {
                    .profile-container {
                        padding: 10px;
                    }
                }
                @media (max-width: 768px) {
                    .profile-container {
                        max-width: 98vw;
                        padding: 8px;
                    }
                    .profile-section {
                        padding-bottom: 60px;
                    }
                    .profile-avatar {
                        width: 80px;
                        height: 80px;
                        font-size: 32px;
                    }
                }
                @media (max-width: 480px) {
                    .profile-container {
                        max-width: 100vw;
                        padding: 4px;
                    }
                    .profile-section {
                        padding-bottom: 30px;
                    }
                    .profile-avatar {
                        width: 60px;
                        height: 60px;
                        font-size: 22px;
                    }
                    .profile-back-btn {
                        top: 6px;
                        left: 6px;
                        font-size: 16px;
                        padding: 6px;
                    }
                }
                img, svg {
                    max-width: 100%;
                    height: auto;
                }
                button, .profile-back-btn {
                    min-height: 44px;
                }
                html {
                    font-size: 16px;
                }
                @media (max-width: 480px) {
                    html { font-size: 15px; }
                }
                @media (max-width: 375px) {
                    html { font-size: 14px; }
                }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #0F1419 0%, #1A1F24 100%);
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 20px;
        }

        .profile-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .profile-back-btn {
            position: absolute;
            top: 15px;
            left: 15px;
            background: transparent;
            border: none;
            color: #5EB3FF;
            font-size: 20px;
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .profile-back-btn:hover {
            background: rgba(94, 179, 255, 0.15);
        }

        .profile-section {
            width: 100%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 100px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(94, 179, 255, 0.3);
            border: 3px solid rgba(94, 179, 255, 0.5);
            position: relative;
            cursor: pointer;
        }

        .profile-avatar .change-picture-overlay {
              display: none;
              position: absolute;
              top: 0;
              left: 0;
              width: 100%;
              height: 100%;
              background: rgba(30, 41, 59, 0.75);
              color: #fff;
              border-radius: 50%;
              align-items: center;
              justify-content: center;
              font-size: 38px;
              z-index: 2;
              transition: opacity 0.2s;
              text-align: center;
              pointer-events: none;
        }

        .profile-avatar:hover .change-picture-overlay {
            display: flex;
            opacity: 1;
            pointer-events: auto;
        }

        .profile-username {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .profile-grade {
            color: #E8EAED;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .profile-joined {
            color: #8A8E94;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .profile-stats-card {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 30px;
            width: 100%;
        }

        .profile-stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(77, 163, 255, 0.1);
        }

        .profile-stat-row:last-child {
            border-bottom: none;
        }

        .profile-stat-label {
            color: #E8EAED;
            font-size: 15px;
            font-weight: 500;
        }

        .profile-stat-value {
            color: #5EB3FF;
            font-size: 18px;
            font-weight: 700;
        }

        .profile-signout-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            border: none;
            border-radius: 12px;
            padding: 14px 20px;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.3);
            margin-top: 20px;
            width: 100%;
            justify-content: center;
        }

        .profile-signout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(255, 107, 107, 0.4);
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-top: 1px solid rgba(94, 179, 255, 0.2);
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            z-index: 100;
            width: 100%;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #999999;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            padding: 10px;
            text-decoration: none;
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

        /* Change Password Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            max-width: 400px;
            width: 90%;
            min-width: 300px;
            box-sizing: border-box;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            color: #E8EAED;
            font-size: 20px;
            font-weight: 600;
        }

        .modal-close {
            background: transparent;
            border: none;
            color: #999999;
            font-size: 24px;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .modal-close:hover {
            color: #5EB3FF;
        }

        .modal-form-group {
            margin-bottom: 20px;
        }

        .modal-label {
            display: block;
            color: #E8EAED;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .modal-input {
            width: 100%;
            padding: 12px 16px;
            background: #2A3038;
            border: 1px solid rgba(94, 179, 255, 0.2);
            border-radius: 10px;
            color: #E8EAED;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .modal-input[type="file"] {
            padding: 10px 16px;
            cursor: pointer;
        }

        .modal-input[type="file"]::file-selector-button {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #1A1F24;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-right: 10px;
            transition: all 0.3s ease;
        }

        .modal-input[type="file"]::file-selector-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(77, 163, 255, 0.3);
        }

        .password-field {
            position: relative;
        }

        .eye-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
            font-size: 16px;
            color: #8A8E94;
        }

        .modal-input:focus {
            outline: none;
            border-color: rgba(94, 179, 255, 0.6);
            background: #2A3038;
        }

        .modal-input::placeholder {
            color: #8A8E94;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .modal-btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-btn-cancel {
            background: rgba(94, 179, 255, 0.1);
            color: #5EB3FF;
            border: 1px solid rgba(94, 179, 255, 0.3);
        }

        .modal-btn-cancel:hover {
            background: rgba(94, 179, 255, 0.2);
            border-color: rgba(94, 179, 255, 0.5);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(94, 179, 255, 0.18);
        }

        .modal-btn-submit {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff6b6b 100%);
            color: #ffffff;
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.3);
        }

        .modal-btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .modal-btn-submit:active {
            transform: translateY(0);
        }

        .modal-message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            font-weight: 500;
        }

        .modal-message.success {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid rgba(76, 175, 80, 0.4);
            color: #81c784;
        }

        .modal-message.error {
            background: rgba(255, 107, 107, 0.2);
            border: 1px solid rgba(255, 107, 107, 0.4);
            color: #ef5350;
        }

        .change-password-btn {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 12px;
            padding: 14px 20px;
            color: #1A1F24;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(58, 134, 255, 0.3);
            margin-bottom: 20px;
            width: 100%;
            justify-content: center;
        }

        .change-password-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(58, 134, 255, 0.4);
        }

        /* ============ CUSTOM ALERT MODAL ============ */
        .custom-alert-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .custom-alert-modal.show {
            display: flex;
        }

        .custom-alert-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1;
        }

        .custom-alert-box {
            position: relative;
            z-index: 2;
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border: 2px solid rgba(94, 179, 255, 0.4);
            border-radius: 16px;
            padding: 40px 30px;
            max-width: 400px;
            width: 90%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
            animation: alertSlideIn 0.3s ease-out;
        }

        @keyframes alertSlideIn {
            from {
                transform: scale(0.8);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .custom-alert-icon {
            font-size: 48px;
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

        .custom-alert-title {
            color: #E8EAED;
            font-size: 20px;
            font-weight: 700;
            text-align: center;
        }

        .custom-alert-message {
            color: #8A8E94;
            font-size: 14px;
            text-align: center;
            line-height: 1.6;
            white-space: pre-line;
        }

        .custom-alert-btn {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 10px;
            color: #1A1F24;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 10px 25px rgba(77, 163, 255, 0.3);
        }

        .custom-alert-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .custom-alert-btn:active {
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <button class="profile-back-btn" onclick="goBack()">← Back</button>
    <div class="profile-container">
        <div class="profile-section">
            <div class="profile-avatar" id="profileAvatar" onclick="openProfilePictureModal()">
                <?php if (!empty($user_data['profile_picture']) && file_exists($user_data['profile_picture'])): ?>
                    <img src="<?php echo htmlspecialchars($user_data['profile_picture']); ?>" alt="Profile Picture" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <span id="avatarText">q</span>
                <?php endif; ?>
                <div class="change-picture-overlay">📷</div>
            </div>
            <div class="profile-username" id="profileUsername">q</div>
            <div class="profile-joined" id="profileJoined">Joined 3/8/2026</div>

            <div class="profile-stats-card">
                <form id="gradeForm" method="POST" style="margin-bottom: 18px; width: 100%; display: flex; flex-direction: column; align-items: center;">
                    <div class="profile-grade" style="margin-bottom: 8px;">Grade Level</div>
                    <select name="grade_level" id="gradeLevelSelect" class="modal-input" style="max-width: 250px; text-align: center; margin-bottom: 8px;">
                        <option value="Junior High (6 Games)" <?php if($user_data['grade']==='Junior High (6 Games)') echo 'selected'; ?>>Junior High (6 Games)</option>
                        <option value="Senior High (6 Games)" <?php if($user_data['grade']==='Senior High (6 Games)') echo 'selected'; ?>>Senior High (6 Games)</option>
                        <option value="College (6 Games)" <?php if($user_data['grade']==='College (6 Games)') echo 'selected'; ?>>College (6 Games)</option>
                    </select>
                    <button type="submit" name="change_grade" class="modal-btn modal-btn-submit" style="width: 100%; max-width: 250px;">Switch Grade</button>
                    <div id="gradeMessage" style="width: 100%; margin-top: 5px; text-align: center;"></div>
                </form>
                <div class="profile-stat-row">
                    <span class="profile-stat-label">Total Score</span>
                    <span class="profile-stat-value" id="profileTotalScore"><?php echo $stats_data['totalScore'] ?: 0; ?></span>
                </div>
                <div class="profile-stat-row">
                    <span class="profile-stat-label">Games Played</span>
                    <span class="profile-stat-value" id="profileGamesPlayed"><?php echo $stats_data['gamesPlayed'] ?: 0; ?></span>
                </div>
                <div class="profile-stat-row">
                    
                    
            </div>

            <button class="change-password-btn" id="changePasswordBtn" onclick="openChangePasswordModal()">
                <span>🔒</span>
                <span>Change Password</span>
            </button>

            <!-- Change Profile Picture button removed; now click avatar to change -->

            <button class="profile-signout-btn" onclick="openSignOutModal()">
                <span>⟹</span>
                <span>Sign Out</span>
            </button>
            <!-- Sign Out Modal -->
            <div id="signOutModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title">Sign Out</h2>
                        <button class="modal-close" onclick="closeSignOutModal()">×</button>
                    </div>
                    <div style="margin-bottom: 24px; color: #E8EAED;">Are you sure you want to sign out?</div>
                    <div class="modal-buttons">
                        <button type="button" class="modal-btn modal-btn-cancel" onclick="closeSignOutModal()">Cancel</button>
                        <button type="button" class="modal-btn modal-btn-submit" onclick="signOut()">Sign Out</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Change Password</h2>
                <button class="modal-close" onclick="closeChangePasswordModal()">×</button>
            </div>
            <form id="changePasswordForm" method="POST">
                <div id="modalMessage"></div>
                <div class="modal-form-group">
                    <label class="modal-label" for="currentPassword">Current Password</label>
                    <div class="password-field">
                        <input type="password" id="currentPassword" name="current_password" class="modal-input" placeholder="Enter current password" required>
                        <span class="eye-toggle" id="toggleCurrentPassword" onclick="togglePasswordField('currentPassword', 'toggleCurrentPassword')">👁️</span>
                    </div>
                </div>
                <div class="modal-form-group">
                    <label class="modal-label" for="newPassword">New Password</label>
                    <div class="password-field">
                        <input type="password" id="newPassword" name="new_password" class="modal-input" placeholder="Enter new password" required>
                        <span class="eye-toggle" id="toggleNewPassword" onclick="togglePasswordField('newPassword', 'toggleNewPassword')">👁️</span>
                    </div>
                </div>
                <div class="modal-form-group">
                    <label class="modal-label" for="confirmPassword">Confirm New Password</label>
                    <div class="password-field">
                        <input type="password" id="confirmPassword" name="confirm_password" class="modal-input" placeholder="Confirm new password" required>
                        <span class="eye-toggle" id="toggleConfirmPassword" onclick="togglePasswordField('confirmPassword', 'toggleConfirmPassword')">👁️</span>
                    </div>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="closeChangePasswordModal()">Cancel</button>
                    <button type="submit" class="modal-btn modal-btn-submit">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Profile Picture Modal -->
    <div id="profilePictureModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Change Profile Picture</h2>
                <button class="modal-close" onclick="closeProfilePictureModal()">×</button>
            </div>
            <form id="profilePictureForm" enctype="multipart/form-data">
                <div id="picModalMessage"></div>
                <div class="modal-form-group">
                    <label class="modal-label" for="profilePictureInput">Select Image (JPG, PNG, GIF - Max 5MB)</label>
                    <input type="file" id="profilePictureInput" name="profile_picture" class="modal-input" accept="image/jpeg,image/png,image/gif" required>
                    <div id="filePreviewContainer" style="margin-top: 15px; text-align: center; display: none;">
                        <img id="filePreview" src="" alt="Preview" style="max-width: 150px; max-height: 150px; border-radius: 10px;">
                    </div>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="closeProfilePictureModal()">Cancel</button>
                    <button type="submit" class="modal-btn modal-btn-submit">Upload Picture</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Custom Alert Modal -->
    <div id="customAlertModal" class="custom-alert-modal">
        <div class="custom-alert-overlay"></div>
        <div class="custom-alert-box">
            <div class="custom-alert-icon" id="customAlertIcon"></div>
            <div class="custom-alert-title" id="customAlertTitle"></div>
            <div class="custom-alert-message" id="customAlertMessage"></div>
            <button class="custom-alert-btn" id="customAlertBtn" onclick="closeCustomAlert()">OK</button>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a class="nav-item" href="index.php">
            <div class="nav-icon">🏠</div>
            <div class="nav-label">HOME</div>
        </a>
        <a class="nav-item" href="analysis.php">
            <div class="nav-icon">📊</div>
            <div class="nav-label">STATS</div>
        </a>
        <a class="nav-item active" href="profile.php">
            <div class="nav-icon">👤</div>
            <div class="nav-label">PROFILE</div>
        </a>
    </div>

    <script>
        function goBack() {
            window.location.href = 'index.php';
        }


        function openSignOutModal() {
            document.getElementById('signOutModal').classList.add('show');
        }

        function closeSignOutModal() {
            document.getElementById('signOutModal').classList.remove('show');
        }

        function signOut() {
            window.location.href = 'logout.php';
        }

        // Close sign out modal when clicking outside
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('signOutModal');
            if (e.target === modal) {
                closeSignOutModal();
            }
        });

        function loadProfileData() {
            document.getElementById('profileUsername').textContent = '<?php echo htmlspecialchars($user_data['name']); ?>';
            document.getElementById('avatarText').textContent = '<?php echo htmlspecialchars(substr($user_data['name'], 0, 1)); ?>';
            document.getElementById('profileJoined').textContent = 'Joined <?php echo date('m/d/Y', strtotime($user_data['join_date'])); ?>';
            document.getElementById('profileStreak').textContent = '<?php echo $streak; ?> Days';
        }

        // Grade level switch AJAX
        document.getElementById('gradeForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const select = document.getElementById('gradeLevelSelect');
            const grade = select.value;
            const msgDiv = document.getElementById('gradeMessage');
            msgDiv.textContent = '';
            const formData = new FormData();
            formData.append('change_grade', '1');
            formData.append('grade_level', grade);
            try {
                const res = await fetch('profile.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                if (json.success) {
                    msgDiv.style.color = '#81c784';
                    msgDiv.textContent = json.message;
                    // Optionally update other UI parts
                } else {
                    msgDiv.style.color = '#ef5350';
                    msgDiv.textContent = json.message;
                }
            } catch (err) {
                msgDiv.style.color = '#ef5350';
                msgDiv.textContent = 'Network error.';
            }
        });

        // Password field toggle function
        function togglePasswordField(fieldId, toggleId) {
            const input = document.getElementById(fieldId);
            const toggle = document.getElementById(toggleId);
            if (!input || !toggle) return;
            if (input.type === 'password') {
                input.type = 'text';
                toggle.textContent = '🙈';
            } else {
                input.type = 'password';
                toggle.textContent = '👁️';
            }
        }

        // Change Password Modal Functions
        function openChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.add('show');
            document.getElementById('changePasswordForm').reset();
            document.getElementById('modalMessage').innerHTML = '';
        }

        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.remove('show');
            document.getElementById('changePasswordForm').reset();
            document.getElementById('modalMessage').innerHTML = '';
        }

        // Handle password form submission
        document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const messageDiv = document.getElementById('modalMessage');

            // Clear previous message
            messageDiv.innerHTML = '';

            // Client-side validation
            if (!currentPassword || !newPassword || !confirmPassword) {
                messageDiv.innerHTML = '<div class="modal-message error">All fields are required.</div>';
                return;
            }

            if (newPassword !== confirmPassword) {
                messageDiv.innerHTML = '<div class="modal-message error">New passwords do not match.</div>';
                return;
            }

            // Validate strong password
            const passwordPattern = /^(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/;
            if (!passwordPattern.test(newPassword)) {
                showCustomAlert('❌ Improper Password Format', 'Password must contain:\n• At least 8 characters\n• One uppercase letter (A-Z)\n• One number (0-9)');
                return;
            }

            // Submit form via AJAX
            try {
                const formData = new FormData(document.getElementById('changePasswordForm'));
                formData.append('change_password', '1');

                const response = await fetch('profile.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const json = await response.json();
                    if (json.success) {
                        messageDiv.innerHTML = '<div class="modal-message success">' + json.message + '</div>';
                        document.getElementById('changePasswordForm').reset();
                        setTimeout(() => {
                            closeChangePasswordModal();
                        }, 2000);
                    } else {
                        messageDiv.innerHTML = '<div class="modal-message error">' + json.message + '</div>';
                    }
                } else {
                    messageDiv.innerHTML = '<div class="modal-message error">Error communicating with server.</div>';
                }
            } catch (error) {
                console.error('Error:', error);
                messageDiv.innerHTML = '<div class="modal-message error">Network error. Please try again.</div>';
            }
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('changePasswordModal');
            if (e.target === modal) {
                closeChangePasswordModal();
            }
        });
        

        // Profile Picture Modal Functions
        function openProfilePictureModal() {
            document.getElementById('profilePictureModal').classList.add('show');
            document.getElementById('profilePictureForm').reset();
            document.getElementById('picModalMessage').innerHTML = '';
            document.getElementById('filePreviewContainer').style.display = 'none';
        }

        function closeProfilePictureModal() {
            document.getElementById('profilePictureModal').classList.remove('show');
            document.getElementById('profilePictureForm').reset();
            document.getElementById('picModalMessage').innerHTML = '';
            document.getElementById('filePreviewContainer').style.display = 'none';
        }

        // File preview
        document.getElementById('profilePictureInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('filePreview').src = event.target.result;
                    document.getElementById('filePreviewContainer').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        // Handle profile picture form submission
        document.getElementById('profilePictureForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const fileInput = document.getElementById('profilePictureInput');
            const file = fileInput.files[0];
            const messageDiv = document.getElementById('picModalMessage');
            
            messageDiv.innerHTML = '';

            if (!file) {
                messageDiv.innerHTML = '<div class="modal-message error">Please select a file.</div>';
                return;
            }

            // Validate file type
            const allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            if (!allowed_types.includes(file.type)) {
                messageDiv.innerHTML = '<div class="modal-message error">Invalid file type. Only JPG, PNG, and GIF are allowed.</div>';
                return;
            }

            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                messageDiv.innerHTML = '<div class="modal-message error">File size exceeds 5MB limit.</div>';
                return;
            }

            // Submit file via AJAX
            try {
                const formData = new FormData();
                formData.append('profile_picture', file);

                const response = await fetch('profile.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const json = await response.json();
                    if (json.success) {
                        messageDiv.innerHTML = '<div class="modal-message success">' + json.message + '</div>';
                        document.getElementById('profilePictureForm').reset();
                        document.getElementById('filePreviewContainer').style.display = 'none';
                        setTimeout(() => {
                            closeProfilePictureModal();
                            // Reload avatar
                            const avatar = document.getElementById('profileAvatar');
                            if (avatar.querySelector('img')) {
                                avatar.querySelector('img').src = json.image_url + '?t=' + Date.now();
                            } else {
                                location.reload();
                            }
                        }, 2000);
                    } else {
                        messageDiv.innerHTML = '<div class="modal-message error">' + json.message + '</div>';
                    }
                } else {
                    messageDiv.innerHTML = '<div class="modal-message error">Error communicating with server.</div>';
                }
            } catch (error) {
                console.error('Error:', error);
                messageDiv.innerHTML = '<div class="modal-message error">Network error. Please try again.</div>';
            }
        });

        // Close profile picture modal when clicking outside
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('profilePictureModal');
            if (e.target === modal) {
                closeProfilePictureModal();
            }
        });
        




        // Load profile data on page load
        window.addEventListener('DOMContentLoaded', () => {
            loadProfileData();
        });

        // Custom alert functions
        function showCustomAlert(title, message) {
            const modal = document.getElementById('customAlertModal');
            const iconEl = document.getElementById('customAlertIcon');
            const titleEl = document.getElementById('customAlertTitle');
            const messageEl = document.getElementById('customAlertMessage');
            
            iconEl.textContent = '⚠️';
            titleEl.textContent = title;
            messageEl.textContent = message;
            
            modal.classList.add('show');
            document.getElementById('customAlertBtn').focus();
        }

        function closeCustomAlert() {
            const modal = document.getElementById('customAlertModal');
            modal.classList.remove('show');
        }

        // Close alert when clicking overlay
        document.addEventListener('DOMContentLoaded', () => {
            const overlay = document.querySelector('.custom-alert-overlay');
            if (overlay) {
                overlay.addEventListener('click', closeCustomAlert);
            }
        });

        // Close alert with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeCustomAlert();
            }
        });
    </script>
</body>
</html>
