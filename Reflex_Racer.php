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
    <title>Reflex Racer - BrainBoost</title>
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
        .game-back-btn:hover { background: rgba(77, 163, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; justify-content: center; flex-wrap: wrap; }
        .stats span { font-weight: 600; }
        .timer { font-size: 18px; font-weight: 700; padding: 8px 14px; border-radius: 8px; background: rgba(77, 163, 255, 0.2); border: 2px solid rgba(77, 163, 255, 0.5); flex-basis: 100%; text-align: center; }
        .timer.warning { background: rgba(255, 152, 0, 0.2); border-color: rgba(255, 152, 0, 0.5); color: #ffb74d; }
        .timer.danger { background: rgba(255, 107, 107, 0.2); border-color: rgba(255, 107, 107, 0.5); color: #ff6b6b; }
        .game-area { width: 100%; height: 500px; background: linear-gradient(180deg, #0a0e1a 0%, #1a1f2e 100%); border: 3px solid rgba(77, 163, 255, 0.35); border-radius: 16px; position: relative; margin-bottom: 20px; overflow: hidden; display: flex; }
        .lane { flex: 1; position: relative; border-right: 2px dashed rgba(77, 163, 255, 0.3); }
        .lane:last-child { border-right: none; }
        .lane-number { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); color: rgba(77, 163, 255, 0.5); font-weight: 700; font-size: 13px; z-index: 1; pointer-events: none; }
        .target { position: absolute; width: 40px; height: 40px; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); border: 2px solid #fff; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #000; font-weight: 700; box-shadow: 0 0 10px rgba(67, 233, 123, 0.6); transition: all 0.1s ease; }
        .target:hover { transform: scale(1.1); }
        .target.hit { animation: hitEffect 0.3s ease-out; }
        @keyframes hitEffect { 0% { transform: scale(1.2); opacity: 1; } 100% { transform: scale(0.3); opacity: 0; } }
        .danger-zone { position: absolute; bottom: 0; width: 100%; height: 50px; background: rgba(255, 107, 107, 0.1); border-top: 2px solid rgba(255, 107, 107, 0.3); }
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
            <div class="game-title">🏎️ Reflex Racer</div>
            <div class="game-subtitle">Navigate the tunnel - Click targets before they reach the bottom!</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="hits">Hits: 0</span>
            <span id="timer" class="timer">Time: 30s</span>
        </div>

        <div class="instruction" id="instruction">Click the targets as they move down the lanes!</div>
        <div class="game-area" id="gameArea">
            <div class="lane"><div class="lane-number">Lane 1</div></div>
            <div class="lane"><div class="lane-number">Lane 2</div></div>
            <div class="lane"><div class="lane-number">Lane 3</div></div>
            <div class="danger-zone"></div>
        </div>

        <button class="btn" id="restartBtn">Restart Game</button>
    </div>

    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Time's Up!</h2>
            <div class="stats-detail">Targets Destroyed: <strong id="resultHits">0</strong></div>
            <div class="stats-detail">Final Score: <strong id="resultScore">0</strong></div>
            <div class="stats-detail">Missed: <strong id="resultMissed">0</strong></div>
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
        let targetSpeed = 3;
        let spawnRate = 800;
        let spawnTimeout = null;
        const lanes = [0, 1, 2]; // Three lanes

        function playHitSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(1200, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(800, audioContext.currentTime + 0.15);
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.15);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.15);
        }

        function createAndAnimateTarget() {
            if (!gameActive) return;

            const target = document.createElement('div');
            target.className = 'target';
            target.textContent = '●';
            
            const lane = lanes[Math.floor(Math.random() * lanes.length)];
            const laneWidth = gameArea.clientWidth / 3;
            const laneX = lane * laneWidth + (laneWidth - 40) / 2;
            
            target.style.left = laneX + 'px';
            target.style.top = '-40px';

            let position = -40;
            const animationSpeed = targetSpeed + (Math.random() * 1);
            
            target.onclick = (e) => {
                e.stopPropagation();
                hitTarget(target);
            };

            const targetArea = gameArea.clientHeight - 50; // Above danger zone

            const animationInterval = setInterval(() => {
                position += animationSpeed;
                target.style.top = position + 'px';

                if (position > gameArea.clientHeight) {
                    clearInterval(animationInterval);
                    if (target.parentNode) {
                        target.remove();
                        missCount++;
                    }
                }
            }, 30);

            target.animationInterval = animationInterval;
            gameArea.appendChild(target);
        }

        function hitTarget(target) {
            if (!target.classList.contains('hit')) {
                target.classList.add('hit');
                const interval = target.animationInterval;
                if (interval) clearInterval(interval);
                
                hitCount++;
                score += 15;
                playHitSound();
                
                setTimeout(() => target.remove(), 300);
                updateStats();
            }
        }

        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + score;
            document.getElementById('hits').textContent = 'Hits: ' + hitCount;
        }

        function spawnTargets() {
            if (!gameActive) return;
            createAndAnimateTarget();
            spawnTimeout = setTimeout(spawnTargets, spawnRate);
        }

        function startTimer() {
            timeRemaining = 30;
            gameActive = true;
            targetSpeed = 3;
            spawnRate = 800;
            updateStats();
            spawnTargets();

            timerInterval = setInterval(() => {
                timeRemaining--;
                const timerEl = document.getElementById('timer');
                timerEl.textContent = 'Time: ' + timeRemaining + 's';
                
                // Increase difficulty over time
                if (timeRemaining % 10 === 0 && timeRemaining > 0) {
                    targetSpeed += 1;
                    spawnRate = Math.max(400, spawnRate - 100);
                    clearTimeout(spawnTimeout);
                    spawnTimeout = setTimeout(spawnTargets, spawnRate);
                }
                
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
                    clearTimeout(spawnTimeout);
                    completeGame();
                }
            }, 1000);
        }

        function completeGame() {
            // Remove all remaining targets
            const targets = gameArea.querySelectorAll('.target');
            targets.forEach(t => {
                if (t.animationInterval) clearInterval(t.animationInterval);
                t.remove();
            });

            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'Time\'s Up!';
            document.getElementById('resultHits').textContent = hitCount;
            document.getElementById('resultScore').textContent = score;
            document.getElementById('resultMissed').textContent = missCount;
            modal.classList.add('show');

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=Reflex Racer&score=${score}&correct_answers=${hitCount}&total_questions=${hitCount + missCount}`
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
            if (spawnTimeout) clearTimeout(spawnTimeout);
            
            const targets = gameArea.querySelectorAll('.target');
            targets.forEach(t => {
                if (t.animationInterval) clearInterval(t.animationInterval);
                t.remove();
            });
            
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
