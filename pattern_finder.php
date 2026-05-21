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
    <title>Pattern Finder - BrainBoost</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #0F1419; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 20px; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; display: flex; flex-direction: column; align-items: center; position: relative; background: #1A1F24; border-radius: 16px; box-shadow: 0 20px 60px rgba(30, 41, 59, 0.3); }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; }
        .stats span { font-weight: 600; }
        .sequence { display: flex; gap: 10px; margin-bottom: 22px; }
        .number-box { width: 50px; height: 50px; background: #23272f; color: #fff; font-size: 1.5rem; font-weight: 700; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .input-box { width: 50px; height: 50px; border-radius: 10px; border: 2px solid #5EB3FF; background: #181e29; color: #fff; font-size: 1.5rem; font-weight: 700; text-align: center; outline: none; }
        .message { color: #8A8E94; margin-bottom: 20px; min-height: 24px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #1A1F24; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }
        @media (max-width: 768px) {
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-title { font-size: 24px; }
            .stats { font-size: 13px; }
            .modal-content { width: min(90%, 300px); font-size: 13px; }
            .modal-content h2 { font-size: 20px; }
            .btn { padding: 10px 15px; font-size: 12px; }
        }
        @media (max-width: 480px) {
            .game-container { max-width: 100%; padding: 10px; padding-top: 40px; margin-top: 20px; }
            .game-title { font-size: 18px; }
            .stats { font-size: 12px; gap: 8px; flex-wrap: wrap; }
            .modal-content { width: min(95%, 280px); padding: 15px; border-radius: 12px; }
            .modal-content h2 { font-size: 18px; margin-bottom: 10px; }
            .modal-actions { gap: 8px; }
            .btn { padding: 8px 12px; font-size: 11px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">Pattern Finder</div>
            <div class="game-subtitle">Find the next number in the sequence.</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/10</span>
        </div>
        <div class="sequence" id="sequence"></div>
        <input class="input-box" id="answerInput" type="number" placeholder="?" autocomplete="off" />
        <div class="message" id="statusMessage"></div>
        <button class="btn" id="submitBtn">Submit</button>
    </div>
    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Session Complete!</h2>
            <p id="resultText"></p>
            <div class="modal-actions">
                <button class="btn" onclick="restartGame()">Play Again</button>
                <button class="btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            </div>
        </div>
    </div>
    <script>
        const patterns = [
            { seq: [2, 4, 6, 8], next: 10 },
            { seq: [5, 10, 15, 20], next: 25 },
            { seq: [1, 4, 9, 16], next: 25 },
            { seq: [3, 6, 12, 24], next: 48 },
            { seq: [7, 14, 21, 28], next: 35 },
            { seq: [2, 3, 5, 8], next: 13 },
            { seq: [10, 20, 40, 80], next: 160 },
            { seq: [1, 2, 4, 8], next: 16 },
            { seq: [9, 7, 5, 3], next: 1 },
            { seq: [11, 13, 17, 19], next: 23 }
        ];
        let currentRound = 1;
        let score = 0;
        let currentPattern = 0;
        function shuffle(array) {
            return array.sort(() => Math.random() - 0.5);
        }
        function startGame() {
            currentRound = 1;
            score = 0;
            currentPattern = 0;
            document.getElementById('score').textContent = 'Score: 0';
            document.getElementById('round').textContent = 'Round: 1/10';
            document.getElementById('statusMessage').textContent = '';
            document.getElementById('resultModal').classList.remove('show');
            shuffle(patterns);
            showPattern();
        }
        function showPattern() {
            const seqDiv = document.getElementById('sequence');
            seqDiv.innerHTML = '';
            patterns[currentPattern].seq.forEach(num => {
                const box = document.createElement('div');
                box.className = 'number-box';
                box.textContent = num;
                seqDiv.appendChild(box);
            });
            document.getElementById('answerInput').value = '';
        }
        function submitAnswer() {
            const input = document.getElementById('answerInput');
            const val = parseInt(input.value);
            if (isNaN(val)) {
                document.getElementById('statusMessage').textContent = 'Please enter a number.';
                return;
            }
            if (val === patterns[currentPattern].next) {
                score += 10;
                document.getElementById('statusMessage').textContent = 'Correct!';
            } else {
                document.getElementById('statusMessage').textContent = `Wrong! Correct answer: ${patterns[currentPattern].next}`;
            }
            document.getElementById('score').textContent = 'Score: ' + score;
            setTimeout(() => {
                nextRound();
            }, 1000);
        }
        function nextRound() {
            currentRound++;
            if (currentRound > 10) {
                endGame();
                return;
            }
            currentPattern++;
            document.getElementById('round').textContent = `Round: ${currentRound}/10`;
            document.getElementById('statusMessage').textContent = '';
            showPattern();
        }
        function endGame() {
            document.getElementById('resultText').textContent = `You scored ${score} out of 100.`;
            document.getElementById('resultModal').classList.add('show');
            // Save score and coach insight to server for analysis
            const coach = getCoachInsight(score);
            saveScore(score, coach.correctCount, coach.totalQuestions);
        }
        function restartGame() {
            startGame();
        }
        function saveScore(score, correctCount, totalQuestions) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'save_score.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send('game_name=' + encodeURIComponent('Pattern Finder') +
                '&score=' + encodeURIComponent(score) +
                '&correct_answers=' + encodeURIComponent(correctCount) +
                '&total_questions=' + encodeURIComponent(totalQuestions));
        }

        // Coach Insight logic for Pattern Finder
        function getCoachInsight(score) {
            // 10 rounds, 10 pts each
            const totalQuestions = 10;
            const correctCount = Math.round(score / 10);
            return { correctCount, totalQuestions };
        }
        document.getElementById('submitBtn').onclick = submitAnswer;
        document.getElementById('answerInput').addEventListener('keyup', function(e) {
            if (e.key === 'Enter') submitAnswer();
        });
        window.onload = startGame;
    </script>
</body>
</html>
