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
    <title>Word Wrap - BrainBoost</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0F1419; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 20px; }
        .game-container { width: 100%; max-width: 900px; padding: 20px; display: flex; flex-direction: column; align-items: center; position: relative; background: #1A1F24; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); }
        .game-back-btn { position: absolute; top: 15px; left: 15px; background: transparent; border: none; color: #5EB3FF; font-size: 20px; cursor: pointer; padding: 10px; border-radius: 8px; transition: all 0.3s ease; z-index: 10; }
        .game-back-btn:hover { background: rgba(94, 179, 255, 0.1); }
        .game-header { color: #E8EAED; margin-bottom: 20px; text-align: center; }
        .game-title { font-size: 34px; font-weight: 700; margin-bottom: 8px; color: #E8EAED; }
        .game-subtitle { color: #E8EAED; }
        .stats { display: flex; gap: 14px; margin-bottom: 20px; color: #E8EAED; justify-content: center; flex-wrap: wrap; }
        .stats span { font-weight: 600; }
        .clue-box { background: rgba(77, 163, 255, 0.1); padding: 25px 30px; border-radius: 12px; border: 2px solid rgba(77, 163, 255, 0.3); margin-bottom: 20px; text-align: center; color: #E8EAED; max-width: 550px; margin-left: auto; margin-right: auto; }
        .clue-label { color: #E8EAED; font-size: 14px; margin-bottom: 8px; }
        .clue-text { font-size: 22px; font-weight: 600; color: #43e97b; }
        .word-display { background: linear-gradient(135deg, #2A3038 0%, #2A3038 100%); border: 2px solid rgba(94, 179, 255, 0.3); border-radius: 12px; padding: 35px; margin-bottom: 20px; text-align: center; font-size: 56px; font-weight: 700; color: #5EB3FF; letter-spacing: 12px; min-height: 140px; display: flex; align-items: center; justify-content: center; max-width: 550px; margin-left: auto; margin-right: auto; }
        .letter-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 20px; padding: 30px; background: linear-gradient(135deg, #2A3038 0%, #2A3038 100%); border: 1px solid rgba(94, 179, 255, 0.2); border-radius: 12px; max-width: 550px; margin-left: auto; margin-right: auto; }
        .letter-btn { width: 100%; aspect-ratio: 1; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); border: 2px solid rgba(94, 179, 255, 0.3); border-radius: 12px; color: #0F1419; font-size: 28px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; }
        .letter-btn:hover { background: linear-gradient(135deg, #4a5e73 0%, #354261 100%); border-color: rgba(77, 163, 255, 0.6); }
        .letter-btn.selected { background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); border-color: #5EB3FF; box-shadow: 0 0 20px rgba(94, 179, 255, 0.6); }
        .letter-btn.used { opacity: 0.4; cursor: not-allowed; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-bottom: 20px; }
        .action-btn { border: none; border-radius: 10px; padding: 12px 24px; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #0F1419; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 12px rgba(77, 163, 255, 0.3); }
        .action-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .action-btn.secondary { background: linear-gradient(135deg, #ff4d4d 0%, #d90429 100%); }
        .info-box { background: rgba(94, 179, 255, 0.1); border-left: 4px solid #5EB3FF; padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #E8EAED; }
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: #1A1F24; border: 2px solid #5EB3FF; border-radius: 16px; padding: 24px; width: min(430px, 90%); text-align: center; color: #E8EAED; }
        .modal-content h2 { margin-bottom: 14px; font-size: 24px; }
        .modal-actions { display: flex; justify-content: center; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
        .timer-display { font-size: 20px; font-weight: 700; color: #43e97b; padding: 8px 16px; background: rgba(67, 233, 123, 0.1); border-radius: 8px; border: 2px solid rgba(67, 233, 123, 0.3); }
        .lives-display { font-size: 20px; font-weight: 700; color: #ff6b6b; padding: 8px 16px; background: rgba(255, 107, 107, 0.1); border-radius: 8px; border: 2px solid rgba(255, 107, 107, 0.3); }
        @media (max-width: 768px) {
            .letter-grid { grid-template-columns: repeat(5, 1fr); gap: 11px; max-width: 450px; }
            .word-display { max-width: 450px; font-size: 40px; }
            .clue-box { max-width: 450px; }
            .game-title { font-size: 28px; }
        }
        @media (max-width: 480px) {
            .letter-grid { grid-template-columns: repeat(3, 1fr) !important; gap: 8px; padding: 16px; max-width: 300px !important; }
            .word-display { font-size: 28px; letter-spacing: 4px; max-width: 300px; padding: 20px; }
            .clue-box { max-width: 300px; }
            .game-title { font-size: 22px; }
            .game-subtitle { font-size: 13px; }
            .clue-text { font-size: 18px; }
            .stats { gap: 10px; font-size: 13px; }
            .action-btn { padding: 10px 16px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="window.location.href='index.php'">← Back</button>
    <div class="game-container">
        <div class="game-header">
            <div class="game-title">📝 Word Wrap</div>
            <div class="game-subtitle">Guess the word from the clue</div>
        </div>

        <div class="stats">
            <span id="round">Round: 1/10</span>
            <span id="score">Score: 0</span>
            <span id="accuracy">Accuracy: 0%</span>
            <span id="lives" class="lives-display">❤️❤️❤️</span>
        </div>

        <div class="info-box" id="infoBox">Select letters to spell the word that matches the clue!</div>

        <div class="clue-box">
            <div class="clue-label">CLUE:</div>
            <div class="clue-text" id="clue"></div>
        </div>

        <div class="word-display" id="wordDisplay"></div>

        <div class="letter-grid" id="letterGrid"></div>

        <div class="actions">
            <button class="action-btn secondary" id="clearBtn" onclick="clearSelection()">Clear</button>
            <button class="action-btn" id="submitBtn" disabled>Submit Answer</button>
        </div>
    </div>

    <div class="modal-overlay" id="resultModal">
        <div class="modal-content">
            <h2 id="resultTitle">Round Complete!</h2>
            <div class="stats-detail">Your Answer: <strong id="resultYour">-</strong></div>
            <div class="stats-detail">Correct Word: <strong id="resultCorrect">-</strong></div>
            <div class="stats-detail">Round Score: <strong id="resultScore">0</strong></div>
            <div class="stats-detail">Time Taken: <strong id="resultTime">0s</strong></div>
            <div class="modal-actions">
                <button class="action-btn" onclick="nextRound()">Next Round</button>
                <button class="action-btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        const wordDatabase = [
            { word: 'PYTHON', clue: 'Popular programming language' },
            { word: 'APPLE', clue: 'A red fruit' },
            { word: 'OCEAN', clue: 'Body of salt water' },
            { word: 'PIANO', clue: 'Musical instrument with keys' },
            { word: 'CASTLE', clue: 'Medieval fortress' },
            { word: 'FOREST', clue: 'Dense area with trees' },
            { word: 'GUITAR', clue: 'Six-stringed instrument' },
            { word: 'PUZZLE', clue: 'Brain teaser game' },
            { word: 'BRONZE', clue: 'Third place medal color' },
            { word: 'METEOR', clue: 'Space rock entering atmosphere' },
            { word: 'BUTTERFLY', clue: 'Colorful winged insect' },
            { word: 'MOUNTAIN', clue: 'Large elevated landform' },
            { word: 'ELEPHANT', clue: 'Large gray animal with trunk' },
            { word: 'RAINBOW', clue: 'Colorful arc after rain' },
            { word: 'DOLPHIN', clue: 'Intelligent sea mammal' },
            { word: 'VOLCANO', clue: 'Mountain that erupts lava' },
            { word: 'MAGNET', clue: 'Object that attracts metal' },
            { word: 'TELESCOPE', clue: 'Tool to view distant stars' },
            { word: 'COMPASS', clue: 'Navigation instrument with needle' },
            { word: 'FEATHER', clue: 'Light covering on birds' }
        ];

        let currentRound = 1;
        const totalRounds = 10;
        let score = 0;
        let totalCorrect = 0;
        let totalQuestions = 0;
        let lives = 3;
        let selectedLetters = [];
        let roundStartTime = 0;
        let currentWord = '';
        let currentClue = '';
        let availableLetters = [];

        function getRandomWord() {
            return wordDatabase[Math.floor(Math.random() * wordDatabase.length)];
        }

        function shuffleArray(arr) {
            return arr.sort(() => Math.random() - 0.5);
        }

        function generateRound() {
            selectedLetters = [];
            document.getElementById('submitBtn').disabled = true;

            const wordObj = getRandomWord();
            currentWord = wordObj.word;
            currentClue = wordObj.clue;

            document.getElementById('clue').textContent = currentClue;

            // Create letter grid with some extra distractor letters
            availableLetters = currentWord.split('');
            
            // Add 3-4 random distractor letters
            const alphabets = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');
            const usedLetters = new Set(availableLetters);
            const distractors = [];
            
            while (distractors.length < 3) {
                const randomLetter = alphabets[Math.floor(Math.random() * alphabets.length)];
                if (!usedLetters.has(randomLetter)) {
                    distractors.push(randomLetter);
                    usedLetters.add(randomLetter);
                }
            }

            const gridLetters = [...availableLetters, ...distractors].slice(0, 25);
            const shuffledLetters = shuffleArray(gridLetters);

            const letterGrid = document.getElementById('letterGrid');
            letterGrid.innerHTML = '';
            
            shuffledLetters.forEach((letter, index) => {
                const btn = document.createElement('button');
                btn.className = 'letter-btn';
                btn.textContent = letter;
                btn.onclick = () => selectLetter(index, letter, btn);
                letterGrid.appendChild(btn);
            });

            updateWordDisplay();
            roundStartTime = Date.now();
        }

        function selectLetter(index, letter, btn) {
            if (btn.classList.contains('used')) return;
            
            selectedLetters.push({ letter, index, btn });
            btn.classList.add('selected', 'used');
            updateWordDisplay();
            
            if (selectedLetters.length > 0) {
                document.getElementById('submitBtn').disabled = false;
            }
        }

        function clearSelection() {
            selectedLetters.forEach(item => {
                item.btn.classList.remove('selected', 'used');
            });
            selectedLetters = [];
            updateWordDisplay();
            document.getElementById('submitBtn').disabled = true;
        }

        function updateWordDisplay() {
            const display = selectedLetters.map(item => item.letter).join(' ');
            document.getElementById('wordDisplay').textContent = display || '_'.repeat(currentWord.length);
        }

        function submitAnswer() {
            calculateResults();
            nextRound();
        }
        
        function calculateResults() {
            const userAnswer = selectedLetters.map(item => item.letter).join('');
            const isCorrect = userAnswer === currentWord;

            const timeTaken = Math.round((Date.now() - roundStartTime) / 1000);
            let roundScore = 0;

            if (isCorrect) {
                roundScore = Math.max(10, Math.floor(1000 / (timeTaken + 1)));
                totalCorrect++;
                playCorrectSound();
            } else {
                lives--;
            }

            score += roundScore;
            totalQuestions++;
        }

        function playCorrectSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(1000, audioContext.currentTime + 0.1);
            oscillator.type = 'sine';
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        }

        function nextRound() {
            document.getElementById('resultModal').classList.remove('show');
            updateStats();
            
            if (lives <= 0) {
                setTimeout(() => endGame(), 500);
            } else if (currentRound < totalRounds) {
                currentRound++;
                generateRound();
            } else {
                setTimeout(() => endGame(), 500);
            }
        }

        function updateStats() {
            document.getElementById('round').textContent = `Round: ${currentRound}/${totalRounds}`;
            document.getElementById('score').textContent = `Score: ${score}`;
            const accuracy = totalQuestions > 0 ? Math.round((totalCorrect / totalQuestions) * 100) : 0;
            document.getElementById('accuracy').textContent = `Accuracy: ${accuracy}%`;
            document.getElementById('lives').textContent = '❤️'.repeat(Math.max(0, lives));
        }

        function endGame() {
            const accuracy = totalQuestions > 0 ? Math.round((totalCorrect / totalQuestions) * 100) : 0;
            
            const modal = document.getElementById('resultModal');
            document.getElementById('resultTitle').textContent = 'Game Complete!';
            document.getElementById('resultYour').textContent = totalCorrect + '/' + totalQuestions;
            document.getElementById('resultCorrect').textContent = accuracy + '%';
            document.getElementById('resultScore').textContent = score;
            document.getElementById('resultTime').textContent = 'Final Score';

            const actions = document.querySelector('.modal-actions');
            actions.innerHTML = `
                <button class="action-btn" onclick="location.reload()">Play Again</button>
                <button class="action-btn" onclick="window.location.href='analysis.php'">View Analysis</button>
            `;
            modal.classList.add('show');

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_name=Word Wrap&score=${score}&correct_answers=${totalCorrect}&total_questions=${totalQuestions}`
            })
            .catch(err => console.error('Save error:', err));
        }

        document.getElementById('submitBtn').addEventListener('click', submitAnswer);

        // Initialize game
        updateStats();
        generateRound();
    </script>
</body>
</html>
