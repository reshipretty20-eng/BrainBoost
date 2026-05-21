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
    <title>Logic Navigator - BrainBoost</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1A1F24;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 20px;
        }
        .game-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .game-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .timer {
            color: #5EB3FF;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .question-box {
            background: #2A3038;
            border-radius: 16px;
            padding: 30px 20px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 30px;
            width: 100%;
            text-align: center;
        }
        .question {
            color: #E8EAED;
            font-size: 20px;
            margin-bottom: 20px;
        }
        .answer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        .answer-btn {
            background: linear-gradient(135deg, #2A3038 0%, #1A1F24 100%);
            border: 2px solid rgba(94, 179, 255, 0.3);
            border-radius: 12px;
            padding: 20px;
            color: #E8EAED;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .answer-btn:hover {
            background: linear-gradient(135deg, #3a4a58 0%, #2a3a48 100%);
            border-color: rgba(94, 179, 255, 0.6);
            transform: translateY(-2px);
        }
        .answer-btn.correct {
            background: linear-gradient(135deg, #a0d468 0%, #7fb069 100%);
            border-color: #a0d468;
            color: #E8EAED;
        }
        .answer-btn.incorrect {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            border-color: #ff6b6b;
            color: #E8EAED;
        }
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
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            max-width: 400px;
            width: 100%;
            border: 1px solid rgba(77, 163, 255, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.7);
        }
        .modal-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
        }
        .modal-stat {
            background: rgba(77, 163, 255, 0.1);
            border: 1px solid rgba(77, 163, 255, 0.3);
            border-radius: 12px;
            padding: 20px;
            color: #E8EAED;
            font-size: 18px;
            margin-bottom: 20px;
        }
        .modal-btn {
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
        .modal-btn.secondary {
            background: transparent;
            border: 2px solid rgba(77, 163, 255, 0.3);
            color: #E8EAED;
        }
    </style>
</head>
<body>
    <a href="index.php" style="color:#5EB3FF; text-decoration:none; font-size:22px; position:fixed; top:24px; left:38px; z-index:1001;">&larr; Back</a>
    <div class="game-container">
        <div class="game-title">Logic Navigator</div>
        <div class="timer" id="timer">Time: 30s</div>
        <div class="question-box">
            <div class="question" id="question"></div>
            <div class="answer-grid" id="answerGrid"></div>
        </div>
    </div>

    <!-- Session Complete Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal-content">
            <h2 class="modal-title">Session Complete</h2>
            <div class="modal-stat" id="modalScore">Score: 0</div>
            <div class="modal-stat" id="modalCorrect">Correct: 0</div>
            <button class="modal-btn secondary" onclick="restartGame()">Try Again</button>
            <button class="modal-btn primary" onclick="viewAnalysis()">View Analysis</button>
        </div>
    </div>

    <script>
        // Sample spatial logic questions
        const questions = [
            { q: 'Which shape completes the pattern? ◼ ◻ ◼ ◻ ?', options: ['◼', '◻', '▲', '●'], answer: '◼' },
            { q: 'Which direction is opposite of North?', options: ['South', 'East', 'West', 'Up'], answer: 'South' },
            { q: 'Which comes next? ▲ ▼ ▲ ▼ ?', options: ['▲', '▼', '◼', '●'], answer: '▲' },
            { q: 'Which is a mirror image of b?', options: ['d', 'q', 'p', 'b'], answer: 'd' },
            { q: 'Which is the odd one out? ◼ ◼ ◼ ▲', options: ['◼', '▲', '●', '◻'], answer: '▲' },
            { q: 'Which comes next? → ↑ → ↑ ?', options: ['→', '↑', '↓', '←'], answer: '→' },
            { q: 'Which is a rotation of L?', options: ['Γ', 'L', 'T', '7'], answer: 'Γ' },
            { q: 'Which is the odd one out? ● ● ● ◻', options: ['●', '◻', '▲', '◼'], answer: '◻' },
            { q: 'Which comes next? ◻ ◼ ◻ ◼ ?', options: ['◻', '◼', '▲', '●'], answer: '◻' },
            { q: 'Which is a rotation of T?', options: ['⊥', 'T', 'Γ', 'L'], answer: '⊥' }
        ];

        let timer = 30;
        let score = 0;
        let correct = 0;
        let current = 0;
        let interval = null;
        let canAnswer = true;

        function shuffle(array) {
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
            return array;
        }

        function showQuestion() {
            if (current >= questions.length || timer <= 0) {
                endSession();
                return;
            }
            canAnswer = true;
            document.getElementById('question').textContent = questions[current].q;
            const shuffled = shuffle([...questions[current].options]);
            document.getElementById('answerGrid').innerHTML = shuffled.map(opt =>
                `<button class="answer-btn" onclick="checkAnswer(this, '${opt.replace(/'/g, "\\'")}')">${opt}</button>`
            ).join('');
        }

        function checkAnswer(btn, selected) {
            if (!canAnswer) return;
            canAnswer = false;
            const correctAns = questions[current].answer;
            const buttons = document.querySelectorAll('.answer-btn');
            if (selected === correctAns) {
                score += 20;
                correct++;
                btn.classList.add('correct');
            } else {
                timer = Math.max(0, timer - 2);
                btn.classList.add('incorrect');
                // highlight correct
                buttons.forEach(b => {
                    if (b.textContent === correctAns) b.classList.add('correct');
                });
            }
            buttons.forEach(b => b.disabled = true);
            setTimeout(() => {
                current++;
                showQuestion();
            }, 900);
        }

        function updateTimer() {
            document.getElementById('timer').textContent = `Time: ${timer}s`;
            if (timer <= 0) {
                endSession();
            }
        }

        function startTimer() {
            interval = setInterval(() => {
                timer--;
                updateTimer();
                if (timer <= 0) {
                    clearInterval(interval);
                    endSession();
                }
            }, 1000);
        }

        function endSession() {
            clearInterval(interval);
            document.getElementById('modalScore').textContent = `Score: ${score}`;
            document.getElementById('modalCorrect').textContent = `Correct: ${correct}`;
            document.getElementById('sessionModal').classList.add('show');

            // Save score to database
            fetch('save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_name=Logic Navigator&score=${score}&correct_answers=${correct}&total_questions=${current}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Failed to save score:', data.message);
                }
            })
            .catch(error => {
                console.error('Error saving score:', error);
            });

            // Store in localStorage for analysis page
            localStorage.setItem('lastGameSession', JSON.stringify({
                gameName: 'Logic Navigator',
                score,
                correctCount: correct,
                totalQuestions: current
            }));
        }

        function restartGame() {
            document.getElementById('sessionModal').classList.remove('show');
            timer = 30;
            score = 0;
            correct = 0;
            current = 0;
            canAnswer = true;
            updateTimer();
            showQuestion();
            startTimer();
        }

        function viewAnalysis() {
            window.location.href = 'analysis.php';
        }

        window.addEventListener('load', () => {
            updateTimer();
            showQuestion();
            startTimer();
        });
    </script>
</body>
</html>