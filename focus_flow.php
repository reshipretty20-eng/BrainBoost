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
    <title>Focus Flow - BrainBoost</title>
    <style>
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
            background: rgba(94, 179, 255, 0.1);
        }

        .game-header {
            margin-top: 20px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            position: relative;
        }

        .title-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .game-icon {
            font-size: 24px;
        }

        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
        }

        /* subtitle removed */

        .header-hearts {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 20px;
            padding: 5px 12px;
            color: #E8EAED;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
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
            background: linear-gradient(135deg, #1A1F24 0%, #1A1F24 100%);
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

        /* intro-card no longer used, kept for reference */
        .intro-card {
            display: none;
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
        }}

        .round-display {
            color: #FFFFFF;
            font-size: 16px;
            font-weight: 600;
            margin-top: 10px;
        }

        .play-area {
            background: #394055; /* dark circle background */
            border-radius: 50%;
            width: 80vw;
            max-width: 400px;
            height: 80vw;
            max-height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            margin: 20px 0;
            box-shadow: 0 0 20px rgba(0,0,0,0.5);
        }

        .time-display {
            color: #E8EAED;
            font-size: 32px;
            font-weight: 700;
            z-index: 1;
        }


        @keyframes pulse {
            0% {
                transform: scale(0.8);
                opacity: 0.5;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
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
            color: #E8EAED;
        }

        .game-status.error {
            color: #E8EAED;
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
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);
        }

        .game-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(94, 179, 255, 0.4);
        }

        .game-btn.secondary {
            background: transparent;
            border: 2px solid rgba(94, 179, 255, 0.3);
            color: #E8EAED;
        }

        .game-btn.secondary:hover {
            background: rgba(94, 179, 255, 0.1);
            border-color: rgba(94, 179, 255, 0.6);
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
            background: rgba(94, 179, 255, 0.1);
            border: 1px solid rgba(94, 179, 255, 0.3);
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
            border: 2px solid rgba(94, 179, 255, 0.3);
            color: #E8EAED;
        }

        .modal-btn.secondary:hover {
            background: rgba(94, 179, 255, 0.1);
            border-color: rgba(94, 179, 255, 0.6);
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
            .timer { font-size: 14px; margin-bottom: 12px; }
            .game-controls { gap: 10px; flex-wrap: wrap; }
            .game-btn { padding: 12px 15px; font-size: 13px; max-width: 100%; }
            .modal-content { padding: 30px 20px; }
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
            .timer { font-size: 12px; margin-bottom: 10px; }
            .game-controls { gap: 8px; flex-direction: column; }
            .game-btn { padding: 10px 12px; font-size: 12px; max-width: 100%; flex: 1; }
            .modal-content { padding: 20px 15px; border-radius: 16px; }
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
            <div class="title-wrapper">
                <span class="game-icon">🎯</span>
                <span class="game-title">Focus Flow</span>
            </div>
            <div class="header-hearts" id="headerHearts">❤️❤️❤️</div>
        </div>

        <!-- intro instructions -->
        <!-- simplified UI: only round/heart header and central circle with time -->
        <div class="round-display" id="roundDisplay">Round 1/5 - Wait for green, then click!</div>

        <div class="play-area">
            <div class="time-display" id="timeDisplay">0ms</div>
        </div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon">✓</div>
            <h2 class="modal-title">Session Complete</h2>
            
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Targets Hit</div>
                    <div class="modal-stat-value" id="modalTargets">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Avg Reaction</div>
                    <div class="modal-stat-value" id="modalAvgTime">0ms</div>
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
            gameActive: false,
            phase: 'idle', // 'wait' or 'click'
            round: 0,
            roundsTotal: 5,
            lives: 3,
            reactionTimes: [],
            clickTime: 0,
            playerScore: 0
        };

        const playArea = document.querySelector('.play-area');
        const targetBox = document.getElementById('targetBox');

        // not used in simplified design
        function getRandomPosition() {
            return {x:0,y:0};
        }

        // showTarget not used in simplified circle design
        function showTarget() {
            // noop
        }

        function hideTarget() {
            // noop
        }

        function onPlayAreaClick(e) {
            if (!gameState.gameActive) return;

            if (gameState.phase === 'wait') {
                // clicked too early
                gameState.lives--;
                updateHearts();
                document.getElementById('timeDisplay').textContent = 'Too soon! Wait for green.';
                if (gameState.lives <= 0) {
                    endSession();
                    return;
                }
                // prepare next round after brief delay
                gameState.phase = 'idle';
                setTimeout(nextRound, 1500);
            } else if (gameState.phase === 'click') {
                const reactionTime = Date.now() - gameState.clickTime;
                gameState.reactionTimes.push(reactionTime);
                gameState.playerScore++;
                document.getElementById('timeDisplay').textContent = reactionTime + 'ms';
                gameState.phase = 'idle';
                setTimeout(nextRound, 800);
            }
        }

        function updateHearts() {
            const hearts = [];
            for (let i = 0; i < 3; i++) {
                hearts.push(i < gameState.lives ? '❤️' : '🖤');
            }
            document.getElementById('headerHearts').textContent = hearts.join('');
        }

        // status bar no longer used
        // removed status bar functions
        function updateStatus(text, type = 'normal') {
            // no-op
        }

        // timer not used in round-based version
        function startTimer() {
            // kept for compatibility
        }

        function showCircle(text, bgColor) {
            const area = document.querySelector('.play-area');
            area.style.background = bgColor;
            document.getElementById('timeDisplay').textContent = text;
        }

        function nextRound() {
            if (gameState.round >= gameState.roundsTotal || gameState.lives <= 0) {
                endSession();
                return;
            }
            gameState.round++;
            document.getElementById('roundDisplay').textContent = `Round ${gameState.round}/5 - Wait for green, then click!`;
            gameState.phase = 'wait';
            showCircle('WAIT...', '#8b0000');
            const delay = 1000 + Math.random() * 2000;
            setTimeout(transitionToClick, delay);
        }

        function transitionToClick() {
            if (gameState.phase !== 'wait') return;
            gameState.phase = 'click';
            gameState.clickTime = Date.now();
            showCircle('CLICK NOW!', '#00a859');
        }

        function startGame() {
            // reset for new play session
            gameState.gameActive = true;
            gameState.round = 0;
            gameState.lives = 3;
            gameState.reactionTimes = [];
            gameState.playerScore = 0;
            updateHearts();
            nextRound();
        }

        function endSession() {
            gameState.gameActive = false;
            // calculate average time
            const avgReactionTime = gameState.reactionTimes.length > 0 ? Math.round(gameState.reactionTimes.reduce((a, b) => a + b, 0) / gameState.reactionTimes.length) : 0;
            const gameSession = {
                gameName: 'Focus Flow',
                score: gameState.playerScore,
                accuracy: gameState.round > 0 ? Math.round((gameState.playerScore / gameState.round) * 100) : 0,
                timestamp: Date.now(),
                targetsHit: gameState.playerScore,
                avgReactionTime: avgReactionTime,
                correctAnswers: gameState.playerScore,
                totalQuestions: gameState.round
            };

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}&correct_answers=${gameSession.correctAnswers}&total_questions=${gameSession.totalQuestions}&avg_reaction_time=${gameSession.avgReactionTime}`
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
            showSessionCompleteModal();
        }

        function showSessionCompleteModal() {
            document.getElementById('modalTargets').textContent = gameState.playerScore;
            
            if (gameState.reactionTimes.length > 0) {
                const avgTime = Math.round(gameState.reactionTimes.reduce((a, b) => a + b, 0) / gameState.reactionTimes.length);
                document.getElementById('modalAvgTime').textContent = avgTime + 'ms';
            }
            
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            // start a fresh session
            startGame();
        }

        function goBack() {
            clearInterval(gameState.timerInterval);
            window.history.back();
        }

        function viewAnalysis() {
            clearInterval(gameState.timerInterval);
            const avgTime = gameState.reactionTimes.length > 0 ? Math.round(gameState.reactionTimes.reduce((a, b) => a + b, 0) / gameState.reactionTimes.length) : 0;
            window.location.href = 'analysis.php?ffavg=' + avgTime;
        }

        document.querySelector('.play-area').addEventListener('click', onPlayAreaClick);

        window.addEventListener('load', () => {
            // start session immediately
            startGame();
        });
    </script>
</body>
</html>
