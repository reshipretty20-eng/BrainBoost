<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
    <link rel="icon" type="image/png" href="logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Word Wizard - BrainBoost</title>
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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1A1F24;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 0;
        }

        .game-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .game-back-btn {
            position: absolute;
            top: 15px;
            left: 15px;
            background: transparent;
            border: none;
            color: #5EB3FF;
            font-size: 20px;
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .game-back-btn:hover {
            background: rgba(77, 163, 255, 0.1);
        }

        .game-header {
            margin-top: 20px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            position: relative;
        }

        .title-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .game-icon {
            font-size: 28px;
        }

        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
        }

        .header-hearts {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 20px;
            padding: 5px 12px;
            color: #E8EAED;
            background: rgba(42, 48, 56, 0.5);
            border-radius: 20px;
        }

        .game-info {
            display: none;
        }

        .category-box {
            background: #2A3038;
            border-radius: 16px;
            padding: 40px 30px;
            border: 1px solid rgba(94, 179, 255, 0.3);
            margin-bottom: 30px;
            width: 100%;
            text-align: center;
        }

        .category-label {
            display: none;
        }

        .category-text {
            color: #E8EAED;
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 30px;
            letter-spacing: 12px;
        }

        .timer {
            display: none;
        }

        .round-display {
            color: #E8EAED;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }

        .input-container {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 25px;
            width: 100%;
            text-align: center;
        }

        .word-input-group {
            display: flex;
            gap: 12px;
            flex-direction: column;
            align-items: stretch;
        }

        .word-input-group input {
            padding: 14px 16px;
            background: rgba(15, 20, 25, 0.6);
            border: 2px solid rgba(77, 163, 255, 0.3);
            border-radius: 10px;
            color: #E8EAED;
            font-size: 16px;
            transition: all 0.3s ease;
            text-align: center;
            text-transform: uppercase;
        }

        .word-input-group input:focus {
            outline: none;
            background: rgba(15, 20, 25, 0.8);
            border-color: rgba(77, 163, 255, 0.6);
        }

        .word-input-group button {
            padding: 14px 20px;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 10px;
            color: #1A1F24;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .word-input-group button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(233, 30, 99, 0.4);
        }

        .words-list {
            display: none;
        }

        .word-tag {
            display: none;
        }

        .game-status {
            color: #E8EAED;
            font-size: 14px;
            margin-bottom: 20px;
            height: 20px;
            min-height: 20px;
            text-align: center;
        }

        .game-status.success {
            color: #E8EAED;
        }

        .game-status.error {
            color: #E8EAED;
        }

        .game-controls {
            display: flex;
            gap: 12px;
            width: 100%;
            justify-content: center;
        }

        .game-btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            color: #E8EAED;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            max-width: 200px;
        }

        .game-btn.primary {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);
        }

        .game-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(94, 179, 255, 0.4);
        }

        .game-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #E8EAED;
        }

        .game-btn.secondary:hover {
            background: rgba(77, 163, 255, 0.1);
            border-color: rgba(77, 163, 255, 0.6);
        }

        .game-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Session Complete Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #2d3547 100%);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            max-width: 400px;
            width: 100%;
            border: 1px solid rgba(77, 163, 255, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.7);
        }

        .modal-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 0.6s ease-in-out;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .modal-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
        }

        .modal-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 40px;
        }

        .modal-stat {
            flex: 1;
            background: rgba(77, 163, 255, 0.1);
            border: 1px solid rgba(77, 163, 255, 0.3);
            border-radius: 12px;
            padding: 20px;
        }

        .modal-stat-label {
            color: #E8EAED;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .modal-stat-value {
            color: #E8EAED;
            font-size: 32px;
            font-weight: 700;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .modal-btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-btn.primary {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #1A1F24;
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);
        }

        .modal-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(94, 179, 255, 0.4);
        }

        .modal-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #E8EAED;
        }

        .modal-btn.secondary:hover {
            background: rgba(77, 163, 255, 0.1);
            border-color: rgba(77, 163, 255, 0.6);
        }

        /* Mobile Responsive - Tablets (768px and below) */
        @media (max-width: 768px) {
            body { padding: 10px; padding-top: 0; }
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-back-btn { top: 10px; left: 10px; font-size: 18px; padding: 8px; }
            .game-title { font-size: 24px; }
            .game-subtitle { font-size: 13px; }
            .game-info { gap: 10px; margin-bottom: 20px; }
            .game-info-card { padding: 12px; font-size: 13px; }
            .game-info-label { font-size: 10px; }
            .game-info-value { font-size: 20px; }
            .word-display { max-width: 100%; padding: 20px; font-size: 36px; min-height: auto; }
            .letter-grid { grid-template-columns: repeat(4, 1fr); gap: 10px; padding: 20px; max-width: 100%; }
            .letter-btn { padding: 10px; font-size: 12px; }
            .game-controls { gap: 10px; }
            .game-btn { padding: 12px 15px; font-size: 13px; max-width: 100%; }
            .modal-content { padding: 20px; }
            .modal-title { font-size: 24px; }
            .modal-stat-value { font-size: 28px; }
        }

        /* Mobile Responsive - Small phones (480px and below) */
        @media (max-width: 480px) {
            body { padding: 8px; padding-top: 0; }
            .game-container { max-width: 100%; padding: 10px; padding-top: 45px; }
            .game-back-btn { top: 8px; left: 8px; font-size: 16px; padding: 6px; }
            .game-header { margin-top: 0; margin-bottom: 20px; }
            .game-title { font-size: 20px; margin-bottom: 3px; }
            .game-subtitle { font-size: 11px; }
            .game-info { flex-direction: row; gap: 8px; margin-bottom: 15px; }
            .game-info-card { padding: 8px; }
            .game-info-label { font-size: 9px; margin-bottom: 4px; }
            .game-info-value { font-size: 16px; }
            .word-display { max-width: 100%; padding: 15px; font-size: 24px; letter-spacing: 2px; min-height: 80px; }
            .letter-grid { grid-template-columns: repeat(3, 1fr); gap: 6px; padding: 12px; max-width: 100%; }
            .letter-btn { padding: 8px; font-size: 11px; }
            .letter-btn:disabled { opacity: 0.5; }
            .game-status { font-size: 12px; margin-bottom: 12px; }
            .game-controls { gap: 8px; flex-direction: column; }
            .game-btn { padding: 10px 12px; font-size: 12px; max-width: 100%; flex: 1; }
            .modal-overlay { padding: 10px; }
            .modal-content { padding: 15px; border-radius: 12px; }
            .modal-icon { font-size: 60px; margin-bottom: 15px; }
            .modal-title { font-size: 22px; margin-bottom: 20px; }
            .modal-stats { gap: 10px; margin-bottom: 30px; flex-wrap: wrap; }
            .modal-stat-label { font-size: 11px; }
            .modal-stat-value { font-size: 24px; }
            .modal-actions { gap: 10px; }
            .modal-btn { padding: 10px 12px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="goBack()">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="title-wrapper">
                <span class="game-icon">📝</span>
                <span class="game-title">Word Wizard</span>
            </div>
            <div class="header-hearts" id="headerHearts">❤️❤️❤️</div>
        </div>

        <div class="round-display" id="roundDisplay">Round 1/5 - Unscramble the letters!</div>

        <div class="category-box">
            <div class="category-text" id="categoryText">LETTERS</div>
        </div>

        <div class="input-container">
            <div class="word-input-group">
                <input type="text" id="wordInput" placeholder="Type your answer..." onkeypress="if(event.key==='Enter') checkWord()">
                <button onclick="checkWord()">Check</button>
            </div>
        </div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon">✓</div>
            <h2 class="modal-title">Session Complete</h2>
            
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Total Words</div>
                    <div class="modal-stat-value" id="modalWords">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Final Score</div>
                    <div class="modal-stat-value" id="modalScore">0</div>
                </div>
            </div>

            <div class="modal-actions">
                <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
                <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        // List of possible words for the game
        const allWords = ['SPEED', 'BRAIN', 'WIZARD', 'SOLVE', 'THINK', 'LOGIC', 'FOCUS', 'MATH', 'MEMORY', 'PUZZLE', 'BOOST', 'FLOW', 'MATCH', 'SEQUENCE', 'STATS', 'ANALYSIS', 'MENTAL', 'PROFILE', 'SMART', 'SHARP', 'QUICK'];

        // Function to get random words for the session
        function getRandomWords(arr, n) {
            const shuffled = arr.slice();
            for (let i = shuffled.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
            }
            return shuffled.slice(0, n);
        }

        // Generate random words for each session
        let wordPuzzles = getRandomWords(allWords, 5);

        function shuffleWord(word) {
            const arr = word.split('');
            for (let i = arr.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [arr[i], arr[j]] = [arr[j], arr[i]];
            }
            return arr.join(' ');
        }

        let gameState = {
            gameActive: false,
            round: 0,
            roundsTotal: 5,
            lives: 3,
            score: 0,
            currentWord: '',
            correctAnswers: 0,
            totalAttempts: 0
        };

        function updateHearts() {
            const hearts = [];
            for (let i = 0; i < 3; i++) {
                hearts.push(i < gameState.lives ? '❤️' : '🖤');
            }
            document.getElementById('headerHearts').textContent = hearts.join('');
        }

        function startGame() {
            gameState.gameActive = true;
            gameState.round = 0;
            gameState.lives = 3;
            gameState.score = 0;
            gameState.correctAnswers = 0;
            gameState.totalAttempts = 0;
            updateHearts();
            nextRound();
        }

        function nextRound() {
            if (gameState.round >= gameState.roundsTotal || gameState.lives <= 0) {
                endSession();
                return;
            }
            gameState.round++;
            document.getElementById('roundDisplay').textContent = `Round ${gameState.round}/5 - Unscramble the letters!`;
            gameState.currentWord = wordPuzzles[gameState.round - 1];
            const shuffled = shuffleWord(gameState.currentWord);
            document.getElementById('categoryText').textContent = shuffled;
            document.getElementById('wordInput').value = '';
            document.getElementById('wordInput').focus();
        }

        function checkWord() {
            if (!gameState.gameActive) return;
            const input = document.getElementById('wordInput').value.trim().toUpperCase();
            gameState.totalAttempts++;
            if (input === gameState.currentWord) {
                gameState.score += 10;
                gameState.correctAnswers++;
                document.getElementById('wordInput').style.borderColor = '#a0d468';
                document.getElementById('wordInput').value = '✓ Correct!';
                setTimeout(() => {
                    document.getElementById('wordInput').style.borderColor = 'rgba(77, 163, 255, 0.3)';
                    nextRound();
                }, 600);
            } else {
                gameState.lives--;
                updateHearts();
                document.getElementById('wordInput').style.borderColor = '#ff6b6b';
                document.getElementById('wordInput').value = '✗ Try again!';
                if (gameState.lives <= 0) {
                    setTimeout(endSession, 1000);
                } else {
                    setTimeout(() => {
                        document.getElementById('wordInput').style.borderColor = 'rgba(77, 163, 255, 0.3)';
                        document.getElementById('wordInput').value = '';
                        document.getElementById('wordInput').focus();
                    }, 1000);
                }
            }
        }

        function endSession() {
            gameState.gameActive = false;
            const gameSession = {
                gameName: 'Word Wizard',
                score: gameState.score,
                level: gameState.round,
                accuracy: gameState.roundsTotal > 0 ? Math.round((gameState.correctAnswers / gameState.roundsTotal) * 100) : 0,
                timestamp: Date.now(),
                totalWords: gameState.correctAnswers,
                correctCount: gameState.correctAnswers,
                correctAnswers: gameState.correctAnswers,
                totalQuestions: gameState.roundsTotal
            };

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}&correct_answers=${gameState.correctAnswers}&total_questions=${gameState.roundsTotal}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Score saved successfully');
                } else {
                    console.error('Failed to save score:', data.message);
                }
            })
            .catch(error => {
                console.error('Error saving score:', error);
            });

            // Store in localStorage for analysis page
            localStorage.setItem('lastGameSession', JSON.stringify(gameSession));
            showSessionCompleteModal();
        }

        function showSessionCompleteModal() {
            document.getElementById('modalWords').textContent = gameState.correctAnswers;
            document.getElementById('modalScore').textContent = gameState.score;
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            startGame();
        }

        function goBack() {
            window.history.back();
        }

        function viewAnalysis() {
            window.location.href = 'analysis.php';
        }

        window.addEventListener('load', () => {
            startGame();
        });
    </script>
</body>
</html>
