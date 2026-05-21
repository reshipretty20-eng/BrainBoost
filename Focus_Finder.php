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
    <title>Focus Finder - BrainBoost</title>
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
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0F1419; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 20px; }
        .game-container { width: 100%; max-width: 900px; padding: 20px; display: flex; flex-direction: column; align-items: center; position: relative; background: #1A1F24; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; justify-content: center; flex-wrap: wrap; }
        .stats span { font-weight: 600; }
        .timer { font-size: 18px; font-weight: 700; padding: 8px 14px; border-radius: 8px; background: rgba(94, 179, 255, 0.15); border: 2px solid rgba(94, 179, 255, 0.4); flex-basis: 100%; text-align: center; color: #E8EAED; }
        .timer.warning { background: rgba(255, 152, 0, 0.2); border-color: rgba(255, 152, 0, 0.5); color: #ffb74d; }
        .timer.danger { background: rgba(255, 107, 107, 0.2); border-color: rgba(255, 107, 107, 0.5); color: #ff6b6b; }
        .game-area { width: 100%; height: 450px; background: #2A3038; border: 3px solid #3A4048; border-radius: 16px; position: relative; margin-bottom: 20px; overflow: hidden; cursor: default; }
        .object { position: absolute; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: white; border: 3px solid white; cursor: pointer; transition: all 0.05s linear; user-select: none; }
        .object.target { background: radial-gradient(circle at 30% 30%, #ffd700, #ffaa00); box-shadow: 0 0 20px rgba(255, 215, 0, 0.8); }
        .object.regular { background: radial-gradient(circle at 30% 30%, #5EB3FF, #4A9FFF); box-shadow: 0 0 10px rgba(94, 179, 255, 0.4); }
        .object.selected { background: radial-gradient(circle at 30% 30%, #43e97b, #38f9d7); box-shadow: 0 0 20px rgba(67, 233, 123, 0.8); transform: scale(1.15); }
        .object.correct { animation: correctHit 0.4s ease-out; background: radial-gradient(circle at 30% 30%, #43e97b, #38f9d7); }
        .object.incorrect { animation: incorrectHit 0.4s ease-out; background: radial-gradient(circle at 30% 30%, #ff6b6b, #ee5a52); }
        @keyframes correctHit { 0% { transform: scale(1.2); opacity: 1; } 100% { transform: scale(0.5); opacity: 0; } }
        @keyframes incorrectHit { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }
        .instruction { color: #E8EAED; margin-bottom: 20px; font-size: 15px; text-align: center; min-height: 20px; }
        .btn { border: none; border-radius: 10px; padding: 12px 24px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #0F1419; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 12px rgba(94, 179, 255, 0.3); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #1A1F24; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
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
            .focus-grid { grid-template-columns: repeat(4, 1fr); gap: 12px; padding: 15px; }
            .focus-item { width: 70px; height: 70px; font-size: 28px; }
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
            .focus-grid { grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 10px; }
            .focus-item { width: 50px; height: 50px; font-size: 20px; }
            .focus-item.target { width: 60px; height: 60px; font-size: 24px; }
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
            <div class="game-title">🔍 Focus Finder</div>
            <div class="game-subtitle">Multi-Object Tracking - 10 Challenging Rounds</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="correct">Correct: 0</span>
            <span id="timer" class="timer">Round: 1/10</span>
        </div>

        <div class="instruction" id="instruction">Memorizing targets...</div>
        <div class="game-area" id="gameArea"></div>

        <button class="btn" id="restartBtn">Restart Game</button>
    </div>

    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Game Over!</h2>
            <div class="stats-detail">Correct Identifications: <strong id="resultCorrect">0</strong></div>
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
        let correctCount = 0;
        let currentRound = 1;
        const totalRounds = 10;
        const gameArea = document.getElementById('gameArea');
        
        // Difficulty progression: Round -> [objectCount, targetCount]
        const roundConfig = {
            1: { objects: 6, targets: 2 },
            2: { objects: 7, targets: 2 },
            3: { objects: 8, targets: 3 },
            4: { objects: 9, targets: 3 },
            5: { objects: 10, targets: 3 },
            6: { objects: 11, targets: 4 },
            7: { objects: 12, targets: 4 },
            8: { objects: 13, targets: 5 },
            9: { objects: 14, targets: 5 },
            10: { objects: 15, targets: 5 }
        };
        
        let objects = [];
        let targetIndices = [];
        let selectedIndices = [];
        let gamePhase = 'memorize';
        let canClick = false;
        let objectCount = 6;
        let targetCount = 2;

        // Object class
        class MovingObject {
            constructor(index) {
                this.index = index;
                this.x = Math.random() * (gameArea.clientWidth - 50);
                this.y = Math.random() * (gameArea.clientHeight - 50);
                this.vx = (Math.random() - 0.5) * 4;
                this.vy = (Math.random() - 0.5) * 4;
                this.isTarget = targetIndices.includes(index);
                this.element = null;
            }

            createElement() {
                const div = document.createElement('div');
                div.className = 'object ' + (this.isTarget && gamePhase === 'memorize' ? 'target' : 'regular');
                div.style.left = this.x + 'px';
                div.style.top = this.y + 'px';
                div.onclick = (e) => {
                    e.stopPropagation();
                    if (gamePhase === 'selection' && canClick) {
                        selectObject(this);
                    }
                };
                this.element = div;
                return div;
            }

            update() {
                // Bounce off walls
                if (this.x <= 0 || this.x >= gameArea.clientWidth - 50) {
                    this.vx *= -1;
                    this.x = Math.max(0, Math.min(gameArea.clientWidth - 50, this.x));
                }
                if (this.y <= 0 || this.y >= gameArea.clientHeight - 50) {
                    this.vy *= -1;
                    this.y = Math.max(0, Math.min(gameArea.clientHeight - 50, this.y));
                }
                this.x += this.vx;
                this.y += this.vy;
            }

            render() {
                if (this.element) {
                    this.element.style.left = this.x + 'px';
                    this.element.style.top = this.y + 'px';
                }
            }
        }

        function playCorrectSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(1000, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(1200, audioContext.currentTime + 0.1);
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        }

        function playWrongSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(400, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(300, audioContext.currentTime + 0.2);
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.2);
        }

        function initializeRound() {
            // Get round config
            const config = roundConfig[currentRound];
            objectCount = config.objects;
            targetCount = config.targets;

            gameArea.innerHTML = '';
            objects = [];
            selectedIndices = [];
            targetIndices = [];
            gamePhase = 'memorize';
            canClick = false;

            // Select random target indices
            while (targetIndices.length < targetCount) {
                const idx = Math.floor(Math.random() * objectCount);
                if (!targetIndices.includes(idx)) {
                    targetIndices.push(idx);
                }
            }

            // Create objects
            for (let i = 0; i < objectCount; i++) {
                const obj = new MovingObject(i);
                const elem = obj.createElement();
                gameArea.appendChild(elem);
                objects.push(obj);
            }

            startMemoizePhase();
        }

        function startMemoizePhase() {
            gamePhase = 'memorize';
            document.getElementById('instruction').textContent = `Round ${currentRound}/${totalRounds} - Memorize the ${targetCount} golden targets! They will start moving in 3 seconds...`;
            
            setTimeout(() => {
                startTrackingPhase();
            }, 3000);
        }

        function startTrackingPhase() {
            gamePhase = 'tracking';
            document.getElementById('instruction').textContent = 'Watch carefully as they move!';
            
            objects.forEach(obj => {
                if (obj.element) {
                    obj.element.classList.remove('target');
                    obj.element.classList.add('regular');
                }
            });

            let trackingDuration = 0;
            const trackingInterval = setInterval(() => {
                objects.forEach(obj => obj.update());
                objects.forEach(obj => obj.render());
                trackingDuration += 16;

                if (trackingDuration >= 8000) {
                    clearInterval(trackingInterval);
                    startSelectionPhase();
                }
            }, 16);
        }

        function startSelectionPhase() {
            gamePhase = 'selection';
            canClick = true;
            document.getElementById('instruction').textContent = `Click the ${targetCount} golden targets you memorized!`;
            
            objects.forEach(obj => {
                obj.vx = 0;
                obj.vy = 0;
            });

            // Auto-complete when all targets are selected
            const checkInterval = setInterval(() => {
                if (gamePhase === 'selection' && selectedIndices.length === targetCount) {
                    clearInterval(checkInterval);
                    completeRound();
                }
            }, 100);
        }

        function selectObject(obj) {
            if (selectedIndices.includes(obj.index)) {
                selectedIndices = selectedIndices.filter(i => i !== obj.index);
                obj.element.classList.remove('selected');
            } else {
                if (selectedIndices.length < targetCount) {
                    selectedIndices.push(obj.index);
                    obj.element.classList.add('selected');
                }
            }
        }

        function completeRound() {
            let roundCorrect = 0;
            objects.forEach(obj => {
                if (selectedIndices.includes(obj.index)) {
                    if (obj.isTarget) {
                        roundCorrect++;
                        score += (currentRound * 10);
                        obj.element.classList.remove('selected');
                        obj.element.classList.add('correct');
                        playCorrectSound();
                    } else {
                        score = Math.max(0, score - 5);
                        obj.element.classList.remove('selected');
                        obj.element.classList.add('incorrect');
                        playWrongSound();
                    }
                }
            });

            targetIndices.forEach(idx => {
                if (!selectedIndices.includes(idx)) {
                    objects[idx].element.classList.add('incorrect');
                    playWrongSound();
                }
            });

            correctCount += roundCorrect;
            updateStats();

            canClick = false;
            selectedIndices = [];
            
            setTimeout(() => {
                if (currentRound < totalRounds) {
                    currentRound++;
                    initializeRound();
                } else {
                    endGame();
                }
            }, 1500);
        }

        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + score;
            document.getElementById('correct').textContent = 'Correct: ' + correctCount;
            document.getElementById('timer').textContent = `Round: ${currentRound}/${totalRounds}`;
        }

        function endGame() {
            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'All Rounds Complete!';
            document.getElementById('resultCorrect').textContent = correctCount;
            document.getElementById('resultScore').textContent = score;
            const totalTargets = 2 + 2 + 3 + 3 + 3 + 4 + 4 + 5 + 5 + 5;
            const accuracy = correctCount > 0 ? Math.round((correctCount / totalTargets) * 100) : 0;
            document.getElementById('resultAccuracy').textContent = accuracy + '%';
            modal.classList.add('show');

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=Focus Finder&score=${score}&correct_answers=${correctCount}&total_questions=${totalTargets}`
            })
            .catch(err => console.error('Save error:', err));
        }

        function restartGame() {
            document.getElementById('resultModal').classList.remove('show');
            score = 0;
            correctCount = 0;
            currentRound = 1;
            gameArea.innerHTML = '';
            document.getElementById('timer').textContent = 'Round: 1/10';
            updateStats();
            initializeRound();
        }

        document.getElementById('restartBtn').addEventListener('click', () => {
            restartGame();
        });

        // Start game on load
        updateStats();
        initializeRound();
    </script>
</body>
</html>
