<?php
// Admin page to review grade change requests
session_start();
require_once 'conn.php';

// Check if admin (implement your own admin check logic)
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    die('Access denied.');
}

// Approve or reject logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action'];
    $admin_id = $_SESSION['user_id'];
    if ($action === 'approve') {
        // Get request details
        $stmt = $conn->prepare('SELECT user_id, requested_grade FROM grade_change_requests WHERE id = ? AND status = "pending"');
        $stmt->bind_param('i', $request_id);
        $stmt->execute();
        $stmt->bind_result($user_id, $requested_grade);
        if ($stmt->fetch()) {
            $stmt->close();
            // Update user grade
            $stmt2 = $conn->prepare('UPDATE users SET grade = ? WHERE id = ?');
            $stmt2->bind_param('si', $requested_grade, $user_id);
            $stmt2->execute();
            $stmt2->close();
            // Mark request as approved
            $stmt3 = $conn->prepare('UPDATE grade_change_requests SET status = "approved", reviewed_at = NOW(), reviewed_by = ? WHERE id = ?');
            $stmt3->bind_param('ii', $admin_id, $request_id);
            $stmt3->execute();
            $stmt3->close();
        } else {
            $stmt->close();
        }
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare('UPDATE grade_change_requests SET status = "rejected", reviewed_at = NOW(), reviewed_by = ? WHERE id = ? AND status = "pending"');
        $stmt->bind_param('ii', $admin_id, $request_id);
        $stmt->execute();
        $stmt->close();
    }
    $msg = ($action === 'approve') ? 'Grade request approved and user grade updated.' : 'Grade request rejected.';
    header('Location: admin.php?grade_msg=' . urlencode($msg));
    exit;
}

// Fetch pending requests
$result = $conn->query('SELECT r.id, u.name, r.requested_grade, r.requested_at FROM grade_change_requests r JOIN users u ON r.user_id = u.id WHERE r.status = "pending" ORDER BY r.requested_at ASC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Change Requests - Admin</title>
    <link rel="icon" type="image/png" href="logo.png">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #0F1419;
            min-height: 100vh;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo {
            width: 70px;
            height: 70px;
            margin: 0 auto 18px;
            background: #1A1F24;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            box-shadow: 0 10px 30px rgba(94, 179, 255, 0.10);
        }
        h1 {
            color: #E8EAED;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .subtitle {
            color: #E8EAED;
            font-size: 16px;
        }
        .card {
            background: #1A1F24;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid #2A3038;
            margin-bottom: 24px;
        }
        .requests-table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            min-width: 720px;
            background: #232a34;
        }
        th, td {
            padding: 13px 10px;
            text-align: center;
            border-bottom: 1px solid #2A3038;
        }
        th {
            color: #E8EAED;
            font-weight: 600;
            background: #2A3038;
        }
        td {
            color: #E8EAED;
        }
        .action-btn {
            border: none;
            border-radius: 8px;
            padding: 7px 18px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin: 0 2px;
            transition: all 0.2s;
        }
        .approve-btn {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: #fff;
        }
        .approve-btn:hover {
            background: linear-gradient(135deg, #34d399 0%, #10b981 100%);
        }
        .reject-btn {
            background: linear-gradient(135deg, #FF6B6B 0%, #E84545 100%);
            color: #fff;
        }
        .reject-btn:hover {
            background: linear-gradient(135deg, #E84545 0%, #FF6B6B 100%);
        }
        @media (max-width: 900px) {
            .container { max-width: 100%; }
            .requests-table { min-width: 100%; font-size: 13px; }
            th, td { padding: 10px 6px; }
        }
        @media (max-width: 600px) {
            .card { padding: 10px; }
            .logo { width: 50px; height: 50px; font-size: 24px; }
            h1 { font-size: 22px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><img src="logo.png" alt="BrainBoost Logo" style="width: 100%; height: 100%; border-radius: 15px;"></div>
            <h1>Grade Change Requests</h1>
            <p class="subtitle">Review and approve/reject pending grade change requests</p>
        </div>
        <div class="card">
            <table class="requests-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Requested Grade</th>
                        <th>Requested At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['id']) ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['requested_grade']) ?></td>
                        <td><?= htmlspecialchars($row['requested_at']) ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="approve" class="action-btn approve-btn">Approve</button>
                            </form>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="reject" class="action-btn reject-btn">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
