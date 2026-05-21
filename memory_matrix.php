<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Memory Matrix - BrainBoost</title>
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
            background: #0F1419;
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

        .game-header {
            margin-top: 20px;
            margin-bottom: 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            gap: 15px;
        }

        .header-top {
            display: flex;
            width: 100%;
            justify-content: space-between;
            align-items: flex-start;
        }

        .header-left {
            flex: 1;
        }

        .header-right {
            text-align: right;
            padding: 8px 12px;
            background: rgba(77, 163, 255, 0.1);
            border: 1px solid rgba(77, 163, 255, 0.3);
            border-radius: 8px;
            color: #5EB3FF;
            font-size: 13px;
            font-weight: 600;
        }

        .difficulty-badge {
            display: inline-block;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #E8EAED;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            flex: 1;
        }

        .game-subtitle {
            color: #E8EAED;
            font-size: 15px;
        }

        /* Intro card for instructions */
        .intro-card {
            background: #2A3038;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(77, 163, 255, 0.2);
            margin-bottom: 30px;
            text-align: center;
            width: 100%;
        }

        .intro-card p {
            color: #E8EAED;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .adaptive-difficulty {
            background: rgba(77, 163, 255, 0.1);
            border: 1px solid rgba(77, 163, 255, 0.3);
            border-radius: 12px;
            padding: 16px;
            margin-top: 20px;
        }

        .adaptive-difficulty-title {
            color: #E8EAED;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .adaptive-difficulty-text {
            color: #E8EAED;
            font-size: 12px;
            line-height: 1.5;
        }

        .game-back-btn {
            align-self: flex-start;
            margin-left: 20px;
            margin-top: 15px;
            background: transparent;
            border: none;
            color: #5EB3FF;
            font-size: 20px;
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: absolute;
            top: 15px;
            left: 15px;
            z-index: 10;
        }

        .game-back-btn:hover {
            background: rgba(77, 163, 255, 0.1);
        }

        .game-info-card {
            flex: 1;
            background: linear-gradient(135deg, #1A1F24 0%, #1A1F24 100%);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            border: 1px solid rgba(77, 163, 255, 0.2);
        }

        .game-info-label {
            color: #E8EAED;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .game-info-value {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
        }

        .game-status {
            color: #E8EAED;
            font-size: 14px;
            margin-bottom: 20px;
            height: 20px;
            min-height: 20px;
        }

        .game-status.success {
            color: #E8EAED;
        }

        .game-status.error {
            color: #E8EAED;
        }

        .game-info {
            display: none;
            justify-content: space-between;
            width: 100%;
            margin-bottom: 30px;
            gap: 15px;
        }

        .game-info.active {
            display: flex;
        }

        .grid {
            display: grid;
            gap: 12px;
            width: 100%;
            height: 100%;
        }

        .grid.grid-3x3 {
            grid-template-columns: repeat(3, 1fr);
        }

        .grid.grid-4x4 {
            grid-template-columns: repeat(4, 1fr);
        }

        .grid.grid-5x5 {
            grid-template-columns: repeat(5, 1fr);
        }

        .grid-box {
            aspect-ratio: 1;
            background: linear-gradient(135deg, #1A1F24 0%, #1A1F24 100%);
            border: 2px solid rgba(77, 163, 255, 0.3);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.1s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .grid-box:hover {
            background: linear-gradient(135deg, #4a5e73 0%, #354261 100%);
            border-color: rgba(77, 163, 255, 0.6);
        }

        .grid-box.active {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border-color: #5EB3FF;
            box-shadow: 0 0 20px rgba(77, 163, 255, 0.6);
        }

        .grid-box.selected {
            background: linear-gradient(135deg, #4A9FFF 0%, #5a0a99 100%);
            border-color: #4A9FFF;
            transform: scale(0.95);
        }

        .grid-box.error {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            border-color: #ff6b6b;
            box-shadow: 0 0 20px rgba(255, 107, 107, 0.6);
        }

        .grid-container {
            background: linear-gradient(135deg, #1A1F24 0%, #1A1F24 100%);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(77, 163, 255, 0.2);
            margin-bottom: 25px;
            width: 100%;
            max-width: 380px;
            aspect-ratio: 1;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .grid-container.active {
            display: flex;
        }

        .game-controls .game-btn {
            max-width: 200px;
        }

        .game-btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 10px;
            color: #E8EAED;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .game-controls {
            display: flex;
            gap: 12px;
            width: 100%;
            justify-content: center;
        }

        .game-controls:not(.active) {
            justify-content: center;
        }

        .game-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #5EB3FF;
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
            background: #1A1F24;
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
            color: #5EB3FF;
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
            box-shadow: 0 10px 25px rgba(77, 163, 255, 0.3);
        }

        .modal-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .modal-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #5EB3FF;
        }

        .modal-btn.secondary:hover {
            background: rgba(77, 163, 255, 0.1);
            border-color: rgba(77, 163, 255, 0.6);
        }

        @media (max-width: 480px) {
            .modal-content {
                padding: 30px 20px;
            }

            .modal-title {
                font-size: 24px;
            }

            .modal-icon {
                font-size: 60px;
            }

            .modal-stat-value {
                font-size: 28px;
            }

            /* Mobile responsive adjustments */
            body {
                padding: 10px;
            }

            .game-back-btn {
                top: 10px;
                left: 10px;
                font-size: 18px;
                padding: 8px;
            }

            .game-container {
                padding: 10px;
                max-width: 100%;
                padding-top: 40px; /* Add top padding to avoid overlap with back button */
            }

            .game-header {
                margin-top: 0;
                margin-bottom: 20px;
            }

            .game-title {
                font-size: 22px;
            }

            .header-right {
                font-size: 11px;
                padding: 5px 8px;
            }

            .difficulty-badge {
                font-size: 10px;
                padding: 5px 10px;
            }

            .grid-container {
                padding: 15px;
                max-width: 100%;
                max-height: 70vh;
                aspect-ratio: unset;
                height: auto;
            }

            .grid {
                gap: 6px;
                max-width: 100%;
                aspect-ratio: 1;
                margin: 0 auto;
            }

            .grid-box {
                font-size: 14px;
                min-height: 35px;
                min-width: 35px;
                aspect-ratio: 1;
            }

            .intro-card {
                padding: 20px 15px;
                margin-bottom: 20px;
            }

            .intro-card p {
                font-size: 13px;
                margin-bottom: 20px;
            }

            .adaptive-difficulty {
                padding: 10px;
                margin-top: 15px;
            }

            .adaptive-difficulty-text {
                font-size: 10px;
            }

            .game-info {
                margin-bottom: 20px;
                gap: 10px;
            }

            .game-info-card {
                padding: 10px;
                flex: 1;
            }

            .game-info-label {
                font-size: 10px;
                margin-bottom: 6px;
            }

            .game-info-value {
                font-size: 18px;
            }

            .game-status {
                font-size: 13px;
                margin-bottom: 15px;
            }

            .game-controls {
                gap: 8px;
                margin-top: 10px;
            }

            .game-btn {
                padding: 10px 14px;
                font-size: 13px;
                max-width: none;
            }
        }

        @media (max-width: 768px) and (min-width: 481px) {
            /* Tablet responsive adjustments */
            .game-back-btn {
                top: 15px;
                left: 15px;
            }

            .game-container {
                padding: 20px;
                padding-top: 50px; /* Add top padding for back button */
            }

            .grid-container {
                max-width: 400px;
                padding: 25px;
            }

            .grid {
                gap: 10px;
            }

            .grid-box {
                min-height: 45px;
                min-width: 45px;
                font-size: 18px;
            }

            .game-title {
                font-size: 26px;
            }

            .intro-card {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <button class="game-back-btn" onclick="goBack()">← Back</button>
    <div class="game-container">
        <!-- Main Header with Score Badge -->
        <div class="game-header">
            <div class="header-top">
                <div class="header-left">
                    <div class="game-title">🧩 Memory Matrix</div>
                </div>
                <div class="header-right" id="scoreDisplay">Score 0</div>
            </div>
            <div class="difficulty-badge" id="difficultyBadge">Normal (3x3)</div>
        </div>

        <!-- Intro Card -->
        <div class="intro-card" id="introCard">
            <p>A sequence of tiles will light up. Memorize the order and repeat it back.</p>
            <div class="adaptive-difficulty">
                <div class="adaptive-difficulty-title">Adaptive Difficulty</div>
                <div class="adaptive-difficulty-text">The grid grows larger (up to 5x5) and faster as you progress levels.</div>
            </div>
        </div>

        <!-- Game Info (hidden until game starts) -->
        <div class="game-info" id="gameInfo">
            <div class="game-info-card">
                <div class="game-info-label">Level</div>
                <div class="game-info-value" id="gameLevel">1</div>
            </div>
            <div class="game-info-card">
                <div class="game-info-label">Score</div>
                <div class="game-info-value" id="gameScore">0</div>
            </div>
            <div class="game-info-card">
                <div class="game-info-label">Sequence</div>
                <div class="game-info-value" id="sequenceLength">3</div>
            </div>
        </div>

        <div class="game-status" id="gameStatus"></div>

        <!-- Game Grid (hidden until game starts) -->
        <div class="grid-container" id="gridContainer">
            <div class="grid" id="gameGrid"></div>
        </div>

        <!-- Game Controls -->
        <div class="game-controls" id="gameControls">
            <button class="game-btn primary" id="startBtn" onclick="startTraining()">Start Training</button>
            <button class="game-btn secondary" onclick="goBack()">Quit</button>
        </div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <div class="modal-icon" id="modalIcon">❌</div>
            <h2 class="modal-title" id="modalTitle">Session Complete</h2>
            
            <div class="modal-stats">
                <div class="modal-stat">
                    <div class="modal-stat-label">Final Score</div>
                    <div class="modal-stat-value" id="modalScore">0</div>
                </div>
                <div class="modal-stat">
                    <div class="modal-stat-label">Level Reached</div>
                    <div class="modal-stat-value" id="modalLevel">1</div>
                </div>
            </div>

            <div class="modal-actions">
                <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
                <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>
            </div>
        </div>
    </div>

    <script>
        // Memory Matrix Game State
        let memoryGameState = {
            gridSize: 3,
            sequence: [],
            userSequence: [],
            level: 1,
            score: 0,
            speed: 600,
            gameActive: false,
            sequenceLength: 3
        };

        function initializeGrid() {
            const gridEl = document.getElementById('gameGrid');
            gridEl.innerHTML = '';
            
            const gridClass = `grid-${memoryGameState.gridSize}x${memoryGameState.gridSize}`;
            gridEl.className = `grid ${gridClass}`;

            const totalBoxes = memoryGameState.gridSize * memoryGameState.gridSize;
            for (let i = 0; i < totalBoxes; i++) {
                const box = document.createElement('div');
                box.className = 'grid-box';
                box.setAttribute('data-index', i);
                box.onclick = () => handleBoxClick(i);
                gridEl.appendChild(box);
            }
        }

        function updateGameInfo() {
            document.getElementById('gameLevel').textContent = memoryGameState.level;
            document.getElementById('gameScore').textContent = memoryGameState.score;
            document.getElementById('scoreDisplay').textContent = `Score ${memoryGameState.score}`;
            document.getElementById('sequenceLength').textContent = memoryGameState.sequence.length;
            
            // Update difficulty badge
            const diffText = `${memoryGameState.gridSize}x${memoryGameState.gridSize} • Level ${memoryGameState.level}`;
            document.getElementById('difficultyBadge').textContent = diffText;
        }

        function updateStatus(text, type = 'normal') {
            const statusEl = document.getElementById('gameStatus');
            statusEl.textContent = text;
            statusEl.className = 'game-status';
            if (type === 'success') statusEl.classList.add('success');
            if (type === 'error') statusEl.classList.add('error');
        }

        function updateGridAndSequence() {
            const level = memoryGameState.level;
            
            // Determine grid size and sequence length based on level
            if (level >= 7) {
                memoryGameState.gridSize = 5;
                memoryGameState.sequenceLength = 5;
            } else if (level >= 4) {
                memoryGameState.gridSize = 4;
                memoryGameState.sequenceLength = level >= 6 ? 5 : 4;
            } else if (level >= 3) {
                memoryGameState.gridSize = 3;
                memoryGameState.sequenceLength = 4;
            } else {
                memoryGameState.gridSize = 3;
                memoryGameState.sequenceLength = 3;
            }

            // Increase speed as level increases
            memoryGameState.speed = Math.max(300, 600 - (level * 30));

            // Reinitialize grid if grid size changed
            const previousGridSize = parseInt(document.getElementById('gameGrid').className.match(/grid-(\d)x/)?.[1]) || 3;
            if (previousGridSize !== memoryGameState.gridSize) {
                initializeGrid();
            }
        }

        // Start training - hide intro and begin session
        function startTraining() {
            // Hide intro card
            document.getElementById('introCard').style.display = 'none';
            // Show game UI
            document.getElementById('gameInfo').classList.add('active');
            document.getElementById('gridContainer').classList.add('active');
            // Update button to say "Quit" only
            document.getElementById('startBtn').style.display = 'none';
            
            // Initialize and start the sequence
            initializeGrid();
            updateGameInfo();
            playSequence();
        }

        function playSequence() {
            // Add new random tiles until sequence reaches required length
            while (memoryGameState.sequence.length < memoryGameState.sequenceLength) {
                const nextIndex = Math.floor(Math.random() * (memoryGameState.gridSize * memoryGameState.gridSize));
                memoryGameState.sequence.push(nextIndex);
            }

            memoryGameState.gameActive = false;
            memoryGameState.userSequence = [];

            updateGameInfo();
            updateStatus(`Watching sequence... (${memoryGameState.sequence.length}/${memoryGameState.sequenceLength})`);

            setTimeout(() => {
                playSequenceAnimation();
            }, 500);
        }

        function playSequenceAnimation() {
            let delay = 0;
            const boxes = document.querySelectorAll('.grid-box');

            memoryGameState.sequence.forEach((index) => {
                setTimeout(() => {
                    boxes[index].classList.add('active');
                    setTimeout(() => {
                        boxes[index].classList.remove('active');
                    }, 300);
                }, delay);
                delay += memoryGameState.speed;
            });

            setTimeout(() => {
                memoryGameState.gameActive = true;
                updateStatus('Your turn! Click the boxes in order');
            }, delay + 300);
        }

        function handleBoxClick(index) {
            if (!memoryGameState.gameActive) return;

            const box = document.querySelector(`[data-index="${index}"]`);
            box.classList.add('selected');

            setTimeout(() => {
                box.classList.remove('selected');
            }, 100);

            memoryGameState.userSequence.push(index);

            // Check if correct
            if (memoryGameState.sequence[memoryGameState.userSequence.length - 1] !== index) {
                gameOver();
                return;
            }

            // Check if completed sequence
            if (memoryGameState.userSequence.length === memoryGameState.sequence.length) {
                memoryGameState.gameActive = false;
                memoryGameState.score += 10;
                memoryGameState.level++;
                memoryGameState.userSequence = [];
                
                updateGameInfo();
                updateStatus(`✓ Level ${memoryGameState.level}!`, 'success');
                updateGridAndSequence();
                
                // If level exceeds 7, end game
                if (memoryGameState.level > 7) {
                    gameOver();
                    return;
                }
                // Reset sequence for new level and play next sequence after a short delay
                memoryGameState.sequence = [];
                setTimeout(() => {
                    playSequence();
                }, 1000);
            }
        }

        function gameOver() {
            memoryGameState.gameActive = false;
            const boxes = document.querySelectorAll('.grid-box');
            
            // Show error on wrong box
            boxes.forEach(box => {
                if (parseInt(box.getAttribute('data-index')) === memoryGameState.userSequence[memoryGameState.userSequence.length - 1]) {
                    box.classList.add('error');
                    setTimeout(() => {
                        box.classList.remove('error');
                    }, 500);
                }
            });

            updateStatus(`❌ Game Over! Final Score: ${memoryGameState.score}`, 'error');
            
            // Calculate accuracy
            const accuracy = memoryGameState.level === 1 ? 0 : Math.round(((memoryGameState.level - 1) / memoryGameState.level) * 100);
            
            // Store game session data
            const gameSession = {
                gameName: 'Memory Matrix',
                score: memoryGameState.score,
                level: memoryGameState.level,
                accuracy: accuracy,
                timestamp: Date.now(),
                gridSize: memoryGameState.gridSize
            };

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=${encodeURIComponent(gameSession.gameName)}&score=${gameSession.score}`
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

            // Show session complete modal after a delay
            setTimeout(() => {
                showSessionCompleteModal();
            }, 800);
        }

        function showSessionCompleteModal() {
            // Show red X icon for game over
            document.getElementById('modalIcon').textContent = '❌';
            document.getElementById('modalIcon').style.color = '#ff6b6b';
            document.getElementById('modalTitle').textContent = 'Session Complete';
            document.getElementById('modalScore').textContent = memoryGameState.score;
            document.getElementById('modalLevel').textContent = memoryGameState.level;
            document.getElementById('sessionModal').classList.add('show');
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            // Reset UI to intro state
            document.getElementById('introCard').style.display = 'block';
            document.getElementById('gameInfo').classList.remove('active');
            document.getElementById('gridContainer').classList.remove('active');
            document.getElementById('startBtn').style.display = 'flex';
            
            // Reset game state
            memoryGameState.level = 1;
            memoryGameState.score = 0;
            memoryGameState.sequence = [];
            memoryGameState.userSequence = [];
            memoryGameState.gridSize = 3;
            memoryGameState.sequenceLength = 3;
            memoryGameState.speed = 600;
            
            updateGameInfo();
            document.getElementById('difficultyBadge').textContent = 'Normal (3x3)';
        }

        function goBack() {
            // Go back to the previous page (index.php)
            window.history.back();
        }

        function viewAnalysis() {
            // Go to analysis page
            window.location.href = 'analysis.php';
        }

        // Initialize on load
        window.addEventListener('load', () => {
            // Grid will be initialized when user clicks "Start Training"
            updateGameInfo();
        });
    </script>
</body>
</html>
