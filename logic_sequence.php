<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
    <link rel="icon" type="image/png" href="logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logic Sequence - BrainBoost</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1A1F24;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 20px;
        }

        .game-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .game-back-btn {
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

        .game-back-btn:hover {
            background: rgba(94, 179, 255, 0.1);
        }

        .game-header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
        }

        .header-hearts {
            display: flex;
            gap: 8px;
            font-size: 24px;
        }

        .sequence-box {
            background: #2A3038;
            border-radius: 16px;
            padding: 40px 30px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 30px;
            width: 100%;
            text-align: center;
        }

        .sequence-display {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: center;
        }

        .sequence-number {
            background: linear-gradient(135deg, #2A3038 0%, #1A1F24 100%);
            border: 2px solid rgba(94, 179, 255, 0.4);
            border-radius: 12px;
            padding: 12px 16px;
            color: #E8EAED;
            font-size: 16px;
            font-weight: 700;
            min-width: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sequence-question {
            background: linear-gradient(135deg, #00a859 0%, #008c4a 100%);
            border: 2px solid #00d166;
            border-radius: 12px;
            padding: 12px 16px;
            color: #E8EAED;
            font-size: 16px;
            font-weight: 700;
            min-width: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 12px rgba(0, 209, 102, 0.3);
        }

        .answer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .answer-btn {
            background: linear-gradient(135deg, #2A3038 0%, #1A1F24 100%);
            border: 2px solid rgba(94, 179, 255, 0.3);
            border-radius: 12px;
            padding: 20px;
            color: #E8EAED;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .answer-btn:hover {
            background: linear-gradient(135deg, #3a4a58 0%, #2a3a48 100%);
            border-color: rgba(94, 179, 255, 0.6);
            transform: translateY(-2px);
        }

        .answer-btn.correct {
            background: linear-gradient(135deg, #a0d468 0%, #7fb069 100%);
            border-color: #a0d468;
            color: #E8EAED;
        }

        .answer-btn.incorrect {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            border-color: #ff6b6b;
            color: #E8EAED;
        }

        .answer-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .round-counter {
            color: #E8EAED;
            font-size: 14px;
            text-align: center;
            margin-top: 15px;
        }

        /* Session Complete Modal */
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

        .modal-overlay.show {
            display: flex;
        }

        .modal-content {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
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

        /* Mobile Responsive - Tablets (768px and below) */
        @media (max-width: 768px) {
            body { padding: 10px; padding-top: 0; }
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-back-btn { top: 10px; left: 10px; font-size: 18px; padding: 8px; }
            .game-title { font-size: 24px; }
            .game-subtitle { font-size: 13px; }
            .game-info { gap: 10px; margin-bottom: 20px; }
            .game-info-card { padding: 12px; font-size: 13px; }
            .game-info-label { font-size: 10px; }
            .game-info-value { font-size: 20px; }
            .sequence-display { font-size: 36px; padding: 20px; }
            .options-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 15px; }
            .option-btn { padding: 12px; font-size: 14px; }
            .game-controls { gap: 10px; }
            .game-btn { padding: 12px 15px; font-size: 13px; max-width: 100%; }
            .modal-content { padding: 20px; }
            .modal-title { font-size: 24px; }
            .modal-stat-value { font-size: 28px; }
        }

        /* Mobile Responsive - Small phones (480px and below) */
        @media (max-width: 480px) {
            body { padding: 8px; padding-top: 0; }
            .game-container { max-width: 100%; padding: 10px; padding-top: 45px; }
            .game-back-btn { top: 8px; left: 8px; font-size: 16px; padding: 6px; }
            .game-header { margin-top: 0; margin-bottom: 20px; }
            .game-title { font-size: 20px; margin-bottom: 3px; }
            .game-subtitle { font-size: 11px; }
            .game-info { flex-direction: row; gap: 8px; margin-bottom: 15px; }
            .game-info-card { padding: 8px; }
            .game-info-label { font-size: 9px; margin-bottom: 4px; }
            .game-info-value { font-size: 16px; }
            .sequence-display { font-size: 24px; padding: 15px; margin-bottom: 15px; }
            .instruction { font-size: 12px; margin-bottom: 12px; }
            .options-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; padding: 10px; }
            .option-btn { padding: 10px; font-size: 12px; }
            .option-btn:disabled { opacity: 0.5; }
            .game-status { font-size: 12px; margin-bottom: 12px; }
            .game-controls { gap: 8px; flex-direction: column; }
            .game-btn { padding: 10px 12px; font-size: 12px; max-width: 100%; flex: 1; }
            .modal-overlay { padding: 10px; }
            .modal-content { padding: 15px; border-radius: 12px; }
            .modal-icon { font-size: 60px; margin-bottom: 15px; }
            .modal-title { font-size: 22px; margin-bottom: 20px; }
            .modal-stats { gap: 10px; margin-bottom: 30px; flex-wrap: wrap; }
            .modal-stat-label { font-size: 11px; }
            .modal-stat-value { font-size: 24px; }
            .modal-actions { gap: 10px; }
            .modal-btn { padding: 10px 12px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="goBack()">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title"># Logic Sequence</div>
            <div class="header-hearts" id="headerHearts">❤️❤️❤️</div>
        </div>

        <div class="sequence-box">
            <div class="sequence-display" id="sequenceDisplay"></div>
            <div class="answer-grid" id="answerGrid"></div>
            <div class="round-counter" id="roundCounter">Round 1/5</div>
        </div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon" id="modalIcon">✓</div>
            <h2 class="modal-title">Session Complete</h2>
            
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Final Score</div>
                    <div class="modal-stat-value" id="modalScore">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Correct</div>
                    <div class="modal-stat-value" id="modalCorrect">0</div>
                </div>
            </div>

            <div class="modal-actions">
                <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
                <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        let gameState = {
            round: 1,
            lives: 3,
            score: 0,
            correctAnswers: 0,
            canAnswer: true,
            usedSequences: []
        };

        const sequencePatterns = [
            { seq: [0, 5, 10, 15], answer: 20, options: [19, 20, 22, 25] },
            { seq: [2, 4, 6, 8], answer: 10, options: [9, 10, 12, 11] },
            { seq: [1, 2, 4, 8], answer: 16, options: [12, 14, 16, 18] },
            { seq: [5, 10, 15, 20], answer: 25, options: [24, 25, 26, 23] },
            { seq: [1, 1, 2, 3, 5], answer: 8, options: [6, 7, 8, 9] },
            { seq: [3, 6, 9, 12], answer: 15, options: [13, 14, 15, 16] },
            { seq: [2, 3, 5, 7], answer: 11, options: [9, 10, 11, 12] },
            { seq: [100, 90, 80, 70], answer: 60, options: [50, 55, 60, 65] },
            { seq: [1, 4, 9, 16], answer: 25, options: [20, 23, 25, 26] },
            { seq: [10, 20, 30, 40], answer: 50, options: [45, 50, 55, 60] },
            // New sequences
            { seq: [7, 14, 21, 28], answer: 35, options: [30, 33, 35, 42] },
            { seq: [2, 6, 18, 54], answer: 162, options: [108, 144, 162, 180] },
            { seq: [50, 40, 30, 20], answer: 10, options: [5, 8, 10, 15] },
            { seq: [1, 3, 6, 10], answer: 15, options: [12, 14, 15, 18] },
            { seq: [4, 8, 12, 16], answer: 20, options: [18, 20, 22, 24] },
            { seq: [5, 15, 45, 135], answer: 405, options: [200, 300, 405, 500] },
            { seq: [12, 11, 10, 9], answer: 8, options: [6, 7, 8, 9] },
            { seq: [1, 5, 25, 125], answer: 625, options: [500, 625, 750, 1000] },
            { seq: [3, 9, 27, 81], answer: 243, options: [200, 243, 300, 350] },
            { seq: [20, 18, 16, 14], answer: 12, options: [10, 12, 14, 16] },
            { seq: [11, 22, 33, 44], answer: 55, options: [50, 55, 60, 66] },
            { seq: [2, 8, 32, 128], answer: 512, options: [256, 512, 768, 1024] },
            { seq: [6, 12, 18, 24], answer: 30, options: [28, 30, 32, 36] },
            { seq: [0, 2, 6, 12], answer: 20, options: [18, 20, 22, 24] },
            { seq: [1, 10, 100, 1000], answer: 10000, options: [5000, 10000, 15000, 20000] }
        ];

        function getRandomSequence() {
            let availablePatterns = sequencePatterns.filter((_, idx) => !gameState.usedSequences.includes(idx));
            
            if (availablePatterns.length === 0) {
                gameState.usedSequences = [];
                availablePatterns = sequencePatterns;
            }

            const idx = Math.floor(Math.random() * availablePatterns.length);
            const patternIdx = sequencePatterns.indexOf(availablePatterns[idx]);
            gameState.usedSequences.push(patternIdx);
            
            return availablePatterns[idx];
        }

        function updateHearts() {
            const hearts = [];
            for (let i = 0; i < 3; i++) {
                hearts.push(i < gameState.lives ? '❤️' : '🖤');
            }
            document.getElementById('headerHearts').textContent = hearts.join('');
        }

        function displayProblem() {
            const problem = getRandomSequence();
            gameState.currentProblem = problem;

            const sequenceDisplay = document.getElementById('sequenceDisplay');
            let html = '';
            
            problem.seq.forEach(num => {
                html += `<div class="sequence-number">${num}</div>`;
            });
            html += '<div class="sequence-question">?</div>';
            
            sequenceDisplay.innerHTML = html;

            // Shuffle options
            const shuffledOptions = [...problem.options].sort(() => Math.random() - 0.5);

            const answerGrid = document.getElementById('answerGrid');
            answerGrid.innerHTML = shuffledOptions.map(option =>
                `<button class="answer-btn" onclick="checkAnswer(${option})">${option}</button>`
            ).join('');

            document.getElementById('roundCounter').textContent = `Round ${gameState.round}/15`;
            gameState.canAnswer = true;
        }

        function checkAnswer(selected) {
            if (!gameState.canAnswer) return;

            gameState.canAnswer = false;
            const buttons = document.querySelectorAll('.answer-btn');
            buttons.forEach(btn => btn.disabled = true);

            if (selected === gameState.currentProblem.answer) {
                gameState.correctAnswers++;
                gameState.score += 10;
                buttons.forEach(btn => {
                    if (parseInt(btn.textContent) === gameState.currentProblem.answer) {
                        btn.classList.add('correct');
                    }
                });
            } else {
                gameState.lives--;
                updateHearts();
                buttons.forEach(btn => {
                    if (parseInt(btn.textContent) === selected) {
                        btn.classList.add('incorrect');
                    }
                    if (parseInt(btn.textContent) === gameState.currentProblem.answer) {
                        btn.classList.add('correct');
                    }
                });
            }

            gameState.round++;

            setTimeout(() => {
                if (gameState.round > 15 || gameState.lives <= 0) {
                    endSession();
                } else {
                    displayProblem();
                }
            }, 1200);
        }

        function endSession() {
            const totalQuestions = gameState.round - 1; // rounds completed
            const roundsAnswered = totalQuestions > 0 ? totalQuestions : 1;
            const gameSession = {
                gameName: 'Logic Sequence',
                score: gameState.score,
                correctCount: gameState.correctAnswers,
                totalQuestions: roundsAnswered,
                accuracy: Math.round((gameState.correctAnswers / roundsAnswered) * 100)
            };

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}&correct_answers=${gameSession.correctCount}&total_questions=${gameSession.totalQuestions}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Score saved successfully');
                } else {
                    console.error('Failed to save score:', data.message);
                }
            })
            .catch(error => {
                console.error('Error saving score:', error);
            });

            // Store in localStorage for analysis page
            localStorage.setItem('lastGameSession', JSON.stringify(gameSession));
            
            document.getElementById('modalScore').textContent = gameState.score;
            document.getElementById('modalCorrect').textContent = gameState.correctAnswers;
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            gameState = {
                round: 1,
                lives: 3,
                score: 0,
                correctAnswers: 0,
                canAnswer: true,
                usedSequences: []
            };
            updateHearts();
            displayProblem();
        }

        function goBack() {
            window.history.back();
        }

        function viewAnalysis() {
            window.location.href = 'analysis.php';
        }

        window.addEventListener('load', () => {
            updateHearts();
            displayProblem();
        });
    </script>
</body>
</html>
