<?php
include 'conn.php';

// Query for active users
$active_query = "SELECT COUNT(*) as count FROM users WHERE user_status = 'Active'";
$inactive_query = "SELECT COUNT(*) as count FROM users WHERE user_status = 'Inactive'";

$active_result = mysqli_query($conn, $active_query);
$inactive_result = mysqli_query($conn, $inactive_query);

$active_count = 0;
$inactive_count = 0;

if ($active_result) {
    $row = mysqli_fetch_assoc($active_result);
    $active_count = $row['count'];
}
if ($inactive_result) {
    $row = mysqli_fetch_assoc($inactive_result);
    $inactive_count = $row['count'];
}

header('Content-Type: application/json');
echo json_encode([
    'active' => $active_count,
    'inactive' => $inactive_count
]);
?>
