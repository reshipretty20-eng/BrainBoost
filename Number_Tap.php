<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Number Tap</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .game-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 30px 40px;
            margin-top: 40px;
            text-align: center;
        }
        .number-grid {
            display: grid;
            grid-template-columns: repeat(5, 60px);
            gap: 15px;
            justify-content: center;
            margin: 20px 0;
        }
        .number-btn {
            background: #4CAF50;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1.2em;
            padding: 18px 0;
            cursor: pointer;
            transition: background 0.2s;
        }
        .number-btn:disabled {
            background: #bbb;
            cursor: not-allowed;
        }
        .score {
            font-size: 1.1em;
            margin-bottom: 10px;
        }
        .start-btn {
            background: #2196F3;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1em;
            padding: 10px 30px;
            cursor: pointer;
            margin-top: 20px;
        }
    </style>
</head>
<body style="background: #1A1F24; min-height: 100vh; margin:0;">
    <button class="game-back-btn" onclick="window.history.back()" style="position: absolute; top: 25px; left: 25px; background: #23272f; color: #5EB3FF; border: none; border-radius: 6px; padding: 6px 18px; font-size: 16px; cursor: pointer;">← Back</button>
    <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; width: 100vw;">
        <div style="background: #23272f; border-radius: 12px; box-shadow: 0 2px 16px rgba(0,0,0,0.10); padding: 40px 30px 40px 30px; max-width: 480px; width: 100%; margin-top: 40px; margin-bottom: 40px; display: flex; flex-direction: column; align-items: center;">
            <div style="display: flex; flex-direction: column; align-items: center; margin-bottom: 18px;">
                <div style="font-size: 32px; background: #5EB3FF; color: #fff; border-radius: 8px; padding: 4px 14px; margin-bottom: 10px; font-weight: bold; letter-spacing: 2px;">1️⃣2️⃣3️⃣4️⃣</div>
                <div style="font-size: 2rem; font-weight: 700; color: #8bbcf7; margin-bottom: 2px;">Number Tap</div>
                <div style="font-size: 1rem; color: #c7d6ee; margin-bottom: 10px;">Tap numbers in order as fast as you can</div>
            </div>
            <div id="introCard" style="background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%); border-radius: 12px; padding: 25px; border: 1px solid rgba(94, 179, 255, 0.2); margin-bottom: 25px; text-align: center; width: 100%; max-width: 400px;">
                <p style="color: #E8EAED; font-size: 14px; margin-bottom: 20px;">Tap all numbers from 1 to 20 in order as fast as you can!</p>
                <div style="background: rgba(94, 179, 255, 0.1); padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #E8EAED;">
                    <strong>Speed Challenge</strong><br>
                    The timer starts when you tap the first number. Try to finish as fast as possible!
                </div>
                <button class="game-btn warning" id="startBtn" style="background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3); border: none; border-radius: 10px; font-size: 15px; font-weight: 600; padding: 14px 20px; cursor: pointer; transition: all 0.3s ease;">Start Game</button>
            </div>
            <div id="gameInfo" style="display:none; width:100%; margin-bottom: 20px; gap: 15px; justify-content: space-around; display: flex;">
                <div style="flex:1; background: #23272f; border-radius: 10px; padding: 18px 0; text-align: center; margin: 0 8px;">
                    <div style="color: #c7d6ee; font-size: 12px; font-weight: 700; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 1px;">TIME</div>
                    <div id="gameTime" style="color: #fff; font-size: 2rem; font-weight: 700;">0.00s</div>
                </div>
                <div style="flex:1; background: #23272f; border-radius: 10px; padding: 18px 0; text-align: center; margin: 0 8px;">
                    <div style="color: #c7d6ee; font-size: 12px; font-weight: 700; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 1px;">SCORE</div>
                    <div id="score" style="color: #fff; font-size: 2rem; font-weight: 700;">0</div>
                </div>
            </div>
            <div id="problemBox" style="display:none; background: #23272f; border-radius: 20px; padding: 32px 18px; border: 1px solid rgba(77, 163, 255, 0.2); margin-bottom: 25px; width: 100%; max-width: 400px; text-align: center;">
                <div class="number-grid" id="numberGrid" style="display: grid; grid-template-columns: repeat(5, 56px); gap: 14px; justify-content: center; margin: 0 auto;"></div>
            </div>
            <div id="message" style="color: #5EB3FF; font-size: 1.1rem; margin-bottom: 10px; min-height: 24px;"></div>
        </div>
        <!-- Session Complete Modal -->
        <div class="modal-overlay" id="sessionModal" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); display: none; align-items: center; justify-content: center; z-index: 1000; padding: 20px;">
            <div class="modal-content" style="background: #23272f; border-radius: 20px; padding: 40px 30px; text-align: center; max-width: 350px; width: 100%; border: 1px solid rgba(77, 163, 255, 0.2); box-shadow: 0 20px 60px rgba(0,0,0,0.7);">
                <div class="modal-icon" style="font-size: 60px; margin-bottom: 18px; color: #fff;">✓</div>
                <h2 class="modal-title" style="color: #fff; font-size: 2rem; font-weight: 700; margin-bottom: 24px;">Session Complete</h2>
                <div class="modal-stats" style="display: flex; gap: 15px; margin-bottom: 32px;">
                    <div class="modal-stat" style="flex: 1; background: rgba(77, 163, 255, 0.1); border: 1px solid rgba(77, 163, 255, 0.3); border-radius: 12px; padding: 16px;">
                        <div class="modal-stat-label" style="color: #c7d6ee; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">Final Time</div>
                        <div class="modal-stat-value" id="modalTime" style="color: #fff; font-size: 1.5rem; font-weight: 700;">0.00s</div>
                    </div>
                    <div class="modal-stat" style="flex: 1; background: rgba(77, 163, 255, 0.1); border: 1px solid rgba(77, 163, 255, 0.3); border-radius: 12px; padding: 16px;">
                        <div class="modal-stat-label" style="color: #c7d6ee; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">Score</div>
                        <div class="modal-stat-value" id="modalScore" style="color: #fff; font-size: 1.5rem; font-weight: 700;">0</div>
                    </div>
                </div>
                <div class="modal-actions" style="display: flex; gap: 12px; justify-content: center;">
                    <button class="modal-btn secondary" onclick="restartGame()" style="flex: 1; padding: 12px 0; border: 2px solid #5EB3FF; background: transparent; color: #fff; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer;">Try Again</button>
                    <button class="modal-btn primary" onclick="viewAnalysis()" style="flex: 1; padding: 12px 0; background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%); color: #1A1F24; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);">View Analysis</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        let numbers = [];
        let current = 1;
        let score = 0;
        let gameActive = false;
        let startTime = 0;
        let timerInterval = null;

        function shuffle(array) {
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
        }

        function startGame() {
            numbers = Array.from({length: 20}, (_, i) => i + 1);
            shuffle(numbers);
            current = 1;
            score = 0;
            gameActive = true;
            document.getElementById('score').textContent = '0';
            document.getElementById('gameTime').textContent = '0.00s';
            document.getElementById('message').textContent = '';
            document.getElementById('introCard').style.display = 'none';
            document.getElementById('gameInfo').style.display = 'flex';
            document.getElementById('problemBox').style.display = 'block';
            renderGrid();
            startTime = 0;
            if (timerInterval) clearInterval(timerInterval);
        }

        function renderGrid() {
            const grid = document.getElementById('numberGrid');
            grid.innerHTML = '';
            numbers.forEach(num => {
                const btn = document.createElement('button');
                btn.className = 'number-btn';
                btn.textContent = num;
                btn.disabled = !gameActive;
                btn.style.background = '#5EB3FF';
                btn.style.color = '#fff';
                btn.style.fontWeight = 'bold';
                btn.style.fontSize = '1.3rem';
                btn.style.border = 'none';
                btn.style.borderRadius = '8px';
                btn.style.padding = '18px 0';
                btn.style.cursor = 'pointer';
                btn.style.transition = 'background 0.2s';
                btn.onclick = () => handleTap(num, btn);
                grid.appendChild(btn);
            });
        }

        function handleTap(num, btn) {
            if (!gameActive) return;
            if (current === 1 && startTime === 0) {
                startTime = Date.now();
                timerInterval = setInterval(updateTimer, 30);
            }
            if (num === current) {
                btn.disabled = true;
                btn.style.background = '#888';
                score++;
                document.getElementById('score').textContent = score;
                current++;
                if (current > 20) {
                    gameActive = false;
                    if (timerInterval) clearInterval(timerInterval);
                    updateTimer();
                    showSessionModal();
                }
            } else {
                btn.style.background = '#e53935';
                setTimeout(() => {
                    btn.style.background = '#5EB3FF';
                }, 400);
            }
        }

        function showSessionModal() {
            const elapsed = startTime ? ((Date.now() - startTime) / 1000).toFixed(2) : '0.00';
            document.getElementById('modalTime').textContent = elapsed + 's';
            document.getElementById('modalScore').textContent = score;
            document.getElementById('sessionModal').style.display = 'flex';

            // Submit score to save_score.php for analysis
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `game_name=Number Tap&score=${score}&correct_answers=${score}&total_questions=20`
            })
            .then(response => response.json())
            .then(data => {
                // Optionally handle response
                // console.log('Score saved:', data);
            })
            .catch(error => {
                // Optionally handle error
                // console.error('Error saving score:', error);
            });
        }

        function restartGame() {
            document.getElementById('sessionModal').style.display = 'none';
            startGame();
        }

        function viewAnalysis() {
            window.location.href = 'analysis.php';
        }

        function updateTimer() {
            if (startTime === 0) {
                document.getElementById('gameTime').textContent = '0.00s';
                return;
            }
            let elapsed = (Date.now() - startTime) / 1000;
            document.getElementById('gameTime').textContent = elapsed.toFixed(2) + 's';
        }

        document.getElementById('startBtn').onclick = startGame;
        // Initial state
        document.getElementById('gameInfo').style.display = 'none';
        document.getElementById('problemBox').style.display = 'none';
    </script>
</body>
</html>
