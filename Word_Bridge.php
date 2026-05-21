<?php
// Word Bridge - Connect the Words Game for JHS
session_start();
include 'conn.php';

// Save score to analysis.php (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    // Forward score to save_score.php for unified analysis
    $score = intval($_POST['score']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    if ($user_id) {
        $_POST['game_name'] = 'Word Bridge';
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
    <title>Word Bridge</title>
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
        body { background: #181e29; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; margin: 40px auto; background: #232b3b; border-radius: 16px; box-shadow: 0 20px 60px rgba(30, 41, 59, 0.3); display: flex; flex-direction: column; align-items: center; }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-title { font-size: 32px; font-weight: 700; color: #E8EAED; margin-bottom: 8px; }
        .game-subtitle { color: #E8EAED; margin-bottom: 20px; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; }
        .stats span { font-weight: 600; }
        .bridge-row { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .bridge-word { background: #1A1F24; color: #5EB3FF; font-size: 1.3rem; font-weight: 700; border-radius: 10px; padding: 12px 18px; min-width: 90px; text-align: center; }
        .bridge-input { width: 120px; padding: 12px; border-radius: 10px; border: 2px solid #5EB3FF; background: #181e29; color: #fff; font-size: 1.2rem; font-weight: 700; text-align: center; outline: none; }
        .message { color: #8A8E94; margin-bottom: 20px; min-height: 24px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #232b3b; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }
        @media (max-width: 480px) { .bridge-row { flex-direction: column; gap: 8px; } .bridge-input { width: 100px; } }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-title">Word Bridge</div>
        <div class="game-subtitle">Fill in the missing word that connects the two given words!</div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/10</span>
        </div>
        <div class="bridge-row">
            <div class="bridge-word" id="word1">---</div>
            <input class="bridge-input" id="bridgeInput" type="text" placeholder="?" autocomplete="off" />
            <div class="bridge-word" id="word2">---</div>
        </div>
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
    // Each round: word1, bridge, word2
    const bridges = [
        { w1: 'TOOTH', bridge: 'BRUSH', w2: 'HAIR' },
        { w1: 'FOOT', bridge: 'BALL', w2: 'ROOM' },
        { w1: 'SUN', bridge: 'FLOWER', w2: 'POT' },
        { w1: 'BOOK', bridge: 'MARK', w2: 'ET' },
        { w1: 'RAIN', bridge: 'BOW', w2: 'TIE' },
        { w1: 'SAND', bridge: 'WICH', w2: 'BOARD' },
        { w1: 'STAR', bridge: 'FISH', w2: 'TANK' },
        { w1: 'HAND', bridge: 'SOME', w2: 'ONE' },
        { w1: 'BLACK', bridge: 'BOARD', w2: 'GAME' },
        { w1: 'FIRE', bridge: 'WORK', w2: 'PLACE' }
    ];
    let currentRound = 0, score = 0;
    const word1 = document.getElementById('word1');
    const word2 = document.getElementById('word2');
    const bridgeInput = document.getElementById('bridgeInput');
    const statusMessage = document.getElementById('statusMessage');
    const submitBtn = document.getElementById('submitBtn');
    const scoreSpan = document.getElementById('score');
    const roundSpan = document.getElementById('round');
    const resultModal = document.getElementById('resultModal');
    const resultText = document.getElementById('resultText');
    function loadRound() {
        statusMessage.textContent = '';
        bridgeInput.value = '';
        roundSpan.textContent = `Round: ${currentRound+1}/10`;
        scoreSpan.textContent = `Score: ${score}`;
        const set = bridges[currentRound];
        word1.textContent = set.w1;
        word2.textContent = set.w2;
        bridgeInput.focus();
    }
    submitBtn.onclick = function() {
        const set = bridges[currentRound];
        const ans = bridgeInput.value.trim().toUpperCase();
        if(ans === set.bridge.toUpperCase()) {
            score++;
            statusMessage.textContent = 'Correct!';
        } else {
            statusMessage.textContent = `Wrong! The answer was "${set.bridge}".`;
        }
        setTimeout(() => {
            currentRound++;
            if(currentRound < bridges.length) {
                loadRound();
            } else {
                showResult();
            }
        }, 900);
    };
    function showResult() {
        resultText.textContent = `Your Score: ${score} / 10`;
        resultModal.classList.add('show');
        // Save to analysis
        fetch('Word_Bridge.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: `score=${score}` });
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
