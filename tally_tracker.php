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
    <title>Tally Tracker - BrainBoost</title>
    <style>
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
        .game-area { width: 100%; height: 400px; background: linear-gradient(135deg, #1A1F24 0%, #2a3a48 100%); border: 3px solid rgba(94, 179, 255, 0.35); border-radius: 16px; position: relative; margin-bottom: 20px; overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .tally-group { display: flex; gap: 40px; }
        .tally-box { background: #23272e; border: 2px solid #5EB3FF; border-radius: 12px; padding: 30px 40px; display: flex; flex-direction: column; align-items: center; box-shadow: 0 4px 16px rgba(94,179,255,0.08); }
        .tally-count { font-size: 48px; color: #FFD700; font-weight: bold; margin-bottom: 18px; }
        .tally-btns { display: flex; gap: 16px; }
        .tally-btn { font-size: 28px; background: #5EB3FF; color: #1A1F24; border: none; border-radius: 8px; padding: 10px 22px; cursor: pointer; transition: background 0.2s; }
        .tally-btn:hover { background: #4A9FFF; }
        .instruction { color: #8A8E94; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .btn { border: none; border-radius: 10px; padding: 12px 24px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 12px rgba(77, 163, 255, 0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #2A3038; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
        .stats-detail { margin: 12px 0; color: #E8EAED; }
        @media (max-width: 768px) {
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-title { font-size: 24px; }
            .stats { font-size: 13px; }
            .tally-group { gap: 16px; }
            .tally-box { padding: 18px 12px; }
            .tally-count { font-size: 32px; }
        }
        @media (max-width: 480px) {
            .game-container { max-width: 100%; padding: 10px; padding-top: 40px; margin-top: 20px; }
            .game-title { font-size: 18px; }
            .stats { font-size: 12px; gap: 8px; flex-wrap: wrap; }
            .tally-group { gap: 8px; }
            .tally-box { padding: 10px 4px; }
            .tally-count { font-size: 22px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">📊 Tally Tracker</div>
            <div class="game-subtitle">Visual Counting - Track and Compare Tallies</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/5</span>
            <span id="timer" class="timer">Time: 10s</span>
        </div>
        <div class="instruction" id="instruction">Count as accurately as you can! Tap + to add, - to subtract. Try to match the target count.<br><span style="color:#FFD700;font-size:13px;">Clue: Target is between 5 and 25</span></div>
        <div class="game-area">
            <div class="tally-group">
                <div class="tally-box">
                    <div class="tally-count" id="tallyCount">0</div>
                    <div class="tally-btns">
                        <button class="tally-btn" onclick="changeTally(1)">+</button>
                        <button class="tally-btn" onclick="changeTally(-1)">-</button>
                    </div>
                </div>
                <div class="tally-box">
                    <div class="tally-count" id="targetCount">?</div>
                    <div style="color:#8A8E94;font-size:13px;">Target</div>
                </div>
            </div>
        </div>
        <button class="btn" id="startBtn" onclick="startGame()">Start Game</button>
    </div>
    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Time's Up!</h2>
            <div class="stats-detail">Your Count: <strong id="resultTally">0</strong></div>
            <div class="stats-detail">Target Count: <strong id="resultTarget">0</strong></div>
            <div class="stats-detail">Score: <strong id="resultScore">0</strong></div>
            <div class="modal-actions">
                <button class="btn" onclick="startGame()">Play Again</button>
                <button class="btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            </div>
        </div>
    </div>
    <script>
        let tally = 0;
        let target = 0;
        let score = 0;
        let totalScore = 0;
        let timeRemaining = 10;
        let timerInterval = null;
        let gameActive = false;
        let currentRound = 1;
        const maxRounds = 5;
        function randomTarget() {
            return Math.floor(Math.random() * 21) + 5; // 5 to 25
        }
        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + totalScore;
            document.getElementById('tallyCount').textContent = tally;
            document.getElementById('targetCount').textContent = gameActive ? '?' : target;
            document.getElementById('round').textContent = 'Round: ' + currentRound + '/' + maxRounds;
        }
        function changeTally(val) {
            if (!gameActive) return;
            tally += val;
            if (tally < 0) tally = 0;
            updateStats();
        }
        function startGame() {
            tally = 0;
            target = randomTarget();
            score = 0;
            totalScore = 0;
            currentRound = 1;
            timeRemaining = 10;
            gameActive = true;
            document.getElementById('startBtn').style.display = 'none';
            document.getElementById('resultModal').classList.remove('show');
            document.getElementById('targetCount').textContent = '?';
            updateStats();
            document.getElementById('timer').textContent = 'Time: ' + timeRemaining + 's';
            timerInterval = setInterval(() => {
                timeRemaining--;
                document.getElementById('timer').textContent = 'Time: ' + timeRemaining + 's';
                if (timeRemaining <= 0) {
                    endRound();
                }
            }, 1000);
        }

        function nextRound() {
            currentRound++;
            if (currentRound > maxRounds) {
                endGame();
                return;
            }
            tally = 0;
            target = randomTarget();
            timeRemaining = 10;
            document.getElementById('targetCount').textContent = '?';
            updateStats();
            document.getElementById('timer').textContent = 'Time: ' + timeRemaining + 's';
            timerInterval = setInterval(() => {
                timeRemaining--;
                document.getElementById('timer').textContent = 'Time: ' + timeRemaining + 's';
                if (timeRemaining <= 0) {
                    endRound();
                }
            }, 1000);
        }

        function endRound() {
            clearInterval(timerInterval);
            let diff = Math.abs(tally - target);
            score = Math.max(0, 100 - diff * 5);
            totalScore += score;
            document.getElementById('targetCount').textContent = target;
            updateStats();
            // Show a temporary modal or alert for the answer per round
            const roundModal = document.createElement('div');
            roundModal.style.position = 'fixed';
            roundModal.style.top = '0';
            roundModal.style.left = '0';
            roundModal.style.width = '100vw';
            roundModal.style.height = '100vh';
            roundModal.style.background = 'rgba(0,0,0,0.7)';
            roundModal.style.display = 'flex';
            roundModal.style.alignItems = 'center';
            roundModal.style.justifyContent = 'center';
            roundModal.style.zIndex = '2000';
            roundModal.innerHTML = `
                <div style="background:#2A3038;padding:32px 40px;border-radius:16px;border:2px solid #5EB3FF;text-align:center;color:#E8EAED;min-width:260px;">
                    <h2 style='margin-bottom:10px;'>Round ${currentRound} Result</h2>
                    <div style='margin-bottom:8px;'>Your Count: <strong style='color:#FFD700;'>${tally}</strong></div>
                    <div style='margin-bottom:8px;'>Target Count: <strong style='color:#FFD700;'>${target}</strong></div>
                    <div style='margin-bottom:8px;'>Score: <strong style='color:#5EB3FF;'>${score}</strong></div>
                    <button style='margin-top:14px;padding:8px 18px;border-radius:8px;border:none;background:#5EB3FF;color:#1A1F24;font-weight:600;font-size:15px;cursor:pointer;' id='nextRoundBtn'>Next Round</button>
                </div>
            `;
            document.body.appendChild(roundModal);
            document.getElementById('nextRoundBtn').onclick = function() {
                document.body.removeChild(roundModal);
                nextRound();
            };
        }
        function endGame() {
            clearInterval(timerInterval);
            gameActive = false;
            document.getElementById('targetCount').textContent = target;
            updateStats();
            document.getElementById('resultTally').textContent = tally;
            document.getElementById('resultTarget').textContent = target;
            document.getElementById('resultScore').textContent = totalScore;
            document.getElementById('resultModal').classList.add('show');
            // Save score to server (final score and last round's tally/target)
            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=Tally Tracker&score=${totalScore}&correct_answers=${tally}&total_questions=${target}`
            });
        }
    </script>
</body>
</html>
