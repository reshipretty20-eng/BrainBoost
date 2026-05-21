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
    <title>Speed Match - BrainBoost</title>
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
            color: #8A8E94;
            font-size: 15px;
        }

        .game-info {
            display: flex;
            justify-content: space-between;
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
            color: #8A8E94;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .game-info-value {
            color: #5EB3FF;
            font-size: 24px;
            font-weight: 700;
        }

        .game-status {
            color: #8A8E94;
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

        /* header-right for timer and score display */
        .header-right {
            display: flex;
            gap: 15px;
            color: #E8EAED;
            font-size: 14px;
            align-items: center;
        }

        /* Intro card shown before starting sprint */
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
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #E8EAED;
        }

        .comparison-container {
            background: linear-gradient(135deg, #2A3038 0%, #1A1F24 100%);
            border-radius: 20px;
            padding: 40px 30px;
            border: 2px solid rgba(94, 179, 255, 0.3);
            margin-bottom: 30px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 30px;
            min-height: 250px;
        }

        .symbol-display {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 80px;
            flex: 1;
            min-height: 150px;
            color: #E8EAED;
        }

        .divider {
            width: 2px;
            height: 150px;
            background: rgba(77, 163, 255, 0.4);
        }

        .game-controls {
            display: flex;
            gap: 12px;
            width: 100%;
            justify-content: center;
        }

        .game-btn {
            flex: 1;
            padding: 16px 20px;
            border: none;
            border-radius: 12px;
            color: #1A1F24;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            max-width: 220px;
        }

        .game-btn.no-match {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.3);
        }

        .game-btn.no-match:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(255, 107, 107, 0.4);
        }

        .game-btn.match {
            background: linear-gradient(135deg, #a0d468 0%, #7fb069 100%);
            box-shadow: 0 10px 25px rgba(160, 212, 104, 0.3);
        }

        .game-btn.match:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(160, 212, 104, 0.4);
        }

        .streak-display {
            text-align: center;
            margin-top: 20px;
            font-size: 16px;
            color: #8A8E94;
            font-weight: 600;
        }

        .streak-number {
            color: #5EB3FF;
            font-size: 18px;
            font-weight: 700;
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
            border: 1px solid rgba(94, 179, 255, 0.2);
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
            color: #5EB3FF;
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
            color: #E8EAED;
            box-shadow: 0 10px 25px rgba(77, 163, 255, 0.3);
        }

        .modal-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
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
            .match-pair { gap: 12px; }
            .shape { width: 70px; height: 70px; font-size: 32px; }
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
            .instruction { font-size: 12px; margin-bottom: 12px; }
            .match-pair { gap: 8px; }
            .shape { width: 50px; height: 50px; font-size: 22px; }
            .shape.selected { transform: scale(1.1); }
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
            <div class="game-title">⚡ Speed Match</div>
            <div class="header-right">
                <div id="headerTime">Time 30s</div>
                <div id="headerScore">Score 0</div>
            </div>
        </div>

        <!-- intro instruction card -->
        <div class="intro-card" id="introCard">
            <p>Compare the two symbols. Do they match?</p>
            <div class="note">
                <strong>Beat the Clock</strong><br>
                You have 30 seconds to match as many pairs correctly as possible. Build your streak!
            </div>
            <button class="game-btn warning" id="startSprintBtn" onclick="startSprint()">Start Sprint</button>
        </div>

        <div class="game-status" id="gameStatus"></div>

        <div class="comparison-container" id="comparisonContainer" style="display:none;">
            <div class="symbol-display" id="symbol1">?</div>
            <div class="divider"></div>
            <div class="symbol-display" id="symbol2">?</div>
        </div>

        <div class="game-controls" id="gameControls" style="display:none;">
            <button class="game-btn no-match" onclick="answerNoMatch()">✕ NO MATCH</button>
            <button class="game-btn match" onclick="answerMatch()">✓ MATCH</button>
        </div>

        <div class="streak-display" id="streakDisplay" style="display:none;">STREAK: <span class="streak-number" id="streakNumber">0</span></div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon">✓</div>
            <h2 class="modal-title">Session Complete</h2>
            
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Final Score</div>
                    <div class="modal-stat-value" id="modalScore">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Matches</div>
                    <div class="modal-stat-value" id="modalMatches">0</div>
                </div>
            </div>

            <div class="modal-actions">
                <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
                <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        const symbols = ['▢', '●', '◆', '★', '❤', '♠'];

        let gameState = {
            score: 0,
            streak: 0,
            gameActive: false,
            timeRemaining: 30,
            timer: null,
            correctAnswers: 0,
            totalQuestions: 0,
            symbol1: null,
            symbol2: null,
            isMatch: false,
            currentPair: null
        };

        function getRandomSymbol() {
            return symbols[Math.floor(Math.random() * symbols.length)];
        }

        function generateNewPair() {
            // 50% chance to be a match, 50% to be different
            const isMatch = Math.random() > 0.5;
            gameState.symbol1 = getRandomSymbol();
            
            if (isMatch) {
                gameState.symbol2 = gameState.symbol1;
            } else {
                let symbol2;
                do {
                    symbol2 = getRandomSymbol();
                } while (symbol2 === gameState.symbol1);
                gameState.symbol2 = symbol2;
            }
            
            gameState.isMatch = isMatch;
            displayPair();
        }

        function displayPair() {
            document.getElementById('symbol1').textContent = gameState.symbol1;
            document.getElementById('symbol2').textContent = gameState.symbol2;
        }

        function answerMatch() {
            if (!gameState.gameActive) return;
            evaluateAnswer(true);
        }

        function answerNoMatch() {
            if (!gameState.gameActive) return;
            evaluateAnswer(false);
        }

        function evaluateAnswer(userAnswer) {
            gameState.totalQuestions++;
            let timeChange = 0;
            if (userAnswer === gameState.isMatch) {
                // Correct answer
                gameState.correctAnswers++;
                gameState.streak++;
                gameState.score += 10 + (gameState.streak * 5); // Bonus for streak
                updateStatus('✓ Correct!', 'success');
                timeChange = 1;
            } else {
                // Wrong answer
                gameState.streak = 0;
                updateStatus('✗ Wrong!', 'error');
                timeChange = -3;
            }
            // Adjust timer
            gameState.timeRemaining += timeChange;
            if (gameState.timeRemaining > 60) gameState.timeRemaining = 60; // Optional: cap max time
            if (gameState.timeRemaining < 0) gameState.timeRemaining = 0;
            updateHeaderTime();
            updateStats();
            // Show next pair after delay
            setTimeout(() => {
                if (gameState.gameActive) {
                    generateNewPair();
                    updateStatus('');
                }
            }, 500);
        }

        function updateStats() {
            updateHeaderScore();
            document.getElementById('streakNumber').textContent = gameState.streak;
        }

        function updateStatus(text, type = 'normal') {
            const statusEl = document.getElementById('gameStatus');
            statusEl.textContent = text;
            statusEl.className = 'game-status';
            if (type === 'success') statusEl.classList.add('success');
            if (type === 'error') statusEl.classList.add('error');
        }

        function updateHeaderTime() {
            document.getElementById('headerTime').textContent = `Time ${gameState.timeRemaining}s`;
        }

        function updateHeaderScore() {
            document.getElementById('headerScore').textContent = `Score ${gameState.score}`;
        }

        function startTimer() {
            gameState.timeRemaining = 30;
            updateHeaderTime();
            gameState.timer = setInterval(() => {
                gameState.timeRemaining--;
                updateHeaderTime();
                if (gameState.timeRemaining <= 0) {
                    clearInterval(gameState.timer);
                    gameComplete();
                }
            }, 1000);
        }

        function startSprint() {
            // hide intro and reveal game UI
            document.getElementById('introCard').style.display = 'none';
            document.getElementById('comparisonContainer').style.display = 'flex';
            document.getElementById('gameControls').style.display = 'flex';
            document.getElementById('streakDisplay').style.display = 'block';
            
            gameState.gameActive = true;
            gameState.score = 0;
            gameState.streak = 0;
            gameState.correctAnswers = 0;
            gameState.totalQuestions = 0;
            
            updateStats();
            updateStatus('Compare and decide!');
            generateNewPair();
            startTimer();
        }

        function gameComplete() {
            gameState.gameActive = false;
            clearInterval(gameState.timer);
            updateStatus('✓ Time Up!', 'success');
            
            // Calculate accuracy
            const accuracy = gameState.totalQuestions > 0 ? Math.round((gameState.correctAnswers / gameState.totalQuestions) * 100) : 0;
            
            // Store game session data
            const gameSession = {
                gameName: 'Speed Match',
                score: gameState.score,
                level: 1,
                accuracy: accuracy,
                timestamp: Date.now(),
                correctAnswers: gameState.correctAnswers,
                totalQuestions: gameState.totalQuestions,
                maxStreak: gameState.streak
            };

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}&correct_answers=${gameSession.correctAnswers}&total_questions=${gameSession.totalQuestions}`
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
            
            // allow restart via modal
            showSessionCompleteModal();
        }

        function showSessionCompleteModal() {
            document.getElementById('modalScore').textContent = gameState.score;
            document.getElementById('modalMatches').textContent = gameState.correctAnswers;
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            // reset UI back to intro state
            document.getElementById('introCard').style.display = 'block';
            document.getElementById('comparisonContainer').style.display = 'none';
            document.getElementById('gameControls').style.display = 'none';
            document.getElementById('streakDisplay').style.display = 'none';
            clearInterval(gameState.timer);
        }

        function goBack() {
            window.history.back();
        }

        function viewAnalysis() {
            window.location.href = 'analysis.php';
        }

        window.addEventListener('load', () => {
            updateHeaderScore();
            updateHeaderTime();
        });
    </script>
</body>
</html>
