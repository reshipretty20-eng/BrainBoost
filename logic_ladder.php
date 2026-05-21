<?php
// Logic Ladder Game for SHS Level
// Author: BrainBoost Team
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_grade'] !== 'Senior High (6 Games)') {
    header('Location: index.php');
    exit;
}

// Save score logic (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    require_once 'conn.php';
    $user_id = $_SESSION['user_id'];
    $score = intval($_POST['score']);
    $correctCount = isset($_POST['correctCount']) ? intval($_POST['correctCount']) : 0;
    $totalQuestions = isset($_POST['totalQuestions']) ? intval($_POST['totalQuestions']) : 0;
    $stmt = $conn->prepare('INSERT INTO game_scores (user_id, game_name, score, correct_answers, total_questions) VALUES (?, ?, ?, ?, ?)');
    $game_name = 'Logic Ladder';
    $stmt->bind_param('isiii', $user_id, $game_name, $score, $correctCount, $totalQuestions);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logic Ladder - BrainBoost</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1A1F24;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 0;
        }
        .game-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .game-header {
            margin-top: 20px;
            margin-bottom: 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            width: 100%;
        }
        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .game-subtitle {
            color: #E8EAED;
            font-size: 15px;
        }
        .game-info {
            display: flex;
            justify-content: space-around;
            width: 100%;
            margin-bottom: 30px;
            gap: 15px;
        }
        .game-info-card {
            flex: 1;
            background: #2A3038;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            border: 1px solid rgba(94, 179, 255, 0.2);
        }
        .game-info-label {
            color: #E8EAED;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .game-info-value {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
        }
        .intro-card {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 25px;
            text-align: center;
        }
        .intro-card p {
            color: #E8EAED;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .intro-card .note {
            background: rgba(94, 179, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #E8EAED;
        }
        .ladder-question {
            color: #E8EAED;
            font-size: 1.2rem;
            margin-bottom: 18px;
            text-align: center;
        }
        .ladder-options {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 18px;
        }
        .ladder-btn {
            background: #5EB3FF;
            color: #0F1419;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .ladder-btn:hover { background: #3498db; }
        .ladder-status {
            margin-bottom: 18px;
            font-size: 1rem;
            min-height: 24px;
            text-align: center;
        }
        .ladder-score {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
        .ladder-complete {
            font-size: 1.3rem;
            color: #5EB3FF;
            margin-top: 18px;
            text-align: center;
        }
        /* Modal styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        .modal-overlay.show { display: flex; }
        .modal-content {
            background: #1A1F24;
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            max-width: 400px;
            width: 100%;
            border: 1px solid rgba(77, 163, 255, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.7);
        }
        .modal-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 0.6s ease-in-out;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .modal-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
        }
        .modal-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 40px;
        }
        .modal-stat {
            flex: 1;
            background: rgba(77, 163, 255, 0.1);
            border: 1px solid rgba(77, 163, 255, 0.3);
            border-radius: 12px;
            padding: 20px;
        }
        .modal-stat-label {
            color: #E8EAED;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .modal-stat-value {
            color: #E8EAED;
            font-size: 32px;
            font-weight: 700;
        }
        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .modal-btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .modal-btn.primary {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #1A1F24;
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);
        }
        .modal-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(94, 179, 255, 0.4);
        }
        .modal-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #E8EAED;
        }
        .modal-btn.secondary:hover {
            background: rgba(77, 163, 255, 0.1);
            border-color: rgba(77, 163, 255, 0.6);
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.history.back()" style="position: absolute; top: 18px; left: 18px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10;">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">🪜 Logic Ladder</div>
            <div class="game-subtitle">Climb the ladder by answering logic questions. Each correct answer moves you up. One mistake ends the game!</div>
        </div>
        <div class="intro-card" id="introCard">
            <p>Answer as many logic questions as you can! One mistake ends the game.</p>
            <div class="note">
                <strong>How to Play:</strong><br>
                Read each question carefully and select the best answer. Your score increases by 10 for each correct answer. Try to reach the top!
            </div>
            <button class="ladder-btn" id="startBtn" onclick="startGame()">Start Game</button>
        </div>
        <div class="game-info" id="gameInfo" style="display:none;">
            <div class="game-info-card">
                <div class="game-info-label">Score</div>
                <div class="game-info-value" id="ladderScore">0</div>
            </div>
            <div class="game-info-card">
                <div class="game-info-label">Question</div>
                <div class="game-info-value" id="ladderQNum">1</div>
            </div>
        </div>
        <div class="ladder-status" id="ladderStatus"></div>
        <div class="ladder-question" id="ladderQuestion" style="display:none;">Loading...</div>
        <div class="ladder-options" id="ladderOptions" style="display:none;"></div>
        <button class="ladder-btn" id="restartBtn" style="display:none;" onclick="restartGame()">Restart</button>
        <div class="ladder-complete" id="ladderComplete" style="display:none;"></div>
        <!-- Back to Home button removed -->
    </div>
    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon" id="modalIcon">✓</div>
            <h2 class="modal-title" id="modalTitle">Session Complete</h2>
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Final Score</div>
                    <div class="modal-stat-value" id="modalScore">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Questions Answered</div>
                    <div class="modal-stat-value" id="modalQuestions">0</div>
                </div>
            </div>
            <div class="modal-actions">
                <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
                <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>

            </div>
        </div>
    </div>
    <script>
    // Sample logic questions (expand as needed)
    const questions = [
        {
            q: 'If all roses are flowers and some flowers fade quickly, can we conclude that some roses fade quickly?',
            options: ['Yes', 'No', 'Cannot be determined', 'Only if roses are red'],
            answer: 2
        },
        {
            q: 'Which number comes next in the sequence: 2, 4, 8, 16, ?',
            options: ['18', '20', '24', '32'],
            answer: 3
        },
        {
            q: 'If it rains, the ground gets wet. The ground is wet. Did it rain?',
            options: ['Yes', 'No', 'Cannot be determined', 'Only if it is cloudy'],
            answer: 2
        },
        {
            q: 'Which is the odd one out: Apple, Banana, Carrot, Grape?',
            options: ['Apple', 'Banana', 'Carrot', 'Grape'],
            answer: 2
        },
        {
            q: 'A is taller than B. B is taller than C. Who is the shortest?',
            options: ['A', 'B', 'C', 'Cannot be determined'],
            answer: 2
        },
        {
            q: 'If 5 machines take 5 minutes to make 5 widgets, how long for 100 machines to make 100 widgets?',
            options: ['5', '100', '20', '1'],
            answer: 0
        },
        {
            q: 'What is the next letter in the series: J, F, M, A, M, J, J, A, S, O, ?',
            options: ['N', 'D', 'Q', 'P'],
            answer: 1
        },
        {
            q: 'If some cats are black and all black things are mysterious, are some cats mysterious?',
            options: ['Yes', 'No', 'Cannot be determined', 'Only if they are black'],
            answer: 0
        }
    ];
    let current = 0, score = 0, gameOver = false;
    function showQuestion() {
        if (current >= questions.length) {
            // Show modal
            document.getElementById('modalIcon').textContent = '✓';
            document.getElementById('modalIcon').style.color = '#5EB3FF';
            document.getElementById('modalTitle').textContent = 'Session Complete';
            document.getElementById('modalScore').textContent = score;
            document.getElementById('modalQuestions').textContent = current;
            document.getElementById('sessionModal').classList.add('show');
            saveScore();
            return;
        }
        document.getElementById('ladderQNum').textContent = current + 1;
        document.getElementById('ladderScore').textContent = score;
        document.getElementById('ladderQuestion').style.display = 'block';
        document.getElementById('ladderOptions').style.display = 'flex';
        document.getElementById('ladderQuestion').textContent = questions[current].q;
        document.getElementById('ladderOptions').innerHTML = '';
        questions[current].options.forEach((opt, idx) => {
            const btn = document.createElement('button');
            btn.className = 'ladder-btn';
            btn.textContent = opt;
            btn.onclick = () => checkAnswer(idx);
            document.getElementById('ladderOptions').appendChild(btn);
        });
        document.getElementById('ladderStatus').textContent = '';
    }
    function checkAnswer(idx) {
        if (gameOver) return;
        const q = questions[current];
        if (idx === q.answer) {
            score += 10;
            document.getElementById('ladderStatus').textContent = '✓ Correct!';
            document.getElementById('ladderScore').textContent = score;
            current++;
            setTimeout(showQuestion, 700);
        } else {
            // Show modal for game over
            document.getElementById('modalIcon').textContent = '❌';
            document.getElementById('modalIcon').style.color = '#ff6b6b';
            document.getElementById('modalTitle').textContent = 'Game Over';
            document.getElementById('modalScore').textContent = score;
            document.getElementById('modalQuestions').textContent = current;
            document.getElementById('sessionModal').classList.add('show');
            gameOver = true;
            saveScore();
        }
    }
    function restartGame() {
        current = 0; score = 0; gameOver = false;
        document.getElementById('ladderScore').textContent = 0;
        document.getElementById('ladderQNum').textContent = 1;
        document.getElementById('ladderStatus').textContent = '';
        document.getElementById('ladderQuestion').style.display = 'none';
        document.getElementById('ladderOptions').style.display = 'none';
        document.getElementById('sessionModal').classList.remove('show');
        document.getElementById('introCard').style.display = 'block';
        document.getElementById('gameInfo').style.display = 'none';
    }
    function saveScore() {
        if (score === 0) return;
        fetch('logic_ladder.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `score=${score}&correctCount=${current}&totalQuestions=${questions.length}`
        });
    }
    function startGame() {
        current = 0; score = 0; gameOver = false;
        document.getElementById('ladderScore').textContent = 0;
        document.getElementById('ladderQNum').textContent = 1;
        document.getElementById('ladderStatus').textContent = '';
        document.getElementById('introCard').style.display = 'none';
        document.getElementById('gameInfo').style.display = 'flex';
        document.getElementById('ladderQuestion').style.display = 'block';
        document.getElementById('ladderOptions').style.display = 'flex';
        showQuestion();
    }
    function goBack() {
        window.history.back();
    }
    function viewAnalysis() {
        window.location.href = 'analysis.php';
    }
    window.onload = function() {
        document.getElementById('ladderScore').textContent = 0;
        document.getElementById('ladderQNum').textContent = 1;
        document.getElementById('ladderStatus').textContent = '';
        document.getElementById('introCard').style.display = 'block';
        document.getElementById('gameInfo').style.display = 'none';
        document.getElementById('ladderQuestion').style.display = 'none';
        document.getElementById('ladderOptions').style.display = 'none';
    }
    </script>
</body>
</html>
