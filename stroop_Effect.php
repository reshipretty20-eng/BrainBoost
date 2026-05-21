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
    <title>Stroop Effect - BrainBoost</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #1A1F24; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 20px; }
        .game-container { width: 100%; max-width: 600px; padding: 20px; display: flex; flex-direction: column; align-items: center; position: relative; background: #2A3038; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5); }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(77, 163, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; justify-content: center; flex-wrap: wrap; }
        .stats span { font-weight: 600; }
        .timer { font-size: 18px; font-weight: 700; padding: 8px 14px; border-radius: 8px; background: rgba(77, 163, 255, 0.2); border: 2px solid rgba(77, 163, 255, 0.5); flex-basis: 100%; text-align: center; }
        .timer.warning { background: rgba(255, 152, 0, 0.2); border-color: rgba(255, 152, 0, 0.5); color: #ffb74d; }
        .timer.danger { background: rgba(255, 107, 107, 0.2); border-color: rgba(255, 107, 107, 0.5); color: #ff6b6b; }
        .game-content { width: 100%; display: flex; flex-direction: column; align-items: center; margin-bottom: 30px; }
        .stroop-word { font-size: 72px; font-weight: 800; margin: 30px 0; letter-spacing: 2px; }
        .instruction { color: #E8EAED; margin-bottom: 20px; font-size: 14px; }
        .color-options { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; width: 100%; max-width: 400px; margin-bottom: 20px; }
        .color-btn { border: none; border-radius: 10px; padding: 16px; font-weight: 600; font-size: 14px; cursor: pointer; color: white; transition: all 0.3s ease; text-transform: uppercase; }
        .color-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 12px rgba(0, 0, 0, 0.3); }
        .color-btn.red { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); }
        .color-btn.blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .color-btn.green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .color-btn.yellow { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .color-btn { border: none; border-radius: 10px; padding: 16px; font-weight: 600; font-size: 14px; cursor: pointer; color: #1A1F24; transition: all 0.3s ease; text-transform: uppercase; }
        .color-btn.purple { background: linear-gradient(135deg, #a259f7 0%, #7209b7 100%); color: #1A1F24; }
        .color-btn.orange { background: linear-gradient(135deg, #ff9a56 0%, #ff6348 100%); }
        .color-btn.disabled { opacity: 0.5; cursor: not-allowed; }
        .color-btn.disabled:hover { transform: none; }
        .message { color: #8A8E94; margin-bottom: 20px; text-align: center; min-height: 24px; }
        .message.correct { color: #4caf50; }
        .message.incorrect { color: #ff9800; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; font-size: 14px; cursor: pointer; transition: all 0.3s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(77, 163, 255, 0.3); }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #2A3038; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; }

        /* Mobile Responsive - Tablets (768px and below) */
        @media (max-width: 768px) {
            body { padding: 10px; }
            .game-container { max-width: 100%; padding: 15px; padding-top: 50px; }
            .game-back-btn { top: 10px; left: 10px; font-size: 18px; padding: 8px; }
            .game-title { font-size: 24px; }
            .game-subtitle { font-size: 13px; }
            .stats { font-size: 13px; gap: 10px; }
            .stroop-word { font-size: 56px; margin: 20px 0; }
            .color-options { gap: 10px; }
            .color-btn { padding: 12px 15px; font-size: 13px; }
            .next-btn { padding: 12px 15px; font-size: 13px; }
            .modal-content { width: min(90%, 300px); padding: 20px; }
            .modal-content h2 { font-size: 20px; }
        }

        /* Mobile Responsive - Small phones (480px and below) */
        @media (max-width: 480px) {
            body { padding: 8px; }
            .game-container { max-width: 100%; padding: 10px; padding-top: 40px; margin-top: 20px; }
            .game-back-btn { top: 8px; left: 8px; font-size: 16px; padding: 6px; }
            .game-header { margin-bottom: 15px; }
            .game-title { font-size: 18px; }
            .game-subtitle { font-size: 11px; }
            .stats { font-size: 12px; gap: 8px; flex-wrap: wrap; }
            .stroop-word { font-size: 36px; margin: 15px 0; letter-spacing: 1px; }
            .instruction { font-size: 12px; margin-bottom: 12px; }
            .color-options { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .color-btn { padding: 10px 12px; font-size: 11px; height: auto; }
            .next-btn { padding: 10px 12px; font-size: 11px; width: 100%; }
            .message { font-size: 12px; margin-top: 12px; }
            .modal-overlay { padding: 10px; }
            .modal-content { width: min(95%, 280px); padding: 15px; border-radius: 12px; }
            .modal-content h2 { font-size: 18px; margin-bottom: 10px; }
            .modal-actions { gap: 8px; flex-wrap: wrap; }
            .modal-btn { padding: 8px 12px; font-size: 11px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">Stroop Effect</div>
            <div class="game-subtitle">Identify the INK COLOR, not the word!</div>
        </div>
        <div class="stats">
            <span id="score">Score: 0</span>
            <span id="correct">Correct: 0</span>
            <span id="timer" class="timer">Time: 30s</span>
        </div>

        <div class="game-content">
            <div class="instruction" id="instruction">What color is the text?</div>
            <div class="stroop-word" id="stroopWord">BLUE</div>
            <div class="message" id="statusMessage"></div>
            <div class="color-options" id="colorOptions"></div>
        </div>

        <button class="btn" id="nextBtn" onclick="nextQuestion()" style="display:none;">Next Word</button>
        <button class="btn" id="restartBtn">Restart Game</button>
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
        const colorNames = ['Red', 'Blue', 'Green', 'Yellow', 'Purple', 'Orange'];
        const colorHexes = {
            'Red': '#ff6b6b',
            'Blue': '#4facfe',
            'Green': '#43e97b',
            'Yellow': '#fee140',
            'Purple': '#5EB3FF',
            'Orange': '#ff9a56'
        };
        const colorButtonClasses = {
            'Red': 'red',
            'Blue': 'blue',
            'Green': 'green',
            'Yellow': 'yellow',
            'Purple': 'purple',
            'Orange': 'orange'
        };

        let score = 0;
        let correctCount = 0;
        let totalCount = 0;
        let currentWordName = '';
        let currentInkColor = '';
        let answerLocked = false;
        let timeRemaining = 30;
        let gameActive = true;
        let timerInterval = null;

        function shuffle(array) {
            return array.sort(() => Math.random() - 0.5);
        }

        function playCorrectSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        }

        function playWrongSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 300;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.4);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.4);
        }

        function generateQuestion() {
            const wordIndex = Math.floor(Math.random() * colorNames.length);
            const colorIndex = Math.floor(Math.random() * colorNames.length);
            
            currentWordName = colorNames[wordIndex];
            currentInkColor = colorNames[colorIndex];

            // Rarely show matching color (make it harder)
            if (currentWordName === currentInkColor && Math.random() < 0.8) {
                return generateQuestion();
            }

            const stroopWord = document.getElementById('stroopWord');
            stroopWord.textContent = currentWordName;
            stroopWord.style.color = colorHexes[currentInkColor];

            document.getElementById('statusMessage').textContent = '';
            document.getElementById('statusMessage').className = '';
            answerLocked = false;
            document.getElementById('nextBtn').style.display = 'none';

            renderColorButtons();
        }

        function renderColorButtons() {
            const optionsDiv = document.getElementById('colorOptions');
            optionsDiv.innerHTML = '';

            shuffle(colorNames).forEach(color => {
                const btn = document.createElement('button');
                btn.className = `color-btn ${colorButtonClasses[color]}`;
                btn.textContent = color;
                btn.onclick = () => checkAnswer(color, btn);
                optionsDiv.appendChild(btn);
            });
        }

        function checkAnswer(selectedColor, btnElement) {
            if (answerLocked || !gameActive) return;
            answerLocked = true;

            totalCount++;
            const messageDiv = document.getElementById('statusMessage');

            if (selectedColor === currentInkColor) {
                correctCount++;
                score += 10;
                messageDiv.textContent = '✓ Correct!';
                messageDiv.className = 'message correct';
                btnElement.style.opacity = '1';
                playCorrectSound();
            } else {
                score = Math.max(0, score - 2);
                messageDiv.textContent = `✗ Wrong! The color was ${currentInkColor}`;
                messageDiv.className = 'message incorrect';
                playWrongSound();
            }

            updateStats();
            setTimeout(nextQuestion, 300);
        }

        function nextQuestion() {
            if (gameActive) {
                generateQuestion();
            }
        }

        function updateStats() {
            document.getElementById('score').textContent = 'Score: ' + score;
            document.getElementById('correct').textContent = 'Correct: ' + correctCount;
        }

        function startTimer() {
            timeRemaining = 30;
            gameActive = true;
            timerInterval = setInterval(() => {
                timeRemaining--;
                const timerEl = document.getElementById('timer');
                timerEl.textContent = 'Time: ' + timeRemaining + 's';
                
                if (timeRemaining <= 10) {
                    timerEl.classList.add('warning');
                }
                if (timeRemaining <= 5) {
                    timerEl.classList.remove('warning');
                    timerEl.classList.add('danger');
                }

                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    gameActive = false;
                    answerLocked = true;
                    completeGame();
                }
            }, 1000);
        }

        function completeGame() {
            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'Time\'s Up!';
            document.getElementById('resultText').textContent = `You answered ${totalCount} questions and got ${correctCount} correct with a score of ${score}.`;
            modal.classList.add('show');

            const gameSession = {
                gameName: 'Stroop Effect',
                score: score,
                correctCount: correctCount,
                totalQuestions: totalCount,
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
            score = 0;
            correctCount = 0;
            totalCount = 0;
            answerLocked = false;
            gameActive = false;
            if (timerInterval) clearInterval(timerInterval);
            const timerEl = document.getElementById('timer');
            timerEl.classList.remove('warning', 'danger');
            updateStats();
            generateQuestion();
            startTimer();
        }

        document.getElementById('restartBtn').addEventListener('click', () => restartGame());

        // Initial setup
        generateQuestion();
        startTimer();
    </script>
</body>
</html>
