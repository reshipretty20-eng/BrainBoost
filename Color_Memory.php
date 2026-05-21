<?php
// Color Memory - Sequence Memory Game for JHS
session_start();
include 'conn.php';

// Save score to analysis.php (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    // Forward score to save_score.php for unified analysis
    $score = intval($_POST['score']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    if ($user_id) {
        $_POST['game_name'] = 'Color Memory';
        $_POST['score'] = $score;
        include 'save_score.php';
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Color Memory</title>
    <style>
        body { background: #181e29; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; margin: 40px auto; background: #232b3b; border-radius: 16px; box-shadow: 0 20px 60px rgba(30, 41, 59, 0.3); display: flex; flex-direction: column; align-items: center; }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-title { font-size: 32px; font-weight: 700; color: #E8EAED; margin-bottom: 8px; }
        .game-subtitle { color: #E8EAED; margin-bottom: 20px; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; }
        .stats span { font-weight: 600; }
        .tiles-grid { display: grid; grid-template-columns: repeat(4, 60px); gap: 16px; margin-bottom: 24px; }
        .tile { width: 60px; height: 60px; border-radius: 12px; background: #1A1F24; cursor: pointer; border: 3px solid transparent; transition: border 0.2s, box-shadow 0.2s; }
        .tile.active { box-shadow: 0 0 0 4px #5EB3FF; border: 3px solid #5EB3FF; }
        .tile.revealed { filter: brightness(1.3); }
        .message { color: #8A8E94; margin-bottom: 20px; min-height: 24px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #232b3b; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }
        @media (max-width: 480px) { .tiles-grid { grid-template-columns: repeat(2, 50px); gap: 10px; } .tile { width: 50px; height: 50px; } }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-title">Color Memory</div>
        <div class="game-subtitle">Remember and repeat the color sequence!</div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/10</span>
        </div>
        <div class="tiles-grid" id="tilesGrid"></div>
        <div class="message" id="statusMessage"></div>
        <button class="btn" id="startBtn">Start Round</button>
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
    const colors = ['#5EB3FF','#FFD700','#43e97b','#ff6b6b','#a259f7','#fa709a','#4A9FFF','#FF9A56'];
    let sequence = [], userInput = [], round = 0, score = 0, showing = false;
    const tilesGrid = document.getElementById('tilesGrid');
    const statusMessage = document.getElementById('statusMessage');
    const scoreSpan = document.getElementById('score');
    const roundSpan = document.getElementById('round');
    const resultModal = document.getElementById('resultModal');
    const resultText = document.getElementById('resultText');
    const startBtn = document.getElementById('startBtn');
    // Create 8 tiles
    function renderTiles() {
        tilesGrid.innerHTML = '';
        for(let i=0;i<8;i++) {
            const div = document.createElement('div');
            div.className = 'tile';
            div.style.background = colors[i];
            div.onclick = () => {
                if(showing || sequence.length===0) return;
                userInput.push(i);
                div.classList.add('active');
                setTimeout(()=>div.classList.remove('active'),150);
                if(userInput.length === sequence.length) checkInput();
            };
            tilesGrid.appendChild(div);
        }
    }
    function startRound() {
        userInput = [];
        statusMessage.textContent = '';
        roundSpan.textContent = `Round: ${round+1}/10`;
        scoreSpan.textContent = `Score: ${score}`;
        // Increase sequence length each round
        const seqLen = 3 + round;
        sequence = [];
        for(let i=0;i<seqLen;i++) sequence.push(Math.floor(Math.random()*8));
        showSequence();
    }
    function showSequence() {
        showing = true;
        let idx = 0;
        const tiles = tilesGrid.children;
        function next() {
            if(idx > 0) tiles[sequence[idx-1]].classList.remove('revealed');
            if(idx < sequence.length) {
                tiles[sequence[idx]].classList.add('revealed');
                idx++;
                setTimeout(next, 600);
            } else {
                if(idx > 0) tiles[sequence[idx-1]].classList.remove('revealed');
                showing = false;
            }
        }
        next();
    }
    function checkInput() {
        let correct = true;
        for(let i=0;i<sequence.length;i++) if(sequence[i]!==userInput[i]) correct = false;
        if(correct) {
            score++;
            statusMessage.textContent = 'Correct!';
        } else {
            statusMessage.textContent = 'Wrong!';
        }
        setTimeout(() => {
            round++;
            if(round < 10) {
                startRound();
            } else {
                showResult();
            }
        }, 900);
    }
    function showResult() {
        resultText.textContent = `Your Score: ${score} / 10`;
        resultModal.classList.add('show');
        // Save to analysis
        fetch('Color_Memory.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: `score=${score}` });
    }
    function restartGame() {
        round = 0; score = 0;
        resultModal.classList.remove('show');
        startRound();
    }
    startBtn.onclick = function() {
        startBtn.style.display = 'none';
        startRound();
    };
    renderTiles();
    </script>
</body>
</html>
