<?php
// Shape Shifter - Odd One Out Game for JHS
session_start();
include 'conn.php'; // for user/session info if needed

// Save score to analysis.php (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    // Forward score to save_score.php for unified analysis
    $score = intval($_POST['score']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    if ($user_id) {
        $_POST['game_name'] = 'Shape Shifter';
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
    <title>Shape Shifter</title>
    <style>
        body { background: #181e29; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; margin: 40px auto; background: #232b3b; border-radius: 16px; box-shadow: 0 20px 60px rgba(30, 41, 59, 0.3); display: flex; flex-direction: column; align-items: center; }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-title { font-size: 32px; font-weight: 700; color: #E8EAED; margin-bottom: 8px; }
        .game-subtitle { color: #E8EAED; margin-bottom: 20px; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; }
        .stats span { font-weight: 600; }
        .shapes-grid { display: grid; grid-template-columns: repeat(3, 80px); gap: 18px; margin-bottom: 24px; }
        .shape { width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; background: #1A1F24; border-radius: 12px; cursor: pointer; transition: box-shadow 0.2s; }
        .shape.selected { box-shadow: 0 0 0 4px #5EB3FF; }
        .message { color: #8A8E94; margin-bottom: 20px; min-height: 24px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #232b3b; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }
        @media (max-width: 480px) { .shapes-grid { grid-template-columns: repeat(2, 70px); gap: 10px; } .shape { width: 70px; height: 70px; } }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-title">Shape Shifter</div>
        <div class="game-subtitle">Find the odd shape out in each round!</div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/10</span>
        </div>
        <div class="shapes-grid" id="shapesGrid"></div>
        <div class="message" id="statusMessage"></div>
        <button class="btn" id="submitBtn" disabled>Submit</button>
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
    // Shape data: type, color, oddIndex
    const shapeSets = [
        { shapes: ['circle','circle','square','circle','circle','circle','circle','circle','circle'], odd: 2, color: '#5EB3FF' },
        { shapes: ['triangle','triangle','triangle','triangle','hex','triangle','triangle','triangle','triangle'], odd: 4, color: '#FFD700' },
        { shapes: ['square','square','square','pent','square','square','square','square','square'], odd: 3, color: '#43e97b' },
        { shapes: ['star','star','star','star','star','star','star','star','diamond'], odd: 8, color: '#ff6b6b' },
        { shapes: ['hex','hex','hex','hex','hex','hex','hex','pent','hex'], odd: 7, color: '#a259f7' },
        { shapes: ['diamond','diamond','diamond','diamond','diamond','diamond','circle','diamond','diamond'], odd: 6, color: '#fa709a' },
        { shapes: ['pent','pent','pent','pent','pent','star','pent','pent','pent'], odd: 5, color: '#4A9FFF' },
        { shapes: ['triangle','triangle','triangle','triangle','triangle','triangle','triangle','triangle','square'], odd: 8, color: '#FFD700' },
        { shapes: ['star','star','star','star','star','star','star','hex','star'], odd: 7, color: '#43e97b' },
        { shapes: ['circle','circle','circle','circle','diamond','circle','circle','circle','circle'], odd: 4, color: '#ff6b6b' }
    ];
    let currentRound = 0, score = 0, selected = null;
    const shapesGrid = document.getElementById('shapesGrid');
    const statusMessage = document.getElementById('statusMessage');
    const submitBtn = document.getElementById('submitBtn');
    const scoreSpan = document.getElementById('score');
    const roundSpan = document.getElementById('round');
    const resultModal = document.getElementById('resultModal');
    const resultText = document.getElementById('resultText');
    function drawShape(type, color) {
        if(type==='circle') return `<svg width='48' height='48'><circle cx='24' cy='24' r='20' fill='${color}' /></svg>`;
        if(type==='square') return `<svg width='48' height='48'><rect x='8' y='8' width='32' height='32' fill='${color}' /></svg>`;
        if(type==='triangle') return `<svg width='48' height='48'><polygon points='24,8 40,40 8,40' fill='${color}' /></svg>`;
        if(type==='star') return `<svg width='48' height='48'><polygon points='24,6 29,19 43,19 32,28 36,41 24,33 12,41 16,28 5,19 19,19' fill='${color}' /></svg>`;
        if(type==='hex') return `<svg width='48' height='48'><polygon points='24,6 42,16 42,32 24,42 6,32 6,16' fill='${color}' /></svg>`;
        if(type==='pent') return `<svg width='48' height='48'><polygon points='24,8 40,20 33,40 15,40 8,20' fill='${color}' /></svg>`;
        if(type==='diamond') return `<svg width='48' height='48'><polygon points='24,6 42,24 24,42 6,24' fill='${color}' /></svg>`;
        return '';
    }
    function loadRound() {
        selected = null;
        statusMessage.textContent = '';
        submitBtn.disabled = true;
        roundSpan.textContent = `Round: ${currentRound+1}/10`;
        scoreSpan.textContent = `Score: ${score}`;
        shapesGrid.innerHTML = '';
        const set = shapeSets[currentRound];
        set.shapes.forEach((type, i) => {
            const div = document.createElement('div');
            div.className = 'shape';
            div.innerHTML = drawShape(type, set.color);
            div.onclick = () => {
                document.querySelectorAll('.shape').forEach(s => s.classList.remove('selected'));
                div.classList.add('selected');
                selected = i;
                submitBtn.disabled = false;
            };
            shapesGrid.appendChild(div);
        });
    }
    submitBtn.onclick = function() {
        const set = shapeSets[currentRound];
        if(selected === set.odd) {
            score++;
            statusMessage.textContent = 'Correct!';
        } else {
            statusMessage.textContent = 'Wrong!';
        }
        setTimeout(() => {
            currentRound++;
            if(currentRound < shapeSets.length) {
                loadRound();
            } else {
                showResult();
            }
        }, 800);
    };
    function showResult() {
        resultText.textContent = `Your Score: ${score} / 10`;
        resultModal.classList.add('show');
        // Save to analysis
        fetch('Shape_Shifter.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: `score=${score}` });
    }
    function restartGame() {
        currentRound = 0; score = 0;
        resultModal.classList.remove('show');
        loadRound();
    }
    // Start game
    loadRound();
    </script>
</body>
</html>
