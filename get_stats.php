<?php
session_start();
include 'conn.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['totalScore' => 0, 'gamesPlayed' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT SUM(score) as totalScore, COUNT(*) as gamesPlayed FROM game_scores WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

echo json_encode([
    'totalScore' => $data['totalScore'] ?: 0,
    'gamesPlayed' => $data['gamesPlayed'] ?: 0
]);

$stmt->close();
$conn->close();
?>
