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
    <title>Memory Card Flip - BrainBoost</title>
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
        .grid { width: 100%; display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px; }
        .card { width: 100%; padding-top: 100%; position: relative; cursor: pointer; transition: transform 0.4s ease; }
        .card-inner { position: absolute; inset: 0; }
        .card-front, .card-back { position: absolute; inset: 0; border-radius: 12px; display: flex; align-items: center; justify-content: center; transition: opacity 0.3s ease; }
        .card-front { background: #1A1F24; opacity: 0; font-size: 2.2rem; font-weight: 800; color: #fff !important; }
        .card-back { background: linear-gradient(135deg, #1A1F24 0%, #1A1F24 100%); border: 2px solid rgba(94,179,255,0.4); opacity: 1; }
        .card.flipped .card-front { opacity: 1; }
        .card.flipped .card-back { opacity: 0; }
        .card.matched { opacity: 0.5; cursor: default; }
        .message { color: #8A8E94; margin-bottom: 20px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(94,179,255,0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #1A1F24; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            body { padding: 10px; }
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-back-btn { top: 10px; left: 10px; font-size: 18px; padding: 8px; }
            .game-title { font-size: 24px; }
            .stats { font-size: 13px; }
            .game-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; padding: 15px; }
            .card { width: 100%; aspect-ratio: 1; }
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
            .game-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 10px; }
            .card { width: 100%; aspect-ratio: 1; font-size: 18px; }
            .card.flipped { font-size: 16px; }
            .modal-overlay { padding: 10px; }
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
            <div class="game-title">Memory Card Flip</div>
            <div class="game-subtitle">Match all pairs as quickly as you can.</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="moves">Moves: 0</span>
            <span id="pairs">Pairs: 0/10</span>
        </div>
        <div class="message" id="statusMessage">Find two cards with the same symbol.</div>
        <div class="grid" id="grid"></div>
        <button class="btn" id="restartBtn">Restart</button>
    </div>

    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Great job!</h2>
            <p id="resultText"></p>
            <div class="modal-actions">
                <button class="btn" onclick="restartGame()">Play Again</button>
                <button class="btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        // Use numbers for cards instead of images
        const symbols = [
            '1',
            '2',
            '3',
            '4',
            '5',
            '6',
            '7',
            '8'
        ];
        let board = [];
        let firstCard = null;
        let secondCard = null;
        let lockBoard = false;
        let matchedPairs = 0;
        let moves = 0;
        let score = 0;

        function shuffle(array) {
            return array.sort(() => Math.random() - 0.5);
        }

        function setupBoard() {
            const doubled = [...symbols, ...symbols];
            board = shuffle(doubled);
            document.getElementById('grid').innerHTML = '';
            matchedPairs = 0;
            moves = 0;
            score = 0;
            firstCard = null;
            secondCard = null;
            lockBoard = false;
            document.getElementById('score').textContent = 'Score: 0';
            document.getElementById('moves').textContent = 'Moves: 0';
            document.getElementById('pairs').textContent = 'Pairs: 0/8';
            document.getElementById('statusMessage').textContent = 'Find two cards with the same symbol.';

            const grid = document.getElementById('grid');
            board.forEach((symbol, idx) => {
                const card = document.createElement('div');
                card.className = 'card';
                card.dataset.index = idx;
                const inner = document.createElement('div');
                inner.className = 'card-inner';
                inner.innerHTML = `<div class="card-back"></div><div class="card-front"></div>`;
                const cardFront = inner.querySelector('.card-front');
                cardFront.textContent = symbol;
                cardFront.style.fontSize = '2.2rem';
                cardFront.style.fontWeight = '800';
                cardFront.style.color = '#1a1a1a';
                cardFront.style.userSelect = 'none';
                cardFront.style.display = 'flex';
                cardFront.style.alignItems = 'center';
                cardFront.style.justifyContent = 'center';
                card.appendChild(inner);
                card.addEventListener('click', () => flipCard(card));
                grid.appendChild(card);
            });
        }

        function flipCard(card) {
            if (lockBoard || card.classList.contains('flipped') || card.classList.contains('matched')) return;
            card.classList.add('flipped');

            if (!firstCard) {
                firstCard = card;
                return;
            }

            secondCard = card;
            lockBoard = true;
            moves++;
            const firstSymbol = board[firstCard.dataset.index];
            const secondSymbol = board[secondCard.dataset.index];

            if (firstSymbol === secondSymbol) {
                matchedPairs++;
                score += 10;
                firstCard.classList.add('matched');
                secondCard.classList.add('matched');
                document.getElementById('statusMessage').textContent = 'Correct! Keep going.';
                resetTurn();
                updateStats();
                if (matchedPairs === 8) {
                    completeGame();
                }
            } else {
                score = Math.max(0, score - 2);
                document.getElementById('statusMessage').textContent = 'Wrong, try again.';
                updateStats();
                setTimeout(() => {
                    firstCard.classList.remove('flipped');
                    secondCard.classList.remove('flipped');
                    resetTurn();
                }, 800);
            }
        }

        function resetTurn() {
            [firstCard, secondCard] = [null, null];
            lockBoard = false;
        }

        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + score;
            document.getElementById('moves').textContent = 'Moves: ' + moves;
            document.getElementById('pairs').textContent = `Pairs: ${matchedPairs}/8`;
        }

        function completeGame() {
            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'Session Complete!';
            document.getElementById('resultText').textContent = `You matched 8 pairs in ${moves} moves with score ${score}.`;
            modal.classList.add('show');

            const gameSession = {
                gameName: 'Memory Card Flip',
                score: score,
                correctCount: matchedPairs * 2,
                totalQuestions: moves,
                timestamp: Date.now()
            };

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}&correct_answers=${gameSession.correctCount}&total_questions=${gameSession.totalQuestions}`
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) console.error('Save failed:', data.message);
            })
            .catch(err => console.error('Save error:', err));

            localStorage.setItem('lastGameSession', JSON.stringify(gameSession));
        }

        function restartGame() {
            document.getElementById('resultModal').classList.remove('show');
            setupBoard();
        }

        document.getElementById('restartBtn').addEventListener('click', () => setupBoard());

        setupBoard();
    </script>
</body>
</html>
