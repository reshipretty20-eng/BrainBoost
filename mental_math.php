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
    <title>Mental Math - BrainBoost</title>
    <style>
                /* Enhanced mobile responsiveness */
                @media (max-width: 1024px) {
                    .game-container { padding: 10px; }
                }
                @media (max-width: 768px) {
                    .game-container { max-width: 98vw; padding: 8px; }
                    .game-title { font-size: 1.5rem; }
                }
                @media (max-width: 480px) {
                    .game-container { max-width: 100vw; padding: 4px; }
                    .game-title { font-size: 1.1rem; }
                    .game-back-btn { top: 6px; left: 6px; font-size: 16px; padding: 6px; }
                }
                img, svg { max-width: 100%; height: auto; }
                button, .game-back-btn { min-height: 44px; }
                html { font-size: 16px; }
                @media (max-width: 480px) { html { font-size: 15px; } }
                @media (max-width: 375px) { html { font-size: 14px; } }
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
            background: rgba(77, 163, 255, 0.1);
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

        .lives-display {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        .life-icon {
            font-size: 24px;
            color: #ff6b6b;
        }

        .life-icon.lost {
            color: #4a5568;
        }

        /* Intro card shown before starting game */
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

        .problem-box {
            background: linear-gradient(135deg, #2A3038 0%, #2A3038 100%);
            border-radius: 20px;
            padding: 35px 30px;
            border: 1px solid rgba(77, 163, 255, 0.2);
            margin-bottom: 25px;
            width: 100%;
            text-align: center;
            position: relative;
        }

        .problem-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
            padding-right: 80px; /* space for timer */
        }

        .problem-title {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
        }

        .problem-lives {
            display: flex;
            gap: 8px;
        }

        .problem-timer {
            color: #E8EAED;
            font-size: 16px;
            font-weight: 700;
            position: absolute;
            right: 15px;
            top: 8px; /* slightly lower to clear hearts */
        }
        .problem-text {
            color: #E8EAED;
            font-size: 56px;
            font-weight: 700;
            margin-bottom: 30px;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }

        .input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .input-group input {
            flex: 1;
            padding: 16px 20px;
            background: rgba(15, 20, 25, 0.8);
            border: 2px solid rgba(77, 163, 255, 0.2);
            border-radius: 12px;
            color: #E8EAED;
            font-size: 20px;
            transition: all 0.3s ease;
            text-align: center;
            font-weight: 600;
        }

        .input-group input:focus {
            outline: none;
            background: #2A3038;
            border-color: #5EB3FF;
            color: #E8EAED;
        }

        .input-group input::placeholder {
            color: #8A8E94;
        }

        .input-group button {
            display: none;
        }

        .game-status {
            color: #E8EAED;
            font-size: 14px;
            margin-bottom: 20px;
            height: 20px;
            min-height: 20px;
            text-align: center;
        }

        .game-status.success {
            color: #a0d468;
        }

        .game-status.error {
            color: #ff6b6b;
        }

        .timer {
            color: #E8EAED;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .game-controls {
            display: flex;
            gap: 12px;
            width: 100%;
            justify-content: center;
        }

        .game-btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            color: #E8EAED;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            max-width: 200px;
        }

        .game-btn.primary {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            box-shadow: 0 10px 25px rgba(77, 163, 255, 0.3);
        }

        .game-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .game-btn.warning {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #1A1F24;
            box-shadow: 0 10px 25px rgba(240, 196, 25, 0.3);
        }

        .game-btn.warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(240, 196, 25, 0.4);
        }

        .game-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #E8EAED;
        }

        .game-btn.secondary:hover {
            background: rgba(77, 163, 255, 0.1);
            border-color: rgba(77, 163, 255, 0.6);
        }

        .game-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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

        /* Mobile Responsive - Tablets (768px and below) */
        @media (max-width: 768px) {
            body {
                padding: 10px;
                padding-top: 0;
            }

            .game-container {
                max-width: 100%;
                padding: 15px;
                padding-top: 50px;
            }

            .game-back-btn {
                top: 10px;
                left: 10px;
                font-size: 18px;
                padding: 8px;
            }

            .game-title {
                font-size: 24px;
            }

            .game-subtitle {
                font-size: 13px;
            }

            .game-info {
                gap: 10px;
                margin-bottom: 20px;
            }

            .game-info-card {
                padding: 12px;
                font-size: 13px;
            }

            .game-info-label {
                font-size: 10px;
            }

            .game-info-value {
                font-size: 20px;
            }

            .problem-box {
                padding: 20px;
                margin-bottom: 20px;
                border-radius: 16px;
            }

            .problem-header {
                padding-right: 0;
                flex-direction: column;
                gap: 10px;
            }

            .problem-title {
                font-size: 18px;
            }

            .problem-timer {
                position: static;
                font-size: 14px;
                color: #5EB3FF;
            }

            .problem-text {
                font-size: 42px;
                margin-bottom: 20px;
                letter-spacing: 1px;
            }

            .input-group {
                flex-direction: column;
                gap: 8px;
            }

            .input-group input {
                padding: 12px 15px;
                font-size: 16px;
            }

            .game-controls {
                gap: 10px;
                flex-wrap: wrap;
            }

            .game-btn {
                padding: 12px 15px;
                font-size: 13px;
                max-width: 100%;
            }

            .intro-card {
                padding: 20px;
                margin-bottom: 20px;
            }

            .intro-card p {
                font-size: 12px;
            }

            .timer {
                font-size: 14px;
                margin-bottom: 12px;
            }
        }

        /* Mobile Responsive - Small phones (480px and below) */
        @media (max-width: 480px) {
            body {
                padding: 8px;
                padding-top: 0;
            }

            .game-container {
                max-width: 100%;
                padding: 10px;
                padding-top: 45px;
            }

            .game-back-btn {
                top: 8px;
                left: 8px;
                font-size: 16px;
                padding: 6px;
            }

            .game-header {
                margin-top: 0;
                margin-bottom: 20px;
            }

            .game-title {
                font-size: 20px;
                margin-bottom: 3px;
            }

            .game-subtitle {
                font-size: 11px;
            }

            .game-info {
                flex-direction: row;
                gap: 8px;
                margin-bottom: 15px;
            }

            .game-info-card {
                padding: 8px;
            }

            .game-info-label {
                font-size: 9px;
                margin-bottom: 4px;
            }

            .game-info-value {
                font-size: 16px;
            }

            .life-icon {
                font-size: 18px;
            }

            .problem-box {
                padding: 15px;
                margin-bottom: 15px;
                border-radius: 12px;
            }

            .problem-header {
                margin-bottom: 15px;
                flex-direction: column;
                gap: 8px;
                padding-right: 0;
            }

            .problem-title {
                font-size: 16px;
            }

            .problem-timer {
                font-size: 12px;
            }

            .problem-text {
                font-size: 32px;
                margin-bottom: 15px;
                letter-spacing: 0.5px;
            }

            .input-group {
                flex-direction: column;
                gap: 6px;
            }

            .input-group input {
                padding: 10px 12px;
                font-size: 14px;
                border-radius: 8px;
            }

            .game-status {
                font-size: 12px;
                margin-bottom: 12px;
            }

            .game-controls {
                gap: 8px;
                flex-direction: column;
            }

            .game-btn {
                padding: 10px 12px;
                font-size: 12px;
                max-width: 100%;
                flex: 1;
            }

            .intro-card {
                padding: 15px;
                margin-bottom: 15px;
            }

            .intro-card p {
                font-size: 11px;
                margin-bottom: 12px;
            }

            .intro-card .note {
                padding: 10px;
                font-size: 11px;
            }

            .timer {
                font-size: 12px;
                margin-bottom: 10px;
            }

            /* Modal responsive */
            .modal-content {
                padding: 30px 20px;
                border-radius: 16px;
            }

            .modal-icon {
                font-size: 60px;
                margin-bottom: 15px;
            }

            .modal-title {
                font-size: 22px;
                margin-bottom: 20px;
            }

            .modal-stats {
                gap: 10px;
                margin-bottom: 30px;
                flex-wrap: wrap;
            }

            .modal-stat-label {
                font-size: 11px;
            }

            .modal-stat-value {
                font-size: 24px;
            }

            .modal-actions {
                gap: 10px;
                flex-wrap: wrap;
            }

            .modal-btn {
                padding: 10px 12px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="goBack()">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">🧮 Mental Math</div>
            <div class="game-subtitle">Solve math problems quickly</div>
        </div>

        <!-- intro instruction card -->
        <div class="intro-card" id="introCard">
            <p>Solve as many math problems as you can!</p>
            <div class="note">
                <strong>3 Lives System</strong><br>
                You have 3 lives. Each wrong answer costs a life. When all lives are gone, the game ends.
            </div>
            <button class="game-btn warning" id="startBtn" onclick="startGame()">Start Game</button>
        </div>

        <div class="game-info" id="gameInfo" style="display:none;">
            <div class="game-info-card">
                <div class="game-info-label">Correct</div>
                <div class="game-info-value" id="correctCount">0</div>
            </div>
            <div class="game-info-card">
                <div class="game-info-label">Score</div>
                <div class="game-info-value" id="gameScore">0</div>
            </div>
            <div class="game-info-card">
                <div class="game-info-label">Level</div>
                <div class="game-info-value" id="gameLevel">1</div>
            </div>
        </div>

        <div class="game-status" id="gameStatus"></div>

        <div class="problem-box" id="problemBox" style="display:none;">
            <div class="problem-header">
                <div class="problem-title">🧮 Mental Math</div>
                <div class="problem-lives" id="livesDisplay">
                    <div class="life-icon" id="life1">❤️</div>
                    <div class="life-icon" id="life2">❤️</div>
                    <div class="life-icon" id="life3">❤️</div>
                </div>
                <div class="problem-timer" id="timer">30s</div>
            </div>
            <div class="problem-text" id="problemText">7 - 7 = ?</div>
            <div class="input-group">
                <input type="number" id="answerInput" placeholder="?" onkeypress="if(event.key==='Enter') submitAnswer()">
            </div>
        </div>

        <div class="game-controls" id="gameControls" style="display:none;">
            <button class="game-btn secondary" onclick="goBack()">Quit</button>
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
            score: 0,
            correctCount: 0,
            level: 1,
            gameActive: false,
            lives: 3,
            totalQuestions: 0,
            currentProblem: null,
            timeLeft: 30, // 30 seconds per round
            timerInterval: null
        };

        function generateProblem() {
            const operations = ['+', '-', '*'];
            const operation = operations[Math.floor(Math.random() * operations.length)];
            
            let a, b;
            if (gameState.level === 1) {
                a = Math.floor(Math.random() * 20) + 1;
                b = Math.floor(Math.random() * 20) + 1;
            } else if (gameState.level === 2) {
                a = Math.floor(Math.random() * 50) + 1;
                b = Math.floor(Math.random() * 50) + 1;
            } else {
                a = Math.floor(Math.random() * 100) + 1;
                b = Math.floor(Math.random() * 100) + 1;
            }

            // Avoid negative results for subtraction
            if (operation === '-' && a < b) {
                [a, b] = [b, a];
            }

            let answer;
            if (operation === '+') answer = a + b;
            else if (operation === '-') answer = a - b;
            else answer = a * b;

            return {
                text: `${a} ${operation} ${b} = ?`,
                answer: answer
            };
        }

        function displayProblem() {
            gameState.currentProblem = generateProblem();
            document.getElementById('problemText').textContent = gameState.currentProblem.text;
            document.getElementById('answerInput').value = '';
            document.getElementById('answerInput').focus();
            resetTimer();
        }

        function submitAnswer() {
            if (!gameState.gameActive) return;

            const answer = parseInt(document.getElementById('answerInput').value);
            gameState.totalQuestions++;

            if (answer === gameState.currentProblem.answer) {
                gameState.correctCount++;
                gameState.score += 10;
                updateStatus('✓ Correct!', 'success');
                gameState.level = Math.floor(gameState.correctCount / 3) + 1;
                resetTimer(); // Reset timer to 30s on correct answer
                updateStats();
                setTimeout(() => {
                    displayProblem();
                    updateStatus('');
                }, 500);
            } else {
                gameState.lives--;
                gameState.score = Math.max(0, gameState.score - 5);
                updateStatus('❌ Wrong answer', 'error');
                updateLivesDisplay();

                if (gameState.lives <= 0) {
                    clearInterval(gameState.timerInterval);
                    setTimeout(() => gameComplete(), 1000);
                    return;
                }
                updateStats();
                setTimeout(() => {
                    displayProblem();
                    updateStatus('');
                }, 500);
            }
        }

        function updateStats() {
            document.getElementById('correctCount').textContent = gameState.correctCount;
            document.getElementById('gameScore').textContent = gameState.score;
            document.getElementById('gameLevel').textContent = gameState.level;
        }

        function updateLivesDisplay() {
            for (let i = 1; i <= 3; i++) {
                const lifeIcon = document.getElementById(`life${i}`);
                if (i <= gameState.lives) {
                    lifeIcon.textContent = '❤️';
                } else {
                    lifeIcon.textContent = '🤍';
                }
            }
        }

        function updateStatus(text, type = 'normal') {
            const statusEl = document.getElementById('gameStatus');
            statusEl.textContent = text;
            statusEl.className = 'game-status';
            if (type === 'success') statusEl.classList.add('success');
            if (type === 'error') statusEl.classList.add('error');
        }

        function startGame() {
            // Hide intro and show game UI
            document.getElementById('introCard').style.display = 'none';
            document.getElementById('gameInfo').style.display = 'flex';
            document.getElementById('problemBox').style.display = 'block';
            document.getElementById('gameControls').style.display = 'flex';

            gameState.gameActive = true;
            gameState.correctCount = 0;
            gameState.score = 0;
            gameState.level = 1;
            gameState.lives = 3;
            gameState.totalQuestions = 0;

            updateStats();
            updateLivesDisplay();
            displayProblem();
            updateStatus('Solve the math problem!');
        }

        function startTimer() {
            clearInterval(gameState.timerInterval);
            gameState.timeLeft = 30;
            updateTimerDisplay();
            gameState.timerInterval = setInterval(() => {
                gameState.timeLeft--;
                updateTimerDisplay();
                if (gameState.timeLeft <= 0) {
                    clearInterval(gameState.timerInterval);
                    handleTimeOut();
                }
            }, 1000);
        }

        function resetTimer() {
            clearInterval(gameState.timerInterval);
            gameState.timeLeft = 30;
            updateTimerDisplay();
            gameState.timerInterval = setInterval(() => {
                gameState.timeLeft--;
                updateTimerDisplay();
                if (gameState.timeLeft <= 0) {
                    clearInterval(gameState.timerInterval);
                    handleTimeOut();
                }
            }, 1000);
        }

        function handleTimeOut() {
            if (!gameState.gameActive) return;
            gameState.lives--;
            gameState.totalQuestions++;
            updateLivesDisplay();
            updateStats();
            updateStatus('⏰ Time up! -1 life', 'error');
            if (gameState.lives <= 0) {
                setTimeout(() => gameComplete(), 1000);
                return;
            }
            setTimeout(() => {
                displayProblem();
                updateStatus('');
            }, 500);
        }

        function updateTimerDisplay() {
            const seconds = gameState.timeLeft;
            document.getElementById('timer').textContent = `${seconds}s`;
        }

        function gameComplete() {
            gameState.gameActive = false;
            updateStatus('Game Over! Out of lives.', 'error');
            
            // Calculate accuracy
            const accuracy = gameState.totalQuestions > 0 ? Math.round((gameState.correctCount / gameState.totalQuestions) * 100) : 0;
            
            // Store game session data
            const gameSession = {
                gameName: 'Mental Math',
                score: gameState.score,
                level: gameState.level,
                accuracy: accuracy,
                timestamp: Date.now(),
                correctCount: gameState.correctCount,
                totalQuestions: gameState.totalQuestions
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
            
            // Show session complete modal
            showSessionCompleteModal();
        }

        function showSessionCompleteModal() {
            document.getElementById('modalScore').textContent = gameState.score;
            document.getElementById('modalCorrect').textContent = gameState.correctCount;
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            clearInterval(gameState.timerInterval);
            // Reset UI back to intro state
            document.getElementById('introCard').style.display = 'block';
            document.getElementById('gameInfo').style.display = 'none';
            document.getElementById('problemBox').style.display = 'none';
            document.getElementById('gameControls').style.display = 'none';
        }

        function goBack() {
            clearInterval(gameState.timerInterval);
            window.history.back();
        }

        function viewAnalysis() {
            clearInterval(gameState.timerInterval);
            window.location.href = 'analysis.php';
        }

        window.addEventListener('load', () => {
            displayProblem();
        });
    </script>
</body>
</html>
