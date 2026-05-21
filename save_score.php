<?php
session_start();
include 'conn.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $game_name = $_POST['game_name'];
    $score = (int)$_POST['score'];
    $correct_answers = isset($_POST['correct_answers']) ? (int)$_POST['correct_answers'] : 0;
    $total_questions = isset($_POST['total_questions']) ? (int)$_POST['total_questions'] : 0;
    $avg_reaction_time = isset($_POST['avg_reaction_time']) ? (int)$_POST['avg_reaction_time'] : null;

    if ($avg_reaction_time !== null) {
        $stmt = $conn->prepare("INSERT INTO game_scores (user_id, game_name, score, correct_answers, total_questions, avg_reaction_time) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isiiii", $user_id, $game_name, $score, $correct_answers, $total_questions, $avg_reaction_time);
    } else {
        $stmt = $conn->prepare("INSERT INTO game_scores (user_id, game_name, score, correct_answers, total_questions) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isiii", $user_id, $game_name, $score, $correct_answers, $total_questions);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
