<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Reaction Master - BrainBoost</title>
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
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #1A1F24; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 20px; }
        .game-container { width: 100%; max-width: 900px; padding: 20px; display: flex; flex-direction: column; align-items: center; position: relative; background: #2A3038; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5); }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; justify-content: center; flex-wrap: wrap; }
        .stats span { font-weight: 600; }
        .timer { font-size: 18px; font-weight: 700; padding: 8px 14px; border-radius: 8px; background: rgba(77, 163, 255, 0.2); border: 2px solid rgba(77, 163, 255, 0.5); flex-basis: 100%; text-align: center; }
        .timer.warning { background: rgba(255, 152, 0, 0.2); border-color: rgba(255, 152, 0, 0.5); color: #ffb74d; }
        .timer.danger { background: rgba(255, 107, 107, 0.2); border-color: rgba(255, 107, 107, 0.5); color: #ff6b6b; }
        .game-area { width: 100%; height: 400px; background: linear-gradient(135deg, #1A1F24 0%, #2a3a48 100%); border: 3px solid rgba(94, 179, 255, 0.35); border-radius: 16px; position: relative; margin-bottom: 20px; overflow: hidden; cursor: crosshair; }
        .target { position: absolute; width: 50px; height: 50px; background: radial-gradient(circle at 30% 30%, #ff6b6b, #ee5a52); border: 3px solid #fff5f5; border-radius: 50%; cursor: pointer; transition: all 0.1s ease; display: flex; align-items: center; justify-content: center; font-weight: 700; color: white; font-size: 20px; box-shadow: 0 0 15px rgba(255, 107, 107, 0.5); }
        .target:hover { transform: scale(1.1); }
        .target.hit { animation: hitEffect 0.3s ease-out; }
        @keyframes hitEffect { 0% { transform: scale(1.2); opacity: 1; } 100% { transform: scale(0.5); opacity: 0; } }
        .instruction { color: #8A8E94; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .btn { border: none; border-radius: 10px; padding: 12px 24px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 12px rgba(77, 163, 255, 0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #2A3038; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
        .stats-detail { margin: 12px 0; color: #E8EAED; }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            body { padding: 10px; }
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-back-btn { top: 10px; left: 10px; font-size: 18px; padding: 8px; }
            .game-title { font-size: 24px; }
            .stats { font-size: 13px; }
            .timer { font-size: 14px; }
            .target { width: 35px; height: 35px; }
            .modal-content { width: min(90%, 300px); font-size: 13px; }
            .modal-content h2 { font-size: 20px; }
            .btn { padding: 10px 15px; font-size: 12px; }
        }

        @media (max-width: 480px) {
            body { padding: 8px; }
            .game-container { max-width: 100%; padding: 10px; padding-top: 40px; margin-top: 20px; }
            .game-back-btn { top: 8px; left: 8px; font-size: 16px; padding: 6px; }
            .game-title { font-size: 18px; }
            .game-header { margin-bottom: 15px; }
            .stats { font-size: 12px; gap: 8px; flex-wrap: wrap; }
            .timer { font-size: 12px; }
            .game-instruction { font-size: 12px; }
            .target { width: 30px; height: 30px; font-size: 16px; }
            .modal-overlay { padding: 10px; }
            .modal-content { width: min(95%, 280px); padding: 15px; border-radius: 12px; }
            .modal-content h2 { font-size: 18px; margin-bottom: 10px; }
            .stats-detail { margin: 8px 0; font-size: 11px; }
            .modal-actions { gap: 8px; }
            .btn { padding: 8px 12px; font-size: 11px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">⚡ Reaction Master</div>
            <div class="game-subtitle">Test Your Reflexes - Click the targets fast!</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="hits">Hits: 0</span>
            <span id="timer" class="timer">Time: 30s</span>
        </div>

        <div class="instruction" id="instruction">Click on the red targets as quickly as possible!</div>
        <div class="game-area" id="gameArea"></div>

        <button class="btn" id="restartBtn">Restart Game</button>
    </div>

    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Time's Up!</h2>
            <div class="stats-detail">Total Hits: <strong id="resultHits">0</strong></div>
            <div class="stats-detail">Final Score: <strong id="resultScore">0</strong></div>
            <div class="stats-detail">Accuracy: <strong id="resultAccuracy">0%</strong></div>
            <div class="modal-actions">
                <button class="btn" onclick="restartGame()">Play Again</button>
                <button class="btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        let score = 0;
        let hitCount = 0;
        let missCount = 0;
        let timeRemaining = 30;
        let gameActive = false;
        let timerInterval = null;
        const gameArea = document.getElementById('gameArea');
        let targetTimeout = null;

        function playHitSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(1200, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(800, audioContext.currentTime + 0.1);
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        }

        function createTarget() {
            if (!gameActive) return;

            // Remove existing target
            const existingTarget = gameArea.querySelector('.target');
            if (existingTarget) existingTarget.remove();

            const target = document.createElement('div');
            target.className = 'target';
            
            // Random position with margin
            const maxX = gameArea.clientWidth - 50;
            const maxY = gameArea.clientHeight - 50;
            const x = Math.random() * maxX;
            const y = Math.random() * maxY;
            
            target.style.left = x + 'px';
            target.style.top = y + 'px';
            target.textContent = '○';

            target.onclick = (e) => {
                e.stopPropagation();
                hitTarget();
            };

            gameArea.appendChild(target);

            // Auto-remove target after 800ms if not clicked
            targetTimeout = setTimeout(() => {
                if (target.parentNode) {
                    target.remove();
                    missCount++;
                    createTarget();
                }
            }, 800);
        }

        function hitTarget() {
            const target = gameArea.querySelector('.target');
            if (target) {
                hitCount++;
                score += 10;
                playHitSound();
                target.classList.add('hit');
                clearTimeout(targetTimeout);
                updateStats();
                setTimeout(createTarget, 150);
            }
        }

        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + score;
            document.getElementById('hits').textContent = 'Hits: ' + hitCount;
        }

        function startTimer() {
            timeRemaining = 30;
            gameActive = true;
            updateStats();
            createTarget();

            timerInterval = setInterval(() => {
                timeRemaining--;
                const timerEl = document.getElementById('timer');
                timerEl.textContent = 'Time: ' + timeRemaining + 's';
                
                if (timeRemaining <= 10) {
                    timerEl.classList.add('warning');
                }
                if (timeRemaining <= 5) {
                    timerEl.classList.remove('warning');
                    timerEl.classList.add('danger');
                }

                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    gameActive = false;
                    clearTimeout(targetTimeout);
                    completeGame();
                }
            }, 1000);
        }

        function completeGame() {
            const target = gameArea.querySelector('.target');
            if (target) target.remove();

            const accuracy = hitCount + missCount > 0 ? Math.round((hitCount / (hitCount + missCount)) * 100) : 0;

            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'Time\'s Up!';
            document.getElementById('resultHits').textContent = hitCount;
            document.getElementById('resultScore').textContent = score;
            document.getElementById('resultAccuracy').textContent = accuracy + '%';
            modal.classList.add('show');

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=Reaction Master&score=${score}&correct_answers=${hitCount}&total_questions=${hitCount + missCount}`
            })
            .catch(err => console.error('Save error:', err));
        }

        function restartGame() {
            document.getElementById('resultModal').classList.remove('show');
            score = 0;
            hitCount = 0;
            missCount = 0;
            gameActive = false;
            if (timerInterval) clearInterval(timerInterval);
            if (targetTimeout) clearTimeout(targetTimeout);
            const target = gameArea.querySelector('.target');
            if (target) target.remove();
            const timerEl = document.getElementById('timer');
            timerEl.classList.remove('warning', 'danger');
            timerEl.textContent = 'Time: 30s';
            startTimer();
        }

        document.getElementById('restartBtn').addEventListener('click', () => restartGame());

        // Start game on load
        startTimer();
    </script>
</body>
</html>
