<?php
// Quick Sorter - Sorting Game for JHS
session_start();
include 'conn.php';

// Save score to analysis.php (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    // Forward score to save_score.php for unified analysis
    $score = intval($_POST['score']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    if ($user_id) {
        $_POST['game_name'] = 'Quick Sorter';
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
    <title>Quick Sorter</title>
    <style>
        body { background: #181e29; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; margin: 40px auto; background: #232b3b; border-radius: 16px; box-shadow: 0 20px 60px rgba(30, 41, 59, 0.3); display: flex; flex-direction: column; align-items: center; }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-title { font-size: 32px; font-weight: 700; color: #E8EAED; margin-bottom: 8px; }
        .game-subtitle { color: #E8EAED; margin-bottom: 20px; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; }
        .stats span { font-weight: 600; }
        .sortable-list { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
        .sortable-item { background: #1A1F24; color: #5EB3FF; font-size: 1.3rem; font-weight: 700; border-radius: 10px; padding: 16px 22px; cursor: grab; user-select: none; transition: box-shadow 0.2s; border: 2px solid transparent; }
        .sortable-item.dragging { box-shadow: 0 0 0 4px #5EB3FF; border: 2px solid #5EB3FF; }
        .sortable-item.over { background: #4A9FFF; color: #fff; }
        .message { color: #8A8E94; margin-bottom: 20px; min-height: 24px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #232b3b; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }
        @media (max-width: 480px) { .sortable-item { padding: 10px 12px; font-size: 1rem; } }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-title">Quick Sorter</div>
        <div class="game-subtitle">Sort the items in the correct order as fast as you can!</div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="round">Round: 1/10</span>
        </div>
        <div class="sortable-list" id="sortableList"></div>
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
    // Each round: type (number/word), items (shuffled), answer (sorted)
    const rounds = [
        { type: 'number', items: [7,2,9,4,1], answer: [1,2,4,7,9] },
        { type: 'word', items: ['DOG','CAT','BIRD','FISH','HORSE'], answer: ['BIRD','CAT','DOG','FISH','HORSE'] },
        { type: 'number', items: [12,5,8,3,10], answer: [3,5,8,10,12] },
        { type: 'word', items: ['MANGO','APPLE','BANANA','ORANGE','GRAPE'], answer: ['APPLE','BANANA','GRAPE','MANGO','ORANGE'] },
        { type: 'number', items: [15,11,13,18,16], answer: [11,13,15,16,18] },
        { type: 'word', items: ['RED','BLUE','GREEN','YELLOW','ORANGE'], answer: ['BLUE','GREEN','ORANGE','RED','YELLOW'] },
        { type: 'number', items: [21,19,25,23,20], answer: [19,20,21,23,25] },
        { type: 'word', items: ['MONDAY','FRIDAY','SUNDAY','TUESDAY','THURSDAY'], answer: ['FRIDAY','MONDAY','SUNDAY','THURSDAY','TUESDAY'] },
        { type: 'number', items: [30,28,32,27,29], answer: [27,28,29,30,32] },
        { type: 'word', items: ['PEN','BOOK','PAPER','BAG','ERASER'], answer: ['BAG','BOOK','ERASER','PAPER','PEN'] }
    ];
    let currentRound = 0, score = 0;
    let dragSrcIndex = null;
    const sortableList = document.getElementById('sortableList');
    const statusMessage = document.getElementById('statusMessage');
    const submitBtn = document.getElementById('submitBtn');
    const scoreSpan = document.getElementById('score');
    const roundSpan = document.getElementById('round');
    const resultModal = document.getElementById('resultModal');
    const resultText = document.getElementById('resultText');
    let currentItems = [];
    function loadRound() {
        statusMessage.textContent = '';
        roundSpan.textContent = `Round: ${currentRound+1}/10`;
        scoreSpan.textContent = `Score: ${score}`;
        sortableList.innerHTML = '';
        currentItems = rounds[currentRound].items.slice();
        currentItems.forEach((item, i) => {
            const div = document.createElement('div');
            div.className = 'sortable-item';
            div.textContent = item;
            div.draggable = true;
            div.ondragstart = e => { dragSrcIndex = i; div.classList.add('dragging'); };
            div.ondragend = e => { dragSrcIndex = null; div.classList.remove('dragging'); };
            div.ondragover = e => { e.preventDefault(); div.classList.add('over'); };
            div.ondragleave = e => { div.classList.remove('over'); };
            div.ondrop = e => {
                e.preventDefault();
                if(dragSrcIndex !== null && dragSrcIndex !== i) {
                    const temp = currentItems[dragSrcIndex];
                    currentItems[dragSrcIndex] = currentItems[i];
                    currentItems[i] = temp;
                    loadRoundUI();
                }
            };
            sortableList.appendChild(div);
        });
    }
    function loadRoundUI() {
        sortableList.innerHTML = '';
        currentItems.forEach((item, i) => {
            const div = document.createElement('div');
            div.className = 'sortable-item';
            div.textContent = item;
            div.draggable = true;
            div.ondragstart = e => { dragSrcIndex = i; div.classList.add('dragging'); };
            div.ondragend = e => { dragSrcIndex = null; div.classList.remove('dragging'); };
            div.ondragover = e => { e.preventDefault(); div.classList.add('over'); };
            div.ondragleave = e => { div.classList.remove('over'); };
            div.ondrop = e => {
                e.preventDefault();
                if(dragSrcIndex !== null && dragSrcIndex !== i) {
                    const temp = currentItems[dragSrcIndex];
                    currentItems[dragSrcIndex] = currentItems[i];
                    currentItems[i] = temp;
                    loadRoundUI();
                }
            };
            sortableList.appendChild(div);
        });
    }
    submitBtn.onclick = function() {
        const set = rounds[currentRound];
        let correct = true;
        for(let i=0;i<set.answer.length;i++) {
            if(currentItems[i] != set.answer[i]) { correct = false; break; }
        }
        if(correct) {
            score++;
            statusMessage.textContent = 'Correct!';
        } else {
            statusMessage.textContent = 'Wrong!';
        }
        setTimeout(() => {
            currentRound++;
            if(currentRound < rounds.length) {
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
        fetch('Quick_Sorter.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: `score=${score}` });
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
