<?php
session_start();
include 'conn.php';
// Ensure admin session for grade requests page
if (!isset($_SESSION['is_admin'])) {
    // You can improve this logic to match your real admin authentication
    $_SESSION['is_admin'] = true;
    // Optionally, set user_id for audit trail in admin_grade_requests.php
    if (!isset($_SESSION['user_id']) && isset($_SESSION['admin_name'])) {
        // Try to fetch admin user id from DB
        $admin_name = $_SESSION['admin_name'];
        $stmt = $conn->prepare("SELECT id FROM users WHERE name = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $admin_name);
            $stmt->execute();
            $stmt->bind_result($admin_id);
            if ($stmt->fetch()) {
                $_SESSION['user_id'] = $admin_id;
            }
            $stmt->close();
        }
    }
}
// Check if admin is logged in
if (!isset($_SESSION['admin_type'])) {
    header('Location: index.php');
    exit;
}

// --- DASHBOARD METRICS ---
$admin_type = $_SESSION['admin_type'];
$total_users = 0;
$users_per_grade = [];
$total_games = 0;
$active_users = 0;
$inactive_users = 0;

// Collect grade levels for each group

// For the logged-in admin type, get grade levels and user counts per grade

$visible_grades = [];
$visible_grade_counts = [];
$grade_filter = '';
if ($admin_type == 'jhs') {
    $grade_filter = "WHERE grade LIKE 'Junior High%'";
} elseif ($admin_type == 'shs') {
    $grade_filter = "WHERE grade LIKE 'Senior High%'";
} elseif ($admin_type == 'college') {
    $grade_filter = "WHERE grade LIKE 'College%'";
}
$grade_query = $conn->query("SELECT grade, COUNT(*) as cnt FROM users $grade_filter GROUP BY grade");
// Merge all 'Senior High' grades into one
$junior_high_total = 0;
$junior_high_found = false;
$senior_high_total = 0;
$senior_high_found = false;
if ($grade_query) {
    while ($row = $grade_query->fetch_assoc()) {
        if (strpos($row['grade'], 'Junior High') !== false) {
            $junior_high_total += $row['cnt'];
            $junior_high_found = true;
        } elseif (strpos($row['grade'], 'Senior High') !== false) {
            $senior_high_total += $row['cnt'];
            $senior_high_found = true;
        } else {
            $visible_grades[] = $row['grade'];
            $visible_grade_counts[$row['grade']] = $row['cnt'];
        }
    }
    if ($junior_high_found) {
        $visible_grades[] = 'Junior High';
        $visible_grade_counts['Junior High'] = $junior_high_total;
    }
    if ($senior_high_found) {
        $visible_grades[] = 'Senior High';
        $visible_grade_counts['Senior High'] = $senior_high_total;
    }
}

// Get total users, users per grade, active/inactive
$grade_counts = [];
$status_counts = ['Active' => 0, 'Inactive' => 0];
$where_clause = "";
if ($admin_type == 'jhs') {
    $where_clause = "WHERE grade LIKE 'Junior High%'";
} elseif ($admin_type == 'shs') {
    $where_clause = "WHERE grade LIKE 'Senior High%'";
} elseif ($admin_type == 'college') {
    $where_clause = "WHERE grade LIKE 'College%'";
}
$user_query = "SELECT grade, user_status, COUNT(*) as cnt FROM users $where_clause GROUP BY grade, user_status";
$res = $conn->query($user_query);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $total_users += $row['cnt'];
        $grade = $row['grade'];
        $status = $row['user_status'];
        if (!isset($grade_counts[$grade])) $grade_counts[$grade] = 0;
        $grade_counts[$grade] += $row['cnt'];
        if (isset($status_counts[$status])) $status_counts[$status] += $row['cnt'];
    }
    $users_per_grade = $grade_counts;
    $active_users = $status_counts['Active'];
    $inactive_users = $status_counts['Inactive'];
}
// Get total games
$games_res = $conn->query("SELECT COUNT(DISTINCT game_name) as cnt FROM game_scores");
if ($games_res && $row = $games_res->fetch_assoc()) {
    $total_games = $row['cnt'];
}


// Handle admin password change for all admin types
if (isset($_POST['admin_change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'All fields are required.';
        $success = false;
    } elseif ($new_password !== $confirm_password) {
        $message = 'New passwords do not match.';
        $success = false;
    } else {
        // Validate strong password
        $passwordPattern = '/^(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/';
        if (!preg_match($passwordPattern, $new_password)) {
            $message = 'Password must be at least 8 characters with uppercase letter and number.';
            $success = false;
        } else {
            // Get admin name from session (should be set at login)
            $admin_name = $_SESSION['admin_name'] ?? '';
            if ($admin_name) {
                $admin_passwords_file = 'admin_passwords.json';
                $admin_passwords = file_exists($admin_passwords_file) ? json_decode(file_get_contents($admin_passwords_file), true) : [];
                if (isset($admin_passwords[$admin_name]) && $current_password === $admin_passwords[$admin_name]) {
                    // Update password in file storage
                    $admin_passwords[$admin_name] = $new_password;
                    if (file_put_contents($admin_passwords_file, json_encode($admin_passwords, JSON_PRETTY_PRINT))) {
                        $message = 'Password changed successfully!';
                        $success = true;
                    } else {
                        $message = 'Failed to update password file.';
                        $success = false;
                    }
                } else {
                    $message = 'Current password is incorrect.';
                    $success = false;
                }
            } else {
                $message = 'Admin session error.';
                $success = false;
            }
        }
    }
    // Return JSON for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
}


if (isset($_POST['process_reset']) && isset($_POST['reset_request_id']) && isset($_POST['reset_username'])) {
    $request_id = intval($_POST['reset_request_id']);
    $username = trim($_POST['reset_username']);
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE name = ?");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $message = "Database error: " . $conn->error;
        $result = null;
    }
    
    if ($result && $result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $new_password_hash = password_hash('123', PASSWORD_DEFAULT);
        
        $stmt->close();
        
        // Update password
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $new_password_hash, $user_id);
            
            if ($stmt->execute()) {
                $stmt->close();
                
                // Delete the request - this is critical
                $delete_stmt = $conn->prepare("DELETE FROM reset_requests WHERE id = ?");
                if ($delete_stmt) {
                    $delete_stmt->bind_param("i", $request_id);
                    
                    if ($delete_stmt->execute()) {
                        $delete_stmt->close();
                        
                        // Add notification to user
                        $notification_message = "Your password has been reset to the default '123' by an administrator. Please change it immediately after logging in.";
                        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
                        if ($notification_stmt) {
                            $notification_stmt->bind_param("is", $user_id, $notification_message);
                            $notification_stmt->execute();
                            $notification_stmt->close();
                        }
                        
                        $message = "Password reset to '123' for $username and request processed.";
                        $success = true;
                    } else {
                        $message = "Failed to delete reset request: " . $delete_stmt->error;
                        $delete_stmt->close();
                    }
                } else {
                    $message = "Database error: " . $conn->error;
                }
            } else {
                $message = "Failed to reset password: " . $stmt->error;
                $stmt->close();
            }
        } else {
            $message = "Database error: " . $conn->error;
        }
    } else {
        $message = "User $username not found.";
    }
}

// Handle delete user request
if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    $user_id = intval($_POST['user_id']);
    
    // Delete user from game_scores first (foreign key constraint)
    $stmt = $conn->prepare("DELETE FROM game_scores WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    // Delete user from users table
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User deleted successfully.";
            $success = true;
        } else {
            $message = "Failed to delete user: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "Database error: " . $conn->error;
    }
}

$status_message = '';
// Handle activate/deactivate user (AJAX or normal) with reason
if ((isset($_POST['toggle_user_id']) && isset($_POST['toggle_action'])) ||
    (isset($_POST['ajax_toggle_user_id']) && isset($_POST['ajax_toggle_action']))) {
    $user_id = isset($_POST['toggle_user_id']) ? intval($_POST['toggle_user_id']) : intval($_POST['ajax_toggle_user_id']);
    $is_deactivate = (isset($_POST['toggle_action']) ? $_POST['toggle_action'] : $_POST['ajax_toggle_action']) === 'deactivate';
    $action = $is_deactivate ? 'Inactive' : 'Active';
    $reason = isset($_POST['toggle_reason']) ? trim($_POST['toggle_reason']) : (isset($_POST['ajax_toggle_reason']) ? trim($_POST['ajax_toggle_reason']) : '');
    if ($is_deactivate && $reason === '') {
        $status_message = 'Reason is required.';
        $success = false;
    } else {
        if ($is_deactivate) {
            $status_stmt = $conn->prepare("UPDATE users SET user_status = ?, deactivation_reason = ? WHERE id = ?");
            if ($status_stmt) {
                $status_stmt->bind_param("ssi", $action, $reason, $user_id);
                if ($status_stmt->execute()) {
                    $status_message = "User deactivated and reason saved.";
                    $success = true;
                } else {
                    $status_message = "Failed to update status: " . $status_stmt->error;
                }
                $status_stmt->close();
            } else {
                $status_message = "Database error: " . $conn->error;
            }
        } else {
            // Reactivate: clear deactivation_reason
            $status_stmt = $conn->prepare("UPDATE users SET user_status = ?, deactivation_reason = NULL WHERE id = ?");
            if ($status_stmt) {
                $status_stmt->bind_param("si", $action, $user_id);
                if ($status_stmt->execute()) {
                    $status_message = "User reactivated.";
                    $success = true;
                } else {
                    $status_message = "Failed to update status: " . $status_stmt->error;
                }
                $status_stmt->close();
            } else {
                $status_message = "Database error: " . $conn->error;
            }
        }
    }
    $message = $status_message;
    // If AJAX, return JSON and exit
    if (isset($_POST['ajax_toggle_user_id'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $status_message]);
        exit;
    }
}
$where_clause = "";
if ($admin_type == 'jhs') {
    $where_clause = "WHERE u.grade LIKE 'Junior High%'";
} elseif ($admin_type == 'shs') {
    $where_clause = "WHERE u.grade LIKE 'Senior High%'";
} elseif ($admin_type == 'college') {
    $where_clause = "WHERE u.grade LIKE 'College%'";
}

$stmt = $conn->prepare("SELECT u.id, u.name, u.grade, u.join_date, u.user_status,
    COALESCE(SUM(gs.score), 0) AS total_score,
    COALESCE(COUNT(gs.id), 0) AS games_played,
    COALESCE(AVG(gs.score), 0) AS avg_score,
    MAX(gs.timestamp) AS last_played
    FROM users u
    LEFT JOIN game_scores gs ON u.id = gs.user_id
    $where_clause
    GROUP BY u.id
    ORDER BY total_score DESC");
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);

// Determine active/inactive status (prefer DB column if exists)
$now = time();
foreach ($users as &$user) {
    // If user_status column exists, use it; otherwise, fallback to last played logic
    if (isset($user['user_status'])) {
        $user['active_status'] = $user['user_status'];
    } else {
        $last_played = isset($user['last_played']) && $user['last_played'] ? strtotime($user['last_played']) : 0;
        if ($last_played && ($now - $last_played) <= (30 * 24 * 60 * 60)) {
            $user['active_status'] = 'Active';
        } else {
            $user['active_status'] = 'Inactive';
        }
    }
}
unset($user);
$stmt->close();

// Compute improvement trend per user based on recent + previous scores
$scoresByUser = [];
$scoreStmt = $conn->prepare("SELECT user_id, score FROM game_scores ORDER BY user_id ASC, timestamp DESC");
$scoreStmt->execute();
$scoreResult = $scoreStmt->get_result();
while ($row = $scoreResult->fetch_assoc()) {
    $uid = $row['user_id'];
    if (!isset($scoresByUser[$uid])) {
        $scoresByUser[$uid] = [];
    }
    if (count($scoresByUser[$uid]) < 10) {
        $scoresByUser[$uid][] = intval($row['score']);
    }
}
$scoreStmt->close();

foreach ($users as &$user) {
    $userScores = $scoresByUser[$user['id']] ?? [];
    $recentScores = array_slice($userScores, 0, 5);
    $prevScores = array_slice($userScores, 5, 5);
    $improvement = 0;
    if (count($recentScores) > 0 && count($prevScores) > 0) {
        $recentAvg = array_sum($recentScores) / count($recentScores);
        $prevAvg = array_sum($prevScores) / count($prevScores);
        $improvement = $recentAvg - $prevAvg;
    }
    $user['improvement'] = round($improvement, 2);
}
unset($user);



// Pending Password Reset Requests feature removed as requested.

// AJAX endpoint: fetch student progress details for admin
if (isset($_GET['ajax_progress_user_id'])) {
    $progress_user_id = intval($_GET['ajax_progress_user_id']);

    // If requesting history for graph
    if (isset($_GET['history'])) {
        $stmt = $conn->prepare("SELECT game_name, score, timestamp FROM game_scores WHERE user_id = ? ORDER BY timestamp ASC LIMIT 50");
        $stmt->bind_param("i", $progress_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        $stmt->close();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'history' => $history]);
        exit;
    }

    $stmt = $conn->prepare("SELECT u.id, u.name, u.grade,
        COALESCE(SUM(gs.score), 0) AS total_score,
        COALESCE(COUNT(gs.id), 0) AS games_played,
        COALESCE(AVG(gs.score), 0) AS avg_score,
        MAX(gs.timestamp) AS last_played
      FROM users u
      LEFT JOIN game_scores gs ON u.id = gs.user_id
      WHERE u.id = ?
      GROUP BY u.id");

    if ($stmt) {
        $stmt->bind_param("i", $progress_user_id);
        $stmt->execute();
        $progressResult = $stmt->get_result();
        $progressData = $progressResult->fetch_assoc() ?: [];
        $stmt->close();
    } else {
        $progressData = [];
    }

    $gameStats = [];
    $stmt = $conn->prepare("SELECT game_name, COUNT(*) AS games_played, SUM(score) AS total_score, AVG(score) AS avg_score, MAX(timestamp) AS last_played
        FROM game_scores
        WHERE user_id = ?
        GROUP BY game_name
        ORDER BY total_score DESC");

    if ($stmt) {
        $stmt->bind_param("i", $progress_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $gameStats[] = $row;
        }
        $stmt->close();
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'overall' => $progressData, 'by_game' => $gameStats]);
    exit;
}

// AJAX endpoint: fetch games for a specific grade
if (isset($_GET['ajax_grade_games'])) {
    $grade = trim($_GET['ajax_grade_games']);

    $gameStats = [];
    $stmt = $conn->prepare("SELECT gs.game_name, COUNT(*) AS games_played, SUM(gs.score) AS total_score, AVG(gs.score) AS avg_score, MAX(gs.timestamp) AS last_played
        FROM game_scores gs
        JOIN users u ON gs.user_id = u.id
        WHERE u.grade LIKE ?
        GROUP BY gs.game_name
        ORDER BY total_score DESC");

    if ($stmt) {
        $stmt->bind_param("s", $grade);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $gameStats[] = $row;
        }
        $stmt->close();
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'by_game' => $gameStats]);
    exit;
}

?>

<?php
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message ?? 'No action performed']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="icon" type="image/png" href="logo.png">
    <title><?php echo ucfirst($admin_type); ?> Admin Panel - BrainBoost</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: #1A1F24;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            box-shadow: 0 10px 30px rgba(94, 179, 255, 0.10);
        }

        h1 {
            color: #E8EAED;
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #E8EAED;
            font-size: 16px;
        }

        .users-table {
            background: #1A1F24;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid #2A3038;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-top: 8px;
            scrollbar-width: thin;
            scrollbar-color: #5EB3FF #23272f;
        }

        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #5EB3FF;
            border-radius: 4px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #23272f;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #E0E0E0;
            border-radius: 12px;
            overflow: hidden;
            min-width: 720px;
        }

        th, td {
            padding: 16px 10px;
            text-align: left;
            border-bottom: 1px solid #E0E0E0;
            min-width: 80px;
        }

        th {
            color: #E8EAED;
            font-weight: 600;
            background: #2A3038;
        }

        td {
            color: #E8EAED;
        }

        .table-title {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 600;
        }

        .back-btn {
            background: #5EB3FF;
            color: #0F1419;
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            transition: all 0.3s ease;
            min-width: 44px;
            min-height: 44px;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(94, 179, 255, 0.25);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #E0E0E0;
            border-radius: 12px;
            overflow: hidden;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #E0E0E0;
            border-right: 1px solid #E0E0E0;
        }

        th:last-child, td:last-child {
            border-right: none;
        }

        th {
            color: #E8EAED;
            font-weight: 600;
            background: #2A3038;
        }

        td {
            color: #E8EAED;
        }

        .reset-btn {
            background: #5EB3FF;
            color: #0F1419;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s ease;
            min-width: 44px;
            min-height: 44px;
        }

        .reset-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(94, 179, 255, 0.25);
        }

        .manage-btn {
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s ease;
            margin: 0 2px;
            min-width: 44px;
            min-height: 44px;
        }

        .delete-btn {
            background: #FF6B6B;
            color: #FFFFFF;
        }

        .delete-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(255, 107, 107, 0.15);
        }

        .student-name {
            color: #5EB3FF;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }

        .student-name:hover {
            color: #7BC4FF;
            text-decoration: underline;
        }

        .game-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .game-modal.show {
            display: flex;
        }

        .game-modal-box {
            background: #1A1F24;
            border: 1px solid #2A3038;
            border-radius: 16px;
            padding: 26px;
            width: min(420px, 100%);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            color: #E8EAED;
            text-align: center;
        }

        .game-modal-box h3 {
            margin-bottom: 10px;
            color: #E8EAED;
        }

        .game-modal-box ul {
            list-style: none;
            padding: 0;
            margin: 12px 0 18px;
            text-align: left;
        }

        .game-modal-box li {
            padding: 6px 0;
            border-bottom: 1px solid #2A3038;
        }

        .game-modal-close {
            background: #5EB3FF;
            border: none;
            border-radius: 8px;
            color: #0F1419;
            padding: 10px 16px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 8px;
        }

        .game-modal-close:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(94, 179, 255, 0.25);
        }

        .message {
            background: #2A3038;
            color: #E8EAED;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #3A4048;
            transition: all 0.25s ease;
        }

        .message.success {
            background: rgba(16, 185, 129, 0.16);
            color: #10b981;
            border-color: rgba(16, 185, 129, 0.4);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.1);
        }

        .message.error {
            background: rgba(239, 68, 68, 0.16);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.4);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.1);
        }

        /* Password Reset Success Modal */
        @keyframes fadeInModal {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes shimmer {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .confirm-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.65);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
        }

        .confirm-modal.show {
            display: flex;
        }

        .confirm-modal-box {
            background: #1A1F24;
            border: 1px solid #2A3038;
            border-radius: 16px;
            padding: 22px;
            width: min(360px, 100%);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            color: #E8EAED;
            text-align: center;
        }

        .confirm-modal-box h3 {
            margin-bottom: 12px;
            color: #E8EAED;
            font-size: 16px;
        }

        .confirm-modal-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 14px;
        }

        .confirm-btn-yes,
        .confirm-btn-no {
            min-width: 100px;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid transparent;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .confirm-btn-yes {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #0F1419;
            border: none;
        }

        .confirm-btn-yes:hover {
            background: linear-gradient(135deg, #4A9FFF 0%, #5EB3FF 100%);
            color: #0F1419;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(94, 179, 255, 0.35);
        }

        .confirm-btn-no {
            background: transparent;
            color: #5EB3FF;
            border: 2px solid #5EB3FF;
        }
        .confirm-btn-no:hover {
            background: rgba(94, 179, 255, 0.1);
            color: #5EB3FF;
            border-color: #5EB3FF;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(94, 179, 255, 0.25);
        }

        .modal-message {
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 10px;
            font-size: 13px;
            font-weight: 500;
        }

        .modal-message.success {
            background: rgba(16, 185, 129, 0.2);
            color: #7FE8B8;
            border: 1px solid rgba(16, 185, 129, 0.4);
        }

        .modal-message.error {
            background: rgba(255, 107, 107, 0.2);
            color: #FF9999;
            border: 1px solid rgba(255, 107, 107, 0.4);
        }

        @media (max-width: 768px) {
            body {
                padding: 8px;
            }

            .container {
                max-width: 100%;
                padding: 0;
            }

            .users-table {
                padding: 8px;
                margin: 0;
                border-radius: 10px;
            }

            .table-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .table-header h2 {
                font-size: 18px;
            }

            .table-header div {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }

            .table-header label {
                width: 100%;
            }

            .users-table table {
                font-size: 12px;
            }

            .users-table th, .users-table td {
                padding: 6px;
            }

            .game-modal-box,
            .confirm-modal-box {
                width: min(98vw, 420px);
                padding: 10px;
            }
        }

        @media (max-width: 480px) {
            h1 {
                font-size: 18px;
            }

            .subtitle {
                font-size: 12px;
            }

            .users-table table {
                font-size: 11px;
            }

            .users-table th, .users-table td {
                padding: 4px;
            }

            .table-header div {
                flex-direction: column;
            }

            #searchInput,
            #sortSelect,
            #filterSelect {
                width: 100%;
                min-width: auto;
                font-size: 14px;
                padding: 10px;
            }

            .back-btn {
                width: 100%;
                text-align: center;
                font-size: 15px;
                padding: 14px 0;
            }
        }

        /* Modal Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(20px);
            }
        }

        .modal.show {
            animation: fadeIn 0.3s ease-in-out;
        }

        .modal.show .modal-content {
            animation: slideUp 0.4s ease-out;
        }

        /* Button Animations */
        .modal-btn {
            transition: all 0.3s ease-in-out;
        }

        .modal-btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(77, 163, 255, 0.2);
        }

        .modal-btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(255, 107, 107, 0.3);
        }

        .modal-btn-cancel:active {
            transform: translateY(0);
        }

        .modal-btn-submit:active {
            transform: translateY(0);
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- LOGO/HEADER SECTION FIRST -->
        <div class="header">
            <div class="logo"><img src="logo.png" alt="BrainBoost Logo" style="width: 100%; height: 100%; border-radius: 15px;"></div>
            <h1><?php echo ucfirst($admin_type); ?> Admin Panel</h1>
            <p class="subtitle">Manage <?php echo $admin_type == 'all' ? 'all' : ($admin_type == 'jhs' ? 'Junior High School' : ($admin_type == 'shs' ? 'Senior High School' : 'College')); ?> user accounts</p>
        </div>
        <!-- DASHBOARD CARDS SECTION -->
        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; justify-content: center;">
            <!-- Total Users -->
            <div style="flex:1 1 120px; min-width:120px; max-width:120px; height:110px; background:#22304a; border-radius:12px; color:#fff; padding:8px 4px; box-shadow:0 2px 8px rgba(34,48,74,0.18); position:relative; text-align:center; margin-right:8px; margin-bottom:8px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
                <div style="font-size:13px; font-weight:600; opacity:0.85;">TOTAL USERS</div>
                <div style="font-size:1.5rem; font-weight:700; margin:4px 0 2px; letter-spacing:1px;"> <?php echo $total_users; ?> </div>
                <!-- Icon removed -->
            </div>
            <!-- Visible Grade Levels and User Counts for Logged-in Admin -->
            <?php foreach ($visible_grades as $g): ?>
                <div style="flex:1 1 120px; min-width:120px; max-width:120px; height:110px; background:#1e293b; border-radius:12px; color:#fff; padding:8px 4px; box-shadow:0 2px 8px rgba(30,41,59,0.18); position:relative; text-align:center; margin-right:8px; margin-bottom:8px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
                    <div style="font-size:13px; font-weight:600; opacity:0.85;">
                        <?php
                        // Always show grade with (6 Games)
                        if ($g === 'Junior High' || strpos($g, 'Junior High') !== false) {
                            echo 'Junior High (6 Games)';
                        } elseif ($g === 'Senior High' || strpos($g, 'Senior High') !== false) {
                            echo 'Senior High (6 Games)';
                        } elseif (strpos($g, 'College') !== false) {
                            echo 'College (6 Games)';
                        } else {
                            echo htmlspecialchars($g);
                        }
                        ?>
                    </div>
                    <div style="font-size:1.5rem; font-weight:700; margin:4px 0 2px; letter-spacing:1px;">
                        <?php echo $visible_grade_counts[$g]; ?>
                    </div>
                    <div style="font-size:12px; margin-top:2px; color:#fff;">
                        Users
                    </div>
                    <!-- Icon removed -->
                </div>
            <?php endforeach; ?>
            <!-- Active Users -->
            <div style="flex:1 1 120px; min-width:120px; max-width:120px; height:110px; background:#334155; border-radius:12px; color:#fff; padding:8px 4px; box-shadow:0 2px 8px rgba(51,65,85,0.18); position:relative; text-align:center; margin-right:8px; margin-bottom:8px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
                <div style="font-size:13px; font-weight:600; opacity:0.85;">ACTIVE USERS</div>
                <div style="font-size:1.5rem; font-weight:700; margin:4px 0 2px; letter-spacing:1px;"> <?php echo $active_users; ?> </div>
                <!-- Icon removed -->
            </div>
            <!-- Inactive Users -->
            <div style="flex:1 1 120px; min-width:120px; max-width:120px; height:110px; background:#3b222c; border-radius:12px; color:#fff; padding:8px 4px; box-shadow:0 2px 8px rgba(59,34,44,0.18); position:relative; text-align:center; margin-right:8px; margin-bottom:8px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
                <div style="font-size:13px; font-weight:600; opacity:0.85;">INACTIVE USERS</div>
                <div style="font-size:1.5rem; font-weight:700; margin:4px 0 2px; letter-spacing:1px;"> <?php echo $inactive_users; ?> </div>
                <!-- Icon removed -->
            </div>
        </div>
        <script>
        // No dropdown logic needed for grade counts

        // --- AUTO-REFRESH USER COUNTS ---
        function updateUserCounts() {
            fetch('get_user_counts.php')
                .then(response => response.json())
                .then(data => {
                    if (data.active !== undefined && data.inactive !== undefined) {
                        document.querySelectorAll('div').forEach(function(div) {
                            if (div.textContent.trim() === 'ACTIVE USERS') {
                                let next = div.nextElementSibling;
                                if (next) next.textContent = data.active;
                            }
                            if (div.textContent.trim() === 'INACTIVE USERS') {
                                let next = div.nextElementSibling;
                                if (next) next.textContent = data.inactive;
                            }
                        });
                    }
                });
        }
        setInterval(updateUserCounts, 5000); // update every 5 seconds
        // Initial call
        updateUserCounts();
        </script>
        <!-- END DASHBOARD CARDS SECTION -->

        <div class="users-table">
            <div class="table-header">
                <h2 class="table-title">User Accounts</h2>
                <div style="display:flex; gap:10px; align-items:center; flex-wrap: wrap;">
                    <label style="color:#E8EAED; font-size:0.95rem;">Search:
                        <input id="searchInput" type="text" placeholder="Search by name..." style="border-radius:8px; padding:6px; border:1px solid #3A4048; background:#2A3038; color:#E8EAED; min-width:180px;">
                    </label>
                    <label style="color:#E8EAED; font-size:0.95rem;">Sort by:
                        <select id="sortSelect" style="border-radius:8px; padding:6px; background:#2A3038; color:#E8EAED; border:1px solid #3A4048;">
                            <option value="total_score">Total Score</option>
                            <option value="games_played">Games Played</option>
                            <option value="avg_score">Average Score</option>
                            <option value="improvement">Improvement</option>
                        </select>
                    </label>
                    <label style="color:#E8EAED; font-size:0.95rem;">Filter:
                        <select id="filterSelect" style="border-radius:8px; padding:6px; background:#2A3038; color:#E8EAED; border:1px solid #3A4048;">
                            <option value="all">All</option>
                            <option value="low_engagement">Low Engagement (&lt;10 plays)</option>
                            <option value="high_improvement">High Improvement (&gt;=10)</option>
                        </select>
                    </label>
                </div>
                   <!-- Approved Grade Requests Button -->
                         <a href="admin_grade_requests.php" class="back-btn" style="background: linear-gradient(135deg, #5EB3FF 0%, #5EB3FF 100%); color: #000000; margin-left:10px; margin-right:18px;">Approved switch grade level Requests</a>
                     <a href="#" class="back-btn" onclick="openAdminChangePasswordModal(); return false;" style="display:inline-block; text-align:center; margin-right:10px;"><span style="font-size:16px;">🔒</span> Change Password</a>
                <a href="#" onclick="confirmLogout(); return false;" class="back-btn" style="background: linear-gradient(135deg, #FF6B6B 0%, #E84545 100%); color: #fff;">Logout</a>
                <!-- Admin Change Password Modal -->

                <div id="adminChangePasswordModal" class="modal" style="z-index: 2000; display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.45); align-items: center; justify-content: center;">
                    <div class="modal-content" style="max-width: 400px; width: 95%; padding: 32px 24px; border-radius: 16px; background: #1A1F24; border: 1.5px solid #5EB3FF; box-shadow: 0 20px 60px rgba(0,0,0,0.3); margin: auto;">
                        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                            <h2 class="modal-title" style="color: #E8EAED; font-size: 22px; font-weight: 700;">Change Admin Password</h2>
                            <button class="modal-close" onclick="closeAdminChangePasswordModal()" style="background: none; border: none; color: #8A8E94; font-size: 28px; cursor: pointer;">×</button>
                        </div>
                        <form id="adminChangePasswordForm" method="POST" style="width: 100%;">
                            <div id="adminModalMessage" style="margin-bottom: 10px;"></div>
                            <div class="modal-form-group" style="margin-bottom: 18px;">
                                <label class="modal-label" for="adminCurrentPassword" style="color: #E8EAED; font-size: 15px; font-weight: 500; margin-bottom: 6px; display: block;">Current Password</label>
                                <div class="password-field" style="position: relative;">
                                    <input type="password" id="adminCurrentPassword" name="current_password" class="modal-input" placeholder="Enter current password" required style="width: 100%; padding: 10px 36px 10px 12px; border-radius: 8px; border: 1px solid #3A4048; background: #2A3038; color: #E8EAED; font-size: 15px;">
                                    <span class="eye-toggle" id="toggleAdminCurrentPassword" onclick="togglePasswordField('adminCurrentPassword', 'toggleAdminCurrentPassword')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 16px; color: #8A8E94;">👁️</span>
                                </div>
                            </div>
                            <div class="modal-form-group" style="margin-bottom: 18px;">
                                <label class="modal-label" for="adminNewPassword" style="color: #E8EAED; font-size: 15px; font-weight: 500; margin-bottom: 6px; display: block;">New Password</label>
                                <div class="password-field" style="position: relative;">
                                    <input type="password" id="adminNewPassword" name="new_password" class="modal-input" placeholder="Enter new password" required style="width: 100%; padding: 10px 36px 10px 12px; border-radius: 8px; border: 1px solid #3A4048; background: #2A3038; color: #E8EAED; font-size: 15px;">
                                    <span class="eye-toggle" id="toggleAdminNewPassword" onclick="togglePasswordField('adminNewPassword', 'toggleAdminNewPassword')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 16px; color: #8A8E94;">👁️</span>
                                </div>
                            </div>
                            <div class="modal-form-group" style="margin-bottom: 18px;">
                                <label class="modal-label" for="adminConfirmPassword" style="color: #E8EAED; font-size: 15px; font-weight: 500; margin-bottom: 6px; display: block;">Confirm New Password</label>
                                <div class="password-field" style="position: relative;">
                                    <input type="password" id="adminConfirmPassword" name="confirm_password" class="modal-input" placeholder="Confirm new password" required style="width: 100%; padding: 10px 36px 10px 12px; border-radius: 8px; border: 1px solid #3A4048; background: #2A3038; color: #E8EAED; font-size: 15px;">
                                    <span class="eye-toggle" id="toggleAdminConfirmPassword" onclick="togglePasswordField('adminConfirmPassword', 'toggleAdminConfirmPassword')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 16px; color: #8A8E94;">👁️</span>
                                </div>
                            </div>
                            <div class="modal-buttons" style="display: flex; gap: 10px; margin-top: 10px;">
                                <button type="button" class="modal-btn modal-btn-cancel" onclick="closeAdminChangePasswordModal()" style="flex:1; background: #2A3038; color: #5EB3FF; border: 1.5px solid #5EB3FF; border-radius: 8px; padding: 10px 0; font-size: 15px; font-weight: 600; cursor: pointer;">Cancel</button>
                                <button type="submit" class="modal-btn modal-btn-submit" style="flex:1; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #0F1419; border: none; border-radius: 8px; padding: 10px 0; font-size: 15px; font-weight: 600; cursor: pointer;">Change Password</button>
                            </div>
                            <input type="hidden" name="admin_change_password" value="1">
                        </form>
                    </div>
                </div>

                <!-- Logout Confirmation Modal -->
                <div id="logoutConfirmModal" class="modal" style="z-index: 2000; display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.45); align-items: center; justify-content: center;">
                    <div class="modal-content" style="max-width: 350px; width: 95%; padding: 32px 24px; border-radius: 16px; background: #1A1F24; border: 1.5px solid #5EB3FF; box-shadow: 0 20px 60px rgba(0,0,0,0.3); margin: auto;">
                        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                            <h2 class="modal-title" style="color: #E8EAED; font-size: 22px; font-weight: 700;">Confirm Logout</h2>
                            <button class="modal-close" onclick="closeLogoutConfirmModal()" style="background: none; border: none; color: #8A8E94; font-size: 28px; cursor: pointer;">×</button>
                        </div>
                        <div style="margin-bottom: 24px; color: #E8EAED; font-size: 15px;">
                            Are you sure you want to logout?
                        </div>
                        <div class="modal-buttons" style="display: flex; gap: 10px;">
                            <button type="button" class="modal-btn modal-btn-cancel" onclick="closeLogoutConfirmModal()" style="flex:1; background: #2A3038; color: #5EB3FF; border: 1.5px solid #5EB3FF; border-radius: 8px; padding: 10px 0; font-size: 15px; font-weight: 600; cursor: pointer;">Cancel</button>
                            <button type="button" class="modal-btn modal-btn-submit" onclick="performLogout()" style="flex:1; background: linear-gradient(135deg, #FF6B6B 0%, #E84545 100%); color: #fff; border: none; border-radius: 8px; padding: 10px 0; font-size: 15px; font-weight: 600; cursor: pointer;">Logout</button>
                        </div>
                    </div>
                </div>

                <!-- Reason Modal for Activate/Deactivate -->
                <div id="reasonModal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.65);align-items:center;justify-content:center;z-index:99999;">
                    <div style="background:#1A1F24;padding:28px 22px;border-radius:16px;max-width:350px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,0.3);border:1.5px solid #5EB3FF;text-align:center;">
                        <h3 id="reasonModalTitle" style="color:#E8EAED;font-size:18px;margin-bottom:10px;">Reason</h3>
                        <textarea id="reasonInput" rows="3" style="width:100%;border-radius:8px;padding:8px 10px;background:#2A3038;color:#E8EAED;border:1px solid #3A4048;font-size:15px;margin-bottom:12px;resize:none;"></textarea>
                        <div style="display:flex;gap:10px;justify-content:center;">
                            <button id="reasonSubmitBtn" style="flex:1;background:linear-gradient(135deg,#5EB3FF 0%,#4A9FFF 100%);color:#0F1419;border:none;border-radius:8px;padding:10px 0;font-size:15px;font-weight:600;cursor:pointer;">Submit</button>
                            <button id="reasonCancelBtn" style="flex:1;background:#2A3038;color:#5EB3FF;border:1.5px solid #5EB3FF;border-radius:8px;padding:10px 0;font-size:15px;font-weight:600;cursor:pointer;">Cancel</button>
                        </div>
                        <div id="reasonError" style="color:#ef4444;font-size:13px;margin-top:8px;display:none;"></div>
                    </div>
                </div>

                <script>
                // Admin Change Password Modal Functions
                function openAdminChangePasswordModal() {
                    const modal = document.getElementById('adminChangePasswordModal');
                    modal.style.display = 'flex';
                    modal.classList.add('show');
                    document.getElementById('adminChangePasswordForm').reset();
                    document.getElementById('adminModalMessage').innerHTML = '';
                }
                function closeAdminChangePasswordModal() {
                    const modal = document.getElementById('adminChangePasswordModal');
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.getElementById('adminChangePasswordForm').reset();
                    document.getElementById('adminModalMessage').innerHTML = '';
                }
                // Close modal when clicking outside the modal-content
                window.addEventListener('mousedown', function(e) {
                    const modal = document.getElementById('adminChangePasswordModal');
                    const content = document.querySelector('#adminChangePasswordModal .modal-content');
                    if (modal.style.display === 'flex' && !content.contains(e.target)) {
                        closeAdminChangePasswordModal();
                    }
                });

                // Show/hide password functionality for all eye icons in admin modal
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
                document.getElementById('adminChangePasswordForm').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const currentPassword = document.getElementById('adminCurrentPassword').value;
                    const newPassword = document.getElementById('adminNewPassword').value;
                    const confirmPassword = document.getElementById('adminConfirmPassword').value;
                    const messageDiv = document.getElementById('adminModalMessage');
                    messageDiv.innerHTML = '';
                    if (!currentPassword || !newPassword || !confirmPassword) {
                        messageDiv.innerHTML = '<div class="modal-message error">All fields are required.</div>';
                        return;
                    }
                    if (newPassword !== confirmPassword) {
                        messageDiv.innerHTML = '<div class="modal-message error">New passwords do not match.</div>';
                        return;
                    }
                    const passwordPattern = /^(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/;
                    if (!passwordPattern.test(newPassword)) {
                        messageDiv.innerHTML = '<div class="modal-message error">Password must be at least 8 characters with uppercase letter and number.</div>';
                        return;
                    }
                    try {
                        const formData = new FormData(document.getElementById('adminChangePasswordForm'));
                        formData.append('admin_change_password', '1');
                        const response = await fetch('admin.php', {
                            method: 'POST',
                            body: formData,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (response.ok) {
                            const json = await response.json();
                            if (json.success) {
                                messageDiv.innerHTML = '<div class="modal-message success">' + json.message + '</div>';
                                document.getElementById('adminChangePasswordForm').reset();
                                setTimeout(() => { closeAdminChangePasswordModal(); }, 2000);
                            } else {
                                messageDiv.innerHTML = '<div class="modal-message error">' + json.message + '</div>';
                            }
                        } else {
                            messageDiv.innerHTML = '<div class="modal-message error">Error communicating with server.</div>';
                        }
                    } catch (error) {
                        messageDiv.innerHTML = '<div class="modal-message error">Network error. Please try again.</div>';
                    }
                });

                // Logout confirmation functions
                function confirmLogout() {
                    const modal = document.getElementById('logoutConfirmModal');
                    modal.style.display = 'flex';
                    modal.classList.add('show');
                }
                function closeLogoutConfirmModal() {
                    const modal = document.getElementById('logoutConfirmModal');
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                }
                function performLogout() {
                    window.location.href = 'logout.php';
                }
                // Close logout modal when clicking outside the modal-content
                window.addEventListener('mousedown', function(e) {
                    const modal = document.getElementById('logoutConfirmModal');
                    const content = modal.querySelector('.modal-content');
                    if (modal.style.display === 'flex' && !content.contains(e.target)) {
                        closeLogoutConfirmModal();
                    }
                });
                // Show modal and get reason
                function showReasonModal(action, callback) {
                    const modal = document.getElementById('reasonModal');
                    const title = document.getElementById('reasonModalTitle');
                    const input = document.getElementById('reasonInput');
                    const submitBtn = document.getElementById('reasonSubmitBtn');
                    const cancelBtn = document.getElementById('reasonCancelBtn');
                    const errorDiv = document.getElementById('reasonError');
                    title.textContent = 'Reason for ' + (action.charAt(0).toUpperCase() + action.slice(1));
                    input.value = '';
                    errorDiv.style.display = 'none';
                    modal.style.display = 'flex';
                    submitBtn.onclick = function() {
                        if (!input.value.trim()) {
                            errorDiv.textContent = 'Reason is required.';
                            errorDiv.style.display = 'block';
                            return;
                        }
                        modal.style.display = 'none';
                        callback(input.value.trim());
                    };
                    cancelBtn.onclick = function() {
                        modal.style.display = 'none';
                    };
                }
            </script>
        </div>

               <div id="gradeToast" style="
            display: none;
            position: fixed;
            center: 30px;
            left: 40%;
            
            background: #23272f;
            color: #E8EAED;
            padding: 16px 32px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(16,185,129,0.12);
            font-size: 17px;
            z-index: 99999;
            border: 4.5px solid #5EB3FF;
            min-width: 320px;
            max-width: 90vw;
            text-align: left;
            animation: fadeInToast 0.1s;
            
        ">
            <span id="gradeToastMsg"></span>
            <button onclick="hideGradeToast()" style="background:none;border:none;color:#5EB3FF;font-size:20px;font-weight:bold;float:right;cursor:pointer;margin-left:18px;">&times;</button>
        </div>
        <script>
        function showGradeToast(msg) {
            var toast = document.getElementById('gradeToast');
            var msgSpan = document.getElementById('gradeToastMsg');
            msgSpan.textContent = msg;
            toast.style.display = 'block';
            setTimeout(hideGradeToast, 3500);
        }
        function hideGradeToast() {
            var toast = document.getElementById('gradeToast');
            toast.style.display = 'none';
        }
        <?php if (isset($_GET['grade_msg'])): ?>
        window.addEventListener('DOMContentLoaded', function() {
            showGradeToast(<?php echo json_encode($_GET['grade_msg']); ?>);
        });
        <?php endif; ?>
        </script>
        <style>
        @keyframes fadeInToast {
            from { opacity: 0; transform: translateY(-20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        #gradeToast { animation: fadeInToast 0.1s; }
        #gradeToast button:hover { color: #FF6B6B; }
        </style>

        <div class="table-responsive" tabindex="0" aria-label="Scroll for more">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Grade</th>
                    <th>Join Date</th>
                    <th>Total Score</th>
                    <th>Games Played</th>
                    <th>Avg Score</th>
                    <th>Improvement</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr data-games-played="<?php echo $user['games_played']; ?>" data-improvement="<?php echo $user['improvement']; ?>">
                <td><?php echo $user['id']; ?></td>
                <td><a href="#" class="student-name" onclick="showProgress(event, <?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>', '<?php echo addslashes($user['grade']); ?>')"><?php echo htmlspecialchars($user['name']); ?></a></td>
                <td>
                    <?php
                    // Always show 6 games for each grade, not clickable
                    $gradeLabel = $user['grade'];
                    if (strpos($gradeLabel, 'Junior High') !== false) {
                        echo 'Junior High (6 Games)';
                    } elseif (strpos($gradeLabel, 'Senior High') !== false) {
                        echo 'Senior High (6 Games)';
                    } elseif (strpos($gradeLabel, 'College') !== false) {
                        echo 'College (6 Games)';
                    } else {
                        echo htmlspecialchars($gradeLabel);
                    }
                    ?>
                </td>
                    <td><?php echo $user['join_date']; ?></td>
                    <td><?php echo $user['total_score']; ?></td>
                    <td><?php echo $user['games_played']; ?></td>
                    <td><?php echo number_format($user['avg_score'], 2); ?></td>
                    <td><?php echo number_format($user['improvement'], 2); ?></td>
                    <td style="text-align:center;"><span class="user-status-label" data-user-id="<?php echo $user['id']; ?>" style="color:<?php echo $user['active_status'] === 'Active' ? '#10b981' : '#ef4444'; ?>;font-weight:600;">
                        <?php echo $user['active_status']; ?></span></td>
                    <td>
                        <form method="POST" class="toggle-status-form" style="display:inline;">
                            <input type="hidden" name="toggle_user_id" value="<?php echo $user['id']; ?>">
                            <input type="hidden" name="toggle_action" value="<?php echo $user['active_status'] === 'Active' ? 'deactivate' : 'activate'; ?>">
                            <button type="submit" class="manage-btn toggle-status-btn" data-user-id="<?php echo $user['id']; ?>" style="background:#5EB3FF;color:#0F1419;min-width:90px;">
                                <?php echo $user['active_status'] === 'Active' ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>



    <!-- Game list modal -->
    <div id="gameModal" class="game-modal" onclick="if(event.target === this) closeGameModal()">
        <div class="game-modal-box">
            <h3 id="gameModalTitle"></h3>
            <ul id="gameModalList"></ul>
            <button class="game-modal-close" onclick="closeGameModal()">Close</button>
        </div>
    </div>


    <!-- Pending Password Reset Requests feature removed as requested. -->


    <script>
        let pendingResetForm = null;
        let pendingResetData = null;

        function showMessage(msg, type='success') {
            const msgDiv = document.getElementById('messageDiv');
            msgDiv.textContent = msg;
            msgDiv.classList.remove('success', 'error');
            msgDiv.classList.add(type);
            msgDiv.style.display = 'block';
            setTimeout(() => {
                msgDiv.style.display = 'none';
                msgDiv.classList.remove('success', 'error');
            }, 3000);
        }




        // AJAX for Activate/Deactivate with reason
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.toggle-status-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const userId = form.querySelector('input[name="toggle_user_id"]').value;
                    const action = form.querySelector('input[name="toggle_action"]').value;
                    const btn = form.querySelector('.toggle-status-btn');
                    const statusLabel = document.querySelector('.user-status-label[data-user-id="' + userId + '"]');
                    showReasonModal(action, function(reason) {
                        // Add reason to hidden input
                        let reasonInput = form.querySelector('input[name="toggle_reason"]');
                        if (!reasonInput) {
                            reasonInput = document.createElement('input');
                            reasonInput.type = 'hidden';
                            reasonInput.name = 'toggle_reason';
                            form.appendChild(reasonInput);
                        }
                        reasonInput.value = reason;
                        btn.disabled = true;
                        fetch('admin.php', {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `ajax_toggle_user_id=${userId}&ajax_toggle_action=${action}&ajax_toggle_reason=${encodeURIComponent(reason)}`
                        })
                        .then(res => res.json())
                        .then(data => {
                            btn.disabled = false;
                            if (data.success) {
                                // Toggle button and status label
                                if (action === 'deactivate') {
                                    statusLabel.textContent = 'Inactive';
                                    statusLabel.style.color = '#ef4444';
                                    btn.textContent = 'Activate';
                                    form.querySelector('input[name="toggle_action"]').value = 'activate';
                                } else {
                                    statusLabel.textContent = 'Active';
                                    statusLabel.style.color = '#10b981';
                                    btn.textContent = 'Deactivate';
                                    form.querySelector('input[name="toggle_action"]').value = 'deactivate';
                                }
                                showMessage(data.message, 'success');
                            } else {
                                showMessage(data.message || 'Failed to update status', 'error');
                            }
                        })
                        .catch(() => {
                            btn.disabled = false;
                            showMessage('Network error', 'error');
                        });
                    });
                });
            });
        });

        function applyTableSortFilter() {
            const sortKey = document.getElementById('sortSelect').value;
            const filterType = document.getElementById('filterSelect').value;
            const searchText = document.getElementById('searchInput').value.trim().toLowerCase();
            const tbody = document.querySelector('.users-table table tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));

            rows.forEach(row => {
                const gamesPlayed = Number(row.dataset.gamesPlayed);
                const improvement = Number(row.dataset.improvement);
                const name = row.children[1] ? row.children[1].textContent.toLowerCase() : '';
                let visible = true;

                if (filterType === 'low_engagement') {
                    visible = gamesPlayed < 10;
                } else if (filterType === 'high_improvement') {
                    visible = improvement >= 10;
                }

                if (searchText && !name.includes(searchText)) {
                    visible = false;
                }

                row.style.display = visible ? '' : 'none';
            });

            const visibleRows = rows.filter(row => row.style.display !== 'none');
            visibleRows.sort((a, b) => {
                let aVal, bVal;
                switch (sortKey) {
                    case 'games_played':
                        aVal = Number(a.dataset.gamesPlayed);
                        bVal = Number(b.dataset.gamesPlayed);
                        break;
                    case 'avg_score':
                        aVal = Number(a.children[6].textContent);
                        bVal = Number(b.children[6].textContent);
                        break;
                    case 'improvement':
                        aVal = Number(a.dataset.improvement);
                        bVal = Number(b.dataset.improvement);
                        break;
                    default:
                        aVal = Number(a.children[4].textContent);
                        bVal = Number(b.children[4].textContent);
                }
                return bVal - aVal;
            });

            visibleRows.forEach(row => tbody.appendChild(row));
        }

        document.getElementById('sortSelect').addEventListener('change', applyTableSortFilter);
        document.getElementById('filterSelect').addEventListener('change', applyTableSortFilter);
        document.getElementById('searchInput').addEventListener('input', applyTableSortFilter);

        // initial sort/filter
        applyTableSortFilter();


        // Pending Password Reset Requests JS removed as requested.

        let progressChartInstance = null;
        async function showProgress(event, userId, name, grade) {
            event.preventDefault();
            const modal = document.getElementById('gameModal');
            const title = document.getElementById('gameModalTitle');
            const list = document.getElementById('gameModalList');
            let graphBox = document.getElementById('progressGraphBox');
            let graphCanvas = document.getElementById('progressGraph');

            // If the graphBox/canvas do not exist, create them (for progress only)
            if (!graphBox) {
                graphBox = document.createElement('div');
                graphBox.id = 'progressGraphBox';
                graphBox.style.display = 'none';
                graphBox.style.marginBottom = '18px';
                graphCanvas = document.createElement('canvas');
                graphCanvas.id = 'progressGraph';
                graphCanvas.width = 350;
                graphCanvas.height = 180;
                graphBox.appendChild(graphCanvas);
                list.parentNode.insertBefore(graphBox, list);
            }

            title.textContent = name + ' — Progress Overview';
            list.innerHTML = '<li>Loading progress...</li>';
            graphBox.style.display = 'none';
            if (progressChartInstance) {
                progressChartInstance.destroy();
                progressChartInstance = null;
            }
            modal.classList.add('show');

            try {
                const response = await fetch(`admin.php?ajax_progress_user_id=${userId}`);
                if (!response.ok) {
                    list.innerHTML = '<li>Failed to load progress details.</li>';
                    return;
                }
                const data = await response.json();
                if (!data.success) {
                    list.innerHTML = '<li>No progress data available.</li>';
                    return;
                }

                const overall = data.overall || {};
                const byGame = data.by_game || [];

                // Fetch per-game score history for graph
                const historyResp = await fetch(`admin.php?ajax_progress_user_id=${userId}&history=1`);
                let historyData = [];
                if (historyResp.ok) {
                    const h = await historyResp.json();
                    if (h.success && Array.isArray(h.history)) {
                        historyData = h.history;
                    }
                }

                // Prepare graph data: group by game, chronological order
                const gameSessions = {};
                const sessionLabels = [];
                historyData.forEach(item => {
                    const game = item.game_name;
                    const score = parseInt(item.score, 10);
                    const ts = new Date(item.timestamp);
                    // Format as MM/DD HH:MM
                    const pad = n => n.toString().padStart(2, '0');
                    const label = `${pad(ts.getMonth() + 1)}/${pad(ts.getDate())} ${pad(ts.getHours())}:${pad(ts.getMinutes())}`;
                    if (!sessionLabels.includes(label)) sessionLabels.push(label);
                    if (!gameSessions[game]) gameSessions[game] = {};
                    gameSessions[game][label] = score;
                });

                // Only show graph if there is enough data
                if (sessionLabels.length > 0 && Object.keys(gameSessions).length > 0) {
                    graphBox.style.display = 'block';
                    const colors = [
                        '#b537f2', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316'
                    ];
                    const datasets = Object.keys(gameSessions).sort().map((game, idx) => {
                        return {
                            label: game,
                            data: sessionLabels.map(lab => gameSessions[game][lab] || 0),
                            borderColor: colors[idx % colors.length],
                            backgroundColor: colors[idx % colors.length] + '55',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            pointBackgroundColor: colors[idx % colors.length],
                            pointBorderColor: '#fff'
                        };
                    });
                    progressChartInstance = new Chart(graphCanvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: sessionLabels,
                            datasets: datasets
                        },
                        options: {
                            responsive: false,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: '#000000' }
                                },
                                tooltip: { mode: 'index', intersect: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: 'rgba(77, 163, 255, 0.1)' },
                                    ticks: { color: '#000000' }
                                },
                                x: {
                                    grid: { color: 'rgba(77, 163, 255, 0.1)' },
                                    ticks: { color: '#000000' }
                                }
                            },
                            interaction: { mode: 'nearest', axis: 'x', intersect: false }
                        }
                    });
                } else {
                    graphBox.style.display = 'none';
                }

                let html = '';
                html += `<li><strong>Total Score:</strong> ${overall.total_score || 0}</li>`;
                html += `<li><strong>Games Played:</strong> ${overall.games_played || 0}</li>`;
                html += `<li><strong>Average Score:</strong> ${overall.avg_score ? parseFloat(overall.avg_score).toFixed(2) : '0.00'}</li>`;

                if (byGame.length > 0) {
                    html += '<li><strong>Per-game breakdown:</strong></li>';
                    byGame.forEach(game => {
                        html += `<li>${game.game_name}: ${game.games_played} plays, total ${game.total_score}, avg ${parseFloat(game.avg_score).toFixed(2)}</li>`;
                    });
                } else {
                    html += '<li>No game sessions recorded yet.</li>';
                }

                list.innerHTML = html;
            } catch (err) {
                list.innerHTML = '<li>Error loading progress info.</li>';
            }
        }

        function closeGameModal() {
            document.getElementById('gameModal').classList.remove('show');
        }

        async function showGradeGames(event, grade) {
            
            return false;
        }

        let pendingDeleteId = null;


        

    </script>
</body>
</html>
