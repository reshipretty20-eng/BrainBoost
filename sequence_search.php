<?php
// Sequence Search Game
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sequence Search</title>
    <style>
        body {
            background: #181e29;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .back-btn {
            position: absolute;
            top: 30px;
            left: 40px;
            color: #5EB3FF;
            font-size: 22px;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
            z-index: 10;
        }
        .back-btn:hover {
            color: #7BC4FF;
            text-decoration: underline;
        }
        .game-container {
            background: #232b3b;
            border-radius: 20px;
            box-shadow: 0 0 20px #000a;
            padding: 30px 40px;
            min-width: 350px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .timer, .score, .next-number {
            background: #1a202c;
            border-radius: 20px;
            padding: 8px 18px;
            font-size: 1.2em;
            margin: 0 5px;
            display: flex;
            align-items: center;
        }
        .play-area {
            background: #181e29;
            border-radius: 16px;
            width: 350px;
            height: 400px;
            position: relative;
            margin: 0 auto;
            overflow: hidden;
        }
        .number {
            position: absolute;
            width: 48px;
            height: 48px;
            background: #232b3b;
            border: 2px solid #3eea6a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3em;
            color: #fff;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s;
            box-shadow: 0 0 8px #3eea6a44;
        }
        .number.active {
            background: #3eea6a;
            color: #181e29;
            box-shadow: 0 0 16px #3eea6a;
        }
        .number.found {
            background: #444c5e;
            color: #aaa;
            border-color: #444c5e;
            pointer-events: none;
        }
        .game-over {
            text-align: center;
            margin-top: 20px;
        }
        .restart-btn {
            background: #3eea6a;
            color: #181e29;
            border: none;
            border-radius: 12px;
            padding: 10px 24px;
            font-size: 1em;
            margin-top: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .restart-btn:hover {
            background: #2ec95c;
        }
    </style>
</head>
<body>
    <div class="game-container">
        <a href="index.php" class="back-btn">&larr; Back</a>
        <div class="header">
            <div class="timer" id="timer">⏲ 30.0s</div>
            <div class="next-number" id="next-number">Next: 1</div>
            <div class="score" id="score">Score: 0</div>
        </div>
        <div id="start-screen" style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:300px;">
            <h2 style="margin-bottom:20px;">Sequence Search</h2>
            <button id="startBtn" style="background:#5EB3FF;color:#181e29;font-size:1.2em;padding:12px 36px;border:none;border-radius:10px;cursor:pointer;box-shadow:0 2px 8px #0002;">Start</button>
        </div>
        <div class="play-area" id="play-area" style="display:none;"></div>
        <div class="game-over" id="game-over" style="display:none;"></div>
    </div>
    <script>
        const TOTAL_NUMBERS = 12;
        const GAME_TIME_LIMIT = 30; // seconds
        const playArea = document.getElementById('play-area');
        const timerEl = document.getElementById('timer');
        const nextNumberEl = document.getElementById('next-number');
        const scoreEl = document.getElementById('score');
        const gameOverEl = document.getElementById('game-over');
        let numbers = [];
        let next = 1;
        let startTime = null;
        let timerInterval = null;
        let score = 0;
        let timeLeft = GAME_TIME_LIMIT;
        let timeUp = false;
        function randomPos() {
            const pad = 10;
            const w = playArea.clientWidth - 48 - pad;
            const h = playArea.clientHeight - 48 - pad;
            return [
                Math.floor(Math.random() * w) + pad,
                Math.floor(Math.random() * h) + pad
            ];
        }
        function shuffle(arr) {
            for (let i = arr.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [arr[i], arr[j]] = [arr[j], arr[i]];
            }
        }
        function startGame() {
            document.getElementById('start-screen').style.display = 'none';
            playArea.style.display = 'block';
            playArea.innerHTML = '';
            numbers = [];
            next = 1;
            score = 0;
            timeLeft = GAME_TIME_LIMIT;
            timeUp = false;
            startTime = Date.now();
            gameOverEl.style.display = 'none';
            nextNumberEl.textContent = 'Next: 1';
            scoreEl.textContent = 'Score: 0';
            // Place numbers randomly
            let positions = [];
            for (let i = 1; i <= TOTAL_NUMBERS; i++) {
                let tries = 0, pos;
                do {
                    pos = randomPos();
                    tries++;
                } while (positions.some(([x, y]) => Math.abs(x - pos[0]) < 54 && Math.abs(y - pos[1]) < 54) && tries < 50);
                positions.push(pos);
                const div = document.createElement('div');
                div.className = 'number' + (i === 1 ? ' active' : '');
                div.textContent = i;
                div.style.left = pos[0] + 'px';
                div.style.top = pos[1] + 'px';
                div.dataset.num = i;
                div.addEventListener('click', onNumberClick);
                playArea.appendChild(div);
                numbers.push(div);
            }
            timerEl.textContent = `⏲ ${GAME_TIME_LIMIT}s`;
            if (timerInterval) clearInterval(timerInterval);
            timerInterval = setInterval(updateTimer, 100);
        }
        function updateTimer() {
            if (!startTime) return;
            const elapsed = (Date.now() - startTime) / 1000;
            timeLeft = Math.max(0, GAME_TIME_LIMIT - elapsed);
            timerEl.textContent = `⏲ ${timeLeft.toFixed(1)}s`;
            if (timeLeft <= 0 && !timeUp) {
                timeUp = true;
                endGame(true);
            }
        }
        function onNumberClick(e) {
            if (timeUp) return;
            const num = parseInt(e.target.dataset.num);
            if (num === next) {
                e.target.classList.remove('active');
                e.target.classList.add('found');
                score += 10;
                scoreEl.textContent = 'Score: ' + score;
                if (next < TOTAL_NUMBERS) {
                    numbers[next].classList.add('active');
                    next++;
                    nextNumberEl.textContent = 'Next: ' + next;
                } else {
                    endGame(false);
                }
            }
        }
        function endGame(timeExpired = false) {
            clearInterval(timerInterval);
            let elapsed = ((Date.now() - startTime) / 1000).toFixed(2);
            let message = timeExpired ? `<h2>Time's Up!</h2>` : `<h2>Game Over!</h2>`;
            // Save score to server for analysis
            saveScore(score, function(success) {
                gameOverEl.innerHTML = `${message}<p>Time: <b>${elapsed}s</b></p><p>Score: <b>${score}</b></p><button class='restart-btn' id='restartBtn'>Restart</button> <button class='restart-btn' id='viewAnalysisBtn' style='background:#5EB3FF;color:#181e29;margin-left:10px;'>View Analysis</button>`;
                gameOverEl.style.display = 'block';
                // Add event listeners after inserting buttons
                document.getElementById('restartBtn').onclick = startGame;
                document.getElementById('viewAnalysisBtn').onclick = function() {
                    window.location.href = 'analysis.php';
                };
            });
        }

        function saveScore(score, callback) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'save_score.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    // Optionally handle response
                    callback && callback(xhr.status === 200);
                }
            };
            // Only score and game_name are required for this game
            xhr.send('game_name=' + encodeURIComponent('Sequence Search') + '&score=' + encodeURIComponent(score));
        }
        // Setup start button
        window.onload = function() {
            document.getElementById('startBtn').onclick = startGame;
        };
    </script>
</body>
</html>
