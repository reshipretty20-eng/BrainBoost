<!DOCTYPE html>
<html lang="en">
    <link rel="icon" type="image/png" href="logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Analysis - BrainBoost</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php
    session_start();
    include 'conn.php';

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $userName = $_SESSION['user_name'];

    // Fetch all game scores for this user
    $stmt = $conn->prepare("SELECT game_name, score, timestamp, correct_answers, total_questions, avg_reaction_time FROM game_scores WHERE user_id = ? ORDER BY timestamp DESC LIMIT 100");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $gameScores = [];
    while ($row = $result->fetch_assoc()) {
        $gameScores[] = $row;
    }
    $stmt->close();

    // Fetch scores per game by session for progress graph
    $stmt = $conn->prepare("SELECT game_name, timestamp, score FROM game_scores WHERE user_id = ? ORDER BY timestamp DESC LIMIT 50");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $sessionScores = [];
    while ($row = $result->fetch_assoc()) {
        $sessionScores[] = $row;
    }
    $stmt->close();
    // Reverse to show chronologically
    $sessionScores = array_reverse($sessionScores);

    // Calculate totals
    $totalScore = array_sum(array_column($gameScores, 'score'));
    $sessionCount = count(array_unique(array_column($gameScores, 'timestamp')));
    $coachInsight = '';
    if (count($gameScores) > 0) {
        $latest = $gameScores[0];
        $gameName = $latest['game_name'];
        $score = $latest['score'];
        $timestamp = $latest['timestamp'];
        $level = $score > 0 ? ceil($score / 10) : 1;
        $avgReactionTime = 0;
        $targetsHit = 0;
        // Real accuracy and correct count for Speed Match
        if ($gameName === 'Speed Match' || $gameName === 'Mental Math') {
            $correctCount = isset($latest['correct_answers']) ? $latest['correct_answers'] : 0;
            $totalQuestions = isset($latest['total_questions']) ? $latest['total_questions'] : 0;
            $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
        } elseif ($gameName === 'Word Wizard') {
            $correctCount = isset($latest['correct_answers']) ? $latest['correct_answers'] : 0;
            $totalQuestions = isset($latest['total_questions']) ? $latest['total_questions'] : 0;
            $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
        } else if ($gameName === 'Crowd Counter') {
            // Coach insight for Crowd Counter (subitizing) in Speed Match style
            $correctCount = $score;
            $maxPossible = 30; // 30 seconds, 1 question per second
            $accuracy = $maxPossible > 0 ? round(($score / $maxPossible) * 100) : 0;
            if ($accuracy >= 90) {
                $strength = "Your $accuracy% accuracy shows excellent instant counting (subitizing) and visual estimation. You quickly recognized dot groups and made correct judgments under time pressure.";
                $focus = "Keep building streaks by maintaining both speed and precision. Try to push your accuracy even higher for perfect rounds.";
                $proTip = "Look for familiar patterns (like dice or dominoes) and trust your first impression. This systematic approach helps you subitize faster and more accurately.";
            } elseif ($accuracy >= 60) {
                $strength = "Your $accuracy% accuracy shows good subitizing and quick decision-making. You made many correct judgments, but there's room to improve consistency.";
                $focus = "Focus on slowing down just enough to avoid mistakes. Balancing speed and accuracy will help you boost your score.";
                $proTip = "Before answering, quickly scan for clusters or rows. Mentally break the dots into smaller groups and add them up quickly.";
            } else {
                $strength = "Your $accuracy% accuracy shows you are developing subitizing skills, but accuracy needs improvement. Mistakes are a learning opportunity.";
                $focus = "Focus on accuracy first. Take a moment to look for groups or patterns before answering. Speed will come with practice.";
                $proTip = "Practice identifying one key group or pattern before making your choice. This will help you avoid common mistakes and improve your accuracy.";
            }
            $coachInsight = [
                'main' => "You demonstrated strong instant counting with a final score of $score, correctly answering $correctCount dot groups with $accuracy% accuracy in 30 seconds. Your quick visual estimation and decision-making reflect your current cognitive processing abilities.",
                'strength' => $strength,
                'focus' => $focus,
                'proTip' => $proTip
            ];
        } else {
            $correctCount = $score > 0 ? $score / 10 : 0;
            $accuracy = 100; // Placeholder for other games
        }

        // Coach insight logic
        switch ($gameName) {
                        case 'Number Tap':
                            $main = "You played Number Tap and scored $score. This game builds your speed, accuracy, and attention to sequence.";
                            if ($score >= 10) {
                                $strength = "Excellent sequencing and reaction speed! You tapped numbers in order with great accuracy.";
                                $focus = "Challenge yourself to beat your best time and maintain accuracy.";
                                $proTip = "Scan the grid for the next number while tapping the current one to save time.";
                            } elseif ($score >= 5) {
                                $strength = "Good job! Your number sequencing skills are improving.";
                                $focus = "Focus on accuracy first, then increase your tapping speed.";
                                $proTip = "Try to memorize the positions of several numbers ahead to tap faster.";
                            } else {
                                $strength = "You are developing your sequencing and attention skills. Keep practicing!";
                                $focus = "Focus on finding the next number without rushing to avoid mistakes.";
                                $proTip = "Practice with smaller grids, then increase the size as you improve.";
                            }
                            $coachInsight = [
                                'main' => $main,
                                'strength' => $strength,
                                'focus' => $focus,
                                'proTip' => $proTip
                            ];
                            break;
            case 'Color Memory':
                $main = "You played Color Memory and scored $score. This game builds your sequence memory and attention to detail.";
                if ($score >= 80) {
                    $strength = "Excellent visual memory! You remembered long color sequences with high accuracy.";
                    $focus = "Keep practicing to push your memory span even further.";
                    $proTip = "Try to create a story or pattern with the colors to help recall longer sequences.";
                } elseif ($score >= 40) {
                    $strength = "Good job! Your memory for color sequences is improving.";
                    $focus = "Focus on chunking colors into groups for easier recall.";
                    $proTip = "Repeat the sequence in your mind as you see it, and visualize the pattern on the grid.";
                } else {
                    $strength = "You are building your memory skills. Every attempt helps your brain grow.";
                    $focus = "Start by focusing on the first few colors, then gradually try to remember more each round.";
                    $proTip = "Practice with fewer colors, then add more as you improve.";
                }
                $coachInsight = [
                    'main' => $main,
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Shape Shifter':
                $main = "You played Shape Shifter and scored $score. This game trains your ability to spot differences and think visually.";
                if ($score >= 8) {
                    $strength = "Excellent visual discrimination! You quickly found the odd shape in most rounds.";
                    $focus = "Challenge yourself with faster rounds or more complex shapes.";
                    $proTip = "Scan the grid for unique features—color, corners, or size—to spot the odd one out faster.";
                } elseif ($score >= 4) {
                    $strength = "Good progress! Your attention to detail is improving.";
                    $focus = "Take a moment to compare each shape before making your choice.";
                    $proTip = "Look for the most obvious difference first, then check for subtler changes.";
                } else {
                    $strength = "You are developing your visual comparison skills. Keep practicing!";
                    $focus = "Focus on one row or column at a time to avoid missing differences.";
                    $proTip = "Practice with fewer shapes, then increase the number as you get better.";
                }
                $coachInsight = [
                    'main' => $main,
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Word Bridge':
                $main = "You played Word Bridge and scored $score. This game builds your verbal reasoning and word association skills.";
                if ($score >= 8) {
                    $strength = "Excellent word association! You made strong logical connections between words.";
                    $focus = "Challenge yourself with more difficult word pairs for even better results.";
                    $proTip = "Think of common phrases or compound words that link the two given words.";
                } elseif ($score >= 4) {
                    $strength = "Good job! Your ability to connect words is improving.";
                    $focus = "Take your time to think of all possible bridges before answering.";
                    $proTip = "Say the two words aloud and listen for a word that fits naturally between them.";
                } else {
                    $strength = "You are developing your word association skills. Keep practicing!";
                    $focus = "Focus on the meaning of each word and look for something they have in common.";
                    $proTip = "Practice with simple word pairs, then try more challenging ones as you improve.";
                }
                $coachInsight = [
                    'main' => $main,
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Quick Sorter':
                $main = "You played Quick Sorter and scored $score. This game trains your sorting and categorization skills under time pressure.";
                if ($score >= 8) {
                    $strength = "Excellent sorting speed and accuracy! You quickly organized items in the correct order.";
                    $focus = "Challenge yourself with more items or faster rounds for even greater skill.";
                    $proTip = "Look for the smallest or largest item first, then build the sequence step by step.";
                } elseif ($score >= 4) {
                    $strength = "Good progress! Your sorting skills are improving.";
                    $focus = "Take a moment to scan all items before starting to sort.";
                    $proTip = "Group similar items together to make sorting easier.";
                } else {
                    $strength = "You are developing your sorting and organization skills. Keep practicing!";
                    $focus = "Focus on accuracy first, then work on speed as you improve.";
                    $proTip = "Practice with fewer items, then add more as you get better.";
                }
                $coachInsight = [
                    'main' => $main,
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Logic Ladder':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed Logic Ladder with 0 correct answers and a score of 0. Every attempt helps you build logical reasoning skills. Try again and focus on analyzing each question step by step.",
                        'strength' => "Attempting logic questions is a great way to develop critical thinking. Keep practicing to improve your accuracy.",
                        'focus' => "Read each question carefully and eliminate obviously wrong answers. Take your time to reason through the logic.",
                        'proTip' => "Break down complex logic problems into smaller parts. Look for keywords and relationships in the question to guide your answer."
                    ];
                } elseif ($accuracy <= 50) {
                    $coachInsight = [
                        'main' => "You answered $correctCount out of $totalQuestions correctly in Logic Ladder with $accuracy% accuracy. Your logical reasoning is developing—keep practicing to improve your deduction skills.",
                        'strength' => "You are building a foundation in logical thinking and deduction.",
                        'focus' => "Slow down and double-check each option for logical consistency.",
                        'proTip' => "Eliminate obviously wrong answers first, then compare the remaining choices for the best fit."
                    ];
                } elseif ($accuracy <= 80) {
                    $coachInsight = [
                        'main' => "Great job! You answered $correctCount out of $totalQuestions correctly in Logic Ladder with $accuracy% accuracy. Your logical reasoning and critical thinking skills are improving.",
                        'strength' => "You can analyze and solve most logic questions accurately.",
                        'focus' => "Challenge yourself with more complex logic puzzles to further sharpen your skills.",
                        'proTip' => "Practice explaining your reasoning out loud or to a friend to reinforce your logic."
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Excellent! You answered $correctCount out of $totalQuestions correctly in Logic Ladder with $accuracy% accuracy. Your logical reasoning and critical thinking skills are outstanding!",
                        'strength' => "You have excellent logical deduction and can solve complex problems efficiently.",
                        'focus' => "Keep challenging yourself with advanced logic puzzles and time limits.",
                        'proTip' => "Try to spot patterns and relationships quickly to save time on harder questions."
                    ];
                }
                break;
            case 'Pattern Finder':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : ($score > 0 ? $score / 10 : 0);
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 10;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed a Pattern Finder session. This is a great start for building your number pattern recognition skills!",
                        'strength' => "You are developing your ability to spot and extend number sequences.",
                        'focus' => 'Try to look for common differences or ratios between numbers. Practice will help you recognize patterns faster.',
                        'proTip' => 'Write down the sequence and check if it follows addition, subtraction, multiplication, or another rule.'
                    ];
                } elseif ($accuracy <= 40) {
                    $coachInsight = [
                        'main' => "You found $correctCount out of $totalQuestions patterns. Keep practicing to improve your speed and accuracy!",
                        'strength' => "You are building your pattern recognition and logical thinking.",
                        'focus' => 'Try to test your answer by continuing the sequence in your head before submitting.',
                        'proTip' => 'Look for repeating steps or alternating patterns. Sometimes, the rule changes every other number.'
                    ];
                } elseif ($accuracy <= 75) {
                    $coachInsight = [
                        'main' => "Great job! You solved $correctCount out of $totalQuestions patterns. Your number sense and logic are improving.",
                        'strength' => "You can quickly spot and extend most sequences.",
                        'focus' => 'Push yourself to go even faster, but don\'t sacrifice accuracy.',
                        'proTip' => 'Practice with harder patterns, like squares or Fibonacci, to challenge your brain.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Amazing! You solved $correctCount out of $totalQuestions patterns with $accuracy% accuracy. Your number pattern skills are excellent!",
                        'strength' => "You have outstanding logical reasoning and number sense.",
                        'focus' => 'Challenge yourself with more complex or mixed patterns.',
                        'proTip' => 'Try to explain the pattern rule to someone else—teaching helps you master it!'
                    ];
                }
                break;
            case 'Sequence Search':
                $correctCount = $score > 0 ? intval($score / 10) : 0;
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed a Sequence Search session. This is a great start for building your serial attention and visual search skills!",
                        'strength' => "You are developing your ability to quickly scan and identify targets in order.",
                        'focus' => 'Try to focus on the next number and ignore distractions. Speed and accuracy will improve with practice.',
                        'proTip' => 'Scan the grid methodically and keep your eyes moving. Practice will help you spot numbers faster!'
                    ];
                } elseif ($correctCount < 6) {
                    $coachInsight = [
                        'main' => "You found $correctCount numbers in Sequence Search. Keep practicing to improve your speed and accuracy!",
                        'strength' => "You are building your visual search and attention span.",
                        'focus' => 'Try to anticipate where the next number might be. Stay calm under time pressure.',
                        'proTip' => 'Practice scanning from left to right or top to bottom to develop a search pattern.'
                    ];
                } elseif ($correctCount < 12) {
                    $coachInsight = [
                        'main' => "Great job! You found $correctCount numbers. Your serial attention and visual search are improving.",
                        'strength' => "You can quickly locate and select targets in sequence.",
                        'focus' => 'Push yourself to go even faster, but don\'t sacrifice accuracy.',
                        'proTip' => 'Try to memorize the positions of several numbers ahead to save time.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Amazing! You found all 12 numbers in Sequence Search. Your serial attention and visual search skills are excellent!",
                        'strength' => "You have outstanding focus and rapid visual processing.",
                        'focus' => 'Challenge yourself to beat your best time and maintain accuracy.',
                        'proTip' => 'Keep practicing to further sharpen your attention and speed!'
                    ];
                }
                break;
            case 'Logic Navigator':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed a Logic Navigator session with a score of $score. This is a great start for building logical reasoning and pattern recognition skills.",
                        'strength' => "Attempting logic puzzles shows your willingness to challenge your mind and improve your cognitive flexibility.",
                        'focus' => 'Focus on identifying the underlying pattern in each sequence. Take your time to analyze before answering.',
                        'proTip' => 'Look for repeating elements, alternating patterns, or symmetry in the questions to spot the logic quickly.'
                    ];
                } elseif ($accuracy <= 50) {
                    $coachInsight = [
                        'main' => "You answered $correctCount out of $totalQuestions correctly in Logic Navigator with $accuracy% accuracy. Your logical reasoning is developing—keep practicing to improve your pattern recognition.",
                        'strength' => "You are building a foundation in logical thinking and sequence analysis.",
                        'focus' => 'Slow down and double-check each option for consistency with the pattern.',
                        'proTip' => 'Break down each question into smaller steps and eliminate obviously wrong answers first.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Great job! You answered $correctCount out of $totalQuestions correctly in Logic Navigator with $accuracy% accuracy. Your logical reasoning and pattern recognition skills are strong.",
                        'strength' => "Your high accuracy shows excellent logical thinking and the ability to spot patterns quickly.",
                        'focus' => 'Continue practicing with more challenging patterns to further sharpen your skills.',
                        'proTip' => 'Challenge yourself with time limits or more complex logic puzzles for advanced training.'
                    ];
                }
                break;
            case 'Tally Tracker':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $diff = abs($correctCount - $totalQuestions);
                $score = isset($latest['score']) ? (int)$latest['score'] : 0;
                if ($score >= 90) {
                    $main = "Excellent! You matched the target almost perfectly in Tally Tracker. Your visual estimation and counting skills are sharp.";
                    $strength = "You have strong attention to detail and can visually estimate quantities with high accuracy.";
                    $focus = "Keep practicing to maintain this level of accuracy, and try to get a perfect match next time!";
                    $proTip = "Count in groups (e.g., by 2s or 5s) to speed up and improve your accuracy.";
                } elseif ($score >= 60) {
                    $main = "Good job! You were close to the target. With a bit more focus, you can get even higher scores.";
                    $strength = "You have a good sense of quantity and can adjust quickly.";
                    $focus = "Slow down a bit as you approach the target to avoid overshooting.";
                    $proTip = "Double-check your count before the timer ends for better results.";
                } else {
                    $main = "Keep practicing! The more you play, the better your visual counting will become.";
                    $strength = "You are building your estimation and counting foundation.";
                    $focus = "Try to count steadily and avoid rushing, especially at the start.";
                    $proTip = "Use your fingers or visualize groups to help keep track of your tally.";
                }
                $coachInsight = [
                    'main' => $main,
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Memory Matrix':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : ($score > 0 ? $score / 10 : 0);
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : max($correctCount, 1);
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                $completedLevels = max($level - 1, 0); // completed levels before the current unfinished one
                $progressLevel = min(max($completedLevels, 0), 9);
                $completionPercent = round(($progressLevel / 9) * 100);
                // Choose tone based on progress (multi-variant for more AI feel)
                if ($completionPercent >= 80) {
                    $strengthCandidates = [
                        "Amazing effort! You are close to mastery and your persistence is paying off.",
                        "Excellent work—level 9 is within reach and your consistency is impressive."
                    ];
                    $focusCandidates = [
                        "Keep pushing—just a little more focus and you can reach level 9 soon.",
                        "You're strong here; stay calm and finish strong by trusting your pattern memory."
                    ];
                } elseif ($completionPercent >= 50) {
                    $strengthCandidates = [
                        "Solid progress: you're building strong memory skills and moving forward consistently.",
                        "Good momentum—your pattern recall is definitely improving with each round."
                    ];
                    $focusCandidates = [
                        "Stay consistent and use each attempt to refine your pattern recall.",
                        "Adjust timing when needed; a slight pause helps you see the next tile sequence more clearly."
                    ];
                } else {
                    $strengthCandidates = [
                        "Nice start, you’ve made important early progress. Keep training to gain confidence with harder patterns.",
                        "Great first steps—initial rounds are where your brain builds the strongest foundation."
                    ];
                    $focusCandidates = [
                        "Don’t get discouraged. Small improvements each round add up quickly toward level 9.",
                        "Try to stay relaxed and treat each level as practice for the next one."
                    ];
                }

                $strengthText = $strengthCandidates[array_rand($strengthCandidates)];
                $focusText = $focusCandidates[array_rand($focusCandidates)];

                // Variation by completion level and score
                if ($completionPercent >= 80) {
                    $mainText = "Excellent progress! Level $level of 9 is strong, keep the momentum and you’ll be at the top soon.";
                    $proTipText = "Finalize those last levels by staying calm and looking for patterns in the sequence.";
                } elseif ($completionPercent >= 50) {
                    $mainText = "Great pace so far! You’re halfway through and your pattern memory is improving.";
                    $proTipText = "Hold each square in your mind as a short story (e.g., 1-2-3) to reduce mistakes.";
                } elseif ($score > 0) {
                    $mainText = "Nice effort! Level $level is underway with a score of $score — steady practice gets you further.";
                    $proTipText = "Repeat the recent successful sequences aloud in your head before the next round.";
                } else {
                    $mainText = "Zero score this round, but every attempt counts. Start with the first level again and focus on one move at a time.";
                    $proTipText = "Visualize the pattern before tapping; this small pause helps with recall and reduces errors.";
                }

                $coachInsight = [
                    'main' => "Memory Matrix progress: Level $level of 9 ($completionPercent% complete), score $score. $mainText",
                    'strength' => $strengthText,
                    'focus' => $focusText,
                    'proTip' => $proTipText
                ];
                break;
            case 'Speed Match':
                // Adaptive coach insight based on accuracy
                if ($accuracy >= 90) {
                    $strength = "Your $accuracy% accuracy shows excellent pattern recognition and quick decision-making skills. You efficiently compared geometric shapes and made correct judgments under time pressure.";
                    $focus = "Keep building streaks by maintaining both speed and precision. Try to push your accuracy even higher for perfect rounds.";
                    $proTip = "Identify distinctive features of each shape first: the number of sides, curves, angles, or symmetry. This systematic approach helps you compare faster and more accurately.";
                } elseif ($accuracy >= 60) {
                    $strength = "Your $accuracy% accuracy shows good pattern recognition and quick decision-making. You made many correct judgments, but there's room to improve consistency.";
                    $focus = "Focus on slowing down just enough to avoid mistakes. Balancing speed and accuracy will help you boost your score.";
                    $proTip = "Before answering, quickly scan for unique shape features. This helps reduce errors and improves your accuracy.";
                } else {
                    $strength = "Your $accuracy% accuracy shows you are developing pattern recognition skills, but accuracy needs improvement. Mistakes are a learning opportunity.";
                    $focus = "Focus on accuracy first. Take a moment to compare shapes carefully before answering. Speed will come with practice.";
                    $proTip = "Practice identifying one key difference between shapes before making your choice. This will help you avoid common mistakes and improve your accuracy.";
                }
                $coachInsight = [
                    'main' => "You demonstrated strong processing speed with a final score of $score, correctly answering $correctCount symbol comparisons with $accuracy% accuracy in 30 seconds. Your quick visual discrimination and decision-making reflect your current cognitive processing abilities.",
                    'strength' => $strength,
                    'focus' => $focus,
                    'proTip' => $proTip
                ];
                break;
            case 'Mental Math':
                $coachInsight = [
                    'main' => "You completed mental math problems with $correctCount correct answers and a score of $score, demonstrating strong calculation abilities under pressure with a $accuracy% accuracy rate.",
                    'strength' => "Your $accuracy% accuracy shows excellent mental calculation skills and focus. You successfully managed your limited lives while solving increasingly complex math problems.",
                    'focus' => 'Practice mental visualization techniques to improve calculation speed and accuracy. Focus on building speed while maintaining precision to maximize your score before losing lives.',
                    'proTip' => 'Break down complex problems into smaller, manageable steps. This approach enhances both speed and accuracy, helping you preserve your lives longer.'
                ];
                break;
            case 'Focus Flow':
                // Use correct_answers and total_questions for accuracy if available
                $correctCount = isset($latest['correct_answers']) ? $latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? $latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                $targetsHit = $correctCount;
                // Use avgReactionTime from database if available
                $avgReactionTime = isset($latest['avg_reaction_time']) ? intval($latest['avg_reaction_time']) : 0;
                // Feedback considers both accuracy and reaction speed
                if ($targetsHit === 0) {
                    $speedInsight = $avgReactionTime > 0 ? "Your responses were not accurate yet, and the average reaction time was {$avgReactionTime}ms. " : "No target responses recorded yet. ";
                    $coachInsight = [
                        'main' => "{$speedInsight}This happens often at first—focus on waiting for green before clicking and try again.",
                        'strength' => "You’re building a foundation. Focus Flow is about timing; every miss is still valuable practice.",
                        'focus' => 'Reset your timing: wait for the circle to turn green and avoid clicking early.',
                        'proTip' => 'Use a short count like "1-2-3" before each click to help align your timing with the cue.'
                    ];
                } elseif ($accuracy <= 40) {
                    $speedMessage = $avgReactionTime <= 300 ? 'Your speed is strong, but accuracy is still low.' : 'Your timing is consistent, but try to respond more selectively to the green cue.';
                    $coachInsight = [
                        'main' => "You hit $targetsHit out of $totalQuestions targets with an average reaction time of $avgReactionTime ms. $speedMessage",
                        'strength' => "Sticking with it is great; persistence in Focus Flow is what improves reflexes.",
                        'focus' => 'Try to reduce false starts by confirming the circle is fully green before clicking.',
                        'proTip' => 'Slow your reaction fractionally to increase hit rate, then work back up to faster speed.'
                    ];
                } else {
                    $speedCategory = $avgReactionTime <= 350 ? 'excellent' : ($avgReactionTime <= 550 ? 'strong' : 'good');
                    $coachInsight = [
                        'main' => "You completed $targetsHit targets and averaged $avgReactionTime ms. That is $speedCategory pace with $accuracy% accuracy—excellent focus.",
                        'strength' => "Your average time of $avgReactionTime ms shows that your reflexes are dialed in.",
                        'focus' => 'Maintain this rhythm and keep pressure low to avoid slips in later rounds.',
                        'proTip' => 'Keep breathing steady and let your eyes guide your hand automatically—that is how top reflex performers play.'
                    ];
                }
                break;
            case 'Word Wizard':
                if ($accuracy === 0 || $correctCount === 0) {
                    $coachInsight = [
                        'main' => "You solved none of the words this time, which is absolutely fine for an early attempt. Focus on one word at a time and build momentum.",
                        'strength' => "You showed willingness to try difficult words. That’s the right first step.",
                        'focus' => 'Start by identifying the first and last letter of each scrambled word before guessing. This makes the puzzle less overwhelming.',
                        'proTip' => 'Use a process of elimination: try obvious short words first, then work up to longer ones.'
                    ];
                } elseif ($accuracy <= 40) {
                    $coachInsight = [
                        'main' => "You unscrambled $correctCount words with a score of $score. Accuracy is $accuracy%, and you’re gaining useful experience.",
                        'strength' => "You practiced solving under pressure. That effort is essential for improvement.",
                        'focus' => 'Work on speed without skipping the letter patterns. Identify a strong base word, then add prefixes or suffixes.',
                        'proTip' => 'Look for small common roots (e.g., “-ING”, “-ED”) and build around them.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "You unscrambled $correctCount words with a score of $score, showing good progress with $accuracy% accuracy.",
                        'strength' => "Your $accuracy% accuracy shows strong pattern recognition and growing word fluency.",
                        'focus' => 'Keep accelerating pace by practicing letter clusters like TH, CH, and RE to spot whole words quickly.',
                        'proTip' => 'Split scrambled letters into 2–3 groups and test word forms systematically.'
                    ];
                }
                break;
            case 'Logic Sequence':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 5;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;

                if ($totalQuestions === 0) {
                    $totalQuestions = 5;
                }

                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You did not find any correct sequences this time, so this is a good baseline to learn from — a fresh attempt will soon bring improvement.",
                        'strength' => "Attempting patterns shows you're engaging with the challenge, which is the first step toward skill building.",
                        'focus' => 'Take more time to write each sequence down mentally and check how the differences change step-by-step.',
                        'proTip' => 'Start with simple differences (e.g., +2, ×3) before moving to mixed patterns; this builds confidence and accuracy.'
                    ];
                } elseif ($accuracy <= 40) {
                    $coachInsight = [
                        'main' => "You identified $correctCount sequences out of $totalQuestions with $accuracy% accuracy. This is close and you can refine your pattern recognition quickly.",
                        'strength' => "You already show an ability to spot some patterns, and this is the stage where you gain a lot by iterating.",
                        'focus' => 'Slow down slightly to reduce mistakes; accurate reasoning is better than rushed guessing.',
                        'proTip' => 'Use a side note to record each sequence type (arithmetic, geometric, alternate) to choose faster next time.'
                    ];
                } elseif ($accuracy <= 75) {
                    $coachInsight = [
                        'main' => "Great job: $correctCount correct sequences out of $totalQuestions with $accuracy% accuracy shows strong progress and a good foundation.",
                        'strength' => "Clear pattern thinking is there; now it’s about consistency in harder rounds.",
                        'focus' => 'Try to keep the same method across rounds to reduce cognitive switching cost and increase speed.',
                        'proTip' => 'When you see two operations, test both quickly (add then multiply, multiply then add) to choose the right one.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Excellent work: $correctCount correct sequences out of $totalQuestions with $accuracy% accuracy — strong analytical and pattern recognition skills are evident.",
                        'strength' => "Your high accuracy indicates solid logical reasoning and quick identification of numeric patterns.",
                        'focus' => 'Keep sharpening speed while maintaining this level of accuracy; aim to make fewer moves in the same time.',
                        'proTip' => 'Practice mixed sequences until they feel automatic: this is how top performers maintain accuracy under pressure.'
                    ];
                }
                break;
            case 'Memory Card Flip':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed a Memory Card Flip session with a score of $score. This is a great foundation to build short-term visual memory.",
                        'strength' => "Trying memory games shows you're committed to building cognitive skills.",
                        'focus' => 'Pay attention to card positions and create mental associations to remember them better.',
                        'proTip' => 'Group cards in patterns: if you see a red card in position 2, remember it by creating a mental image or number sequence.'
                    ];
                } elseif ($accuracy <= 50) {
                    $coachInsight = [
                        'main' => "You matched $correctCount pairs with $accuracy% accuracy. Your visual memory is developing—consistency will improve your results significantly.",
                        'strength' => "You demonstrated ability to track and remember card positions, which is core to visual memory.",
                        'focus' => 'Slow down slightly and assign mental landmarks to card positions to reduce mistakes.',
                        'proTip' => 'Use a "memory palace" technique: imagine cards placed in different rooms of a building you know well.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Excellent work! You matched $correctCount pairs with $accuracy% accuracy, showing strong short-term visual memory and concentration.",
                        'strength' => "Your $accuracy% accuracy demonstrates excellent visual recall and pattern recognition abilities.",
                        'focus' => 'Try to maintain this level while progressively reducing thinking time—speed adds challenge without sacrificing accuracy.',
                        'proTip' => 'Advance to larger card sets or shorter time limits to continually challenge your memory capacity.'
                    ];
                }
                break;
            case 'Stroop Effect':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed a Stroop Effect challenge with a score of $score. This test is famously difficult—every attempt strengthens your executive control.",
                        'strength' => "The Stroop Effect tests one of the brain's most challenging functions—resisting conflicting information.",
                        'focus' => 'Focus on the ink color only. Ignore the word itself and trust your initial color perception.',
                        'proTip' => 'Try saying the ink color aloud before clicking—this small pause helps bypass word reading.'
                    ];
                } elseif ($accuracy <= 50) {
                    $coachInsight = [
                        'main' => "You correctly identified $correctCount colors out of $totalQuestions with $accuracy% accuracy. Your cognitive control is building—persistence pays off.",
                        'strength' => "You showed ability to resist the natural word-reading impulse and focus on the ink color—that takes real mental effort.",
                        'focus' => 'Practice identifying the ink color first before processing the word meaning.',
                        'proTip' => 'Use a rhythm: look, sense the color, then click—avoid overthinking the word.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Outstanding! You achieved $accuracy% accuracy on the Stroop Effect, showing exceptional cognitive control and selective attention.",
                        'strength' => "Your $accuracy% accuracy demonstrates strong executive function and ability to suppress automatic word-reading responses.",
                        'focus' => 'Challenge yourself by increasing speed while maintaining accuracy—this deepens your cognitive flexibility.',
                        'proTip' => 'Practice this regularly: the Stroop Effect trains one of the most valuable executive functions.'
                    ];
                }
                break;
            case 'Reaction Master':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $avgReactionTime = isset($latest['avg_reaction_time']) ? intval($latest['avg_reaction_time']) : 0;
                
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed Reaction Master with a score of $score. Reflex training takes patience—consistency improves your baseline reaction time.",
                        'strength' => "You engaged with a reflex challenge, which builds neurological speed over time.",
                        'focus' => 'Position your hand near the click area and stay relaxed—tension slows reflexes.',
                        'proTip' => 'Keep your eyes scanning the entire screen for target appearances to catch them faster.'
                    ];
                } elseif ($avgReactionTime > 300) {
                    $coachInsight = [
                        'main' => "You hit $correctCount targets with an average reaction time of {$avgReactionTime}ms. That is solid—most people average 200-300ms, so you are in a good range.",
                        'strength' => "Your $correctCount hits show good focus and ability to track multiple targets simultaneously.",
                        'focus' => 'Once reflexes are warm, try to reduce reaction time by 10-20ms per session.',
                        'proTip' => 'Breathe steadily and keep relaxed—shallow breathing and tension both slow reflexes.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Excellent! You hit $correctCount targets with an average reaction time of {$avgReactionTime}ms. That is exceptional reflex speed.",
                        'strength' => "Your {$avgReactionTime}ms average shows top-tier reflexes. Your neurological processing is highly coordinated.",
                        'focus' => 'Push for consistency at this level—maintain this speed across longer sessions.',
                        'proTip' => 'Advanced players: integrate this speed with decision accuracy by playing on harder difficulty levels.'
                    ];
                }
                break;
            case 'Reflex Racer':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $accuracy = $correctCount > 0 ? round(($correctCount / 10) * 100) : 0;
                
                if ($score < 500) {
                    $coachInsight = [
                        'main' => "You navigated the Reflex Racer with a score of $score. This game challenges both reflexes and spatial planning—each run teaches lane prediction.",
                        'strength' => "Attempting Reflex Racer shows courage; this is a difficult game that sharpens reactive decision-making.",
                        'focus' => 'Plan your lane switches ahead of time rather than reacting at the last moment.',
                        'proTip' => 'Watch for patterns in obstacle placement and predict your moves one or two obstacles ahead.'
                    ];
                } elseif ($score < 2000) {
                    $coachInsight = [
                        'main' => "You achieved a score of $score in Reflex Racer, combining good reflexes with strategic lane planning.",
                        'strength' => "Your score shows you are balancing quick reactions with advance planning—that is the key to good racer performance.",
                        'focus' => 'Increase prediction depth: anticipate 3-4 obstacles ahead instead of reacting to the current one.',
                        'proTip' => 'Develop a rhythm: smoothly transition between lanes rather than jerky, last-minute movements.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Outstanding! Your score of $score shows mastery of both reflex speed and spatial planning in Reflex Racer.",
                        'strength' => "Your high score demonstrates exceptional multitasking between navigation and obstacle avoidance.",
                        'focus' => 'Challenge yourself on harder levels or faster speeds to continue improving.',
                        'proTip' => 'True mastery comes from automatic lane switching—aim to play without conscious thought about which lane to choose.'
                    ];
                }
                break;
            case 'Focus Finder':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You attempted Focus Finder with a score of $score. This multi-object tracking challenge is cognitively demanding—start by tracking just 2-3 objects.",
                        'strength' => "Trying this game shows you are willing to challenge selective attention and working memory.",
                        'focus' => 'Begin by identifying only the highlighted objects before any movement starts.',
                        'proTip' => 'Draw mental lines or assign positions to objects (left, center, right) before they move.'
                    ];
                } elseif ($accuracy <= 40) {
                    $coachInsight = [
                        'main' => "You correctly identified $correctCount targets out of $totalQuestions with $accuracy% accuracy. Your multi-object tracking is developing—keep practicing.",
                        'strength' => "You showed ability to follow multiple moving targets, which is rare and cognitively advanced.",
                        'focus' => 'Use positional landmarks (screen edges, center) to anchor your target tracking.',
                        'proTip' => 'Practice with fewer objects first: become excellent with 2, then add complexity.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Excellent! You achieved $accuracy% accuracy with $correctCount correct identifications in Focus Finder—this shows strong selective attention.",
                        'strength' => "Your $accuracy% accuracy indicates advanced multi-object tracking and exceptional sustained attention.",
                        'focus' => 'Push difficulty higher: more objects and faster movement will further sharpen your attention control.',
                        'proTip' => 'This skill transfers to real-world scenarios: traffic awareness, team sports, and complex visual environments.'
                    ];
                }
                break;
            case 'Word Wrap':
                $correctCount = isset($latest['correct_answers']) ? (int)$latest['correct_answers'] : 0;
                $totalQuestions = isset($latest['total_questions']) ? (int)$latest['total_questions'] : 0;
                $accuracy = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
                
                if ($correctCount === 0) {
                    $coachInsight = [
                        'main' => "You completed Word Wrap with a score of $score. Building vocabulary and pattern recognition takes time—each word you attempt strengthens neural pathways.",
                        'strength' => "Your willingness to guess from clues shows growth-oriented thinking, which is essential for vocabulary building.",
                        'focus' => 'Start with the letter inventory and look for common word patterns (vowel clusters, common endings).',
                        'proTip' => 'Read the clue carefully and visualize related words before selecting letters.'
                    ];
                } elseif ($accuracy <= 50) {
                    $coachInsight = [
                        'main' => "You guessed $correctCount words with $accuracy% accuracy. Your vocabulary knowledge is developing—familiarity with letter patterns will accelerate improvement.",
                        'strength' => "You demonstrated ability to match clues to word forms, even with partial success.",
                        'focus' => 'Study word families: words with common prefixes, suffixes, and letter clusters speed recognition.',
                        'proTip' => 'Identify letter patterns first (TH, ING, ED) and build words around them.'
                    ];
                } else {
                    $coachInsight = [
                        'main' => "Outstanding! You correctly guessed $correctCount words with $accuracy% accuracy, showing strong vocabulary and pattern recognition.",
                        'strength' => "Your $accuracy% accuracy indicates excellent word knowledge and quick pattern-to-word matching skills.",
                        'focus' => 'Challenge yourself with less common words or shorter time limits to continue sharpening skills.',
                        'proTip' => 'This game strengthens dual skills: vocabulary breadth and the ability to decompose words into components.'
                    ];
                }
                break;
            default:
                $coachInsight = false;
        }
    }
    ?>
    <style>
                /* Responsive styles */
                @media (max-width: 1024px) {
                    .container {
                        padding: 0 10px;
                    }
                }
                @media (max-width: 768px) {
                    .container {
                        max-width: 98vw;
                        padding: 0 4vw;
                    }
                    .game-header, .game-title {
                        font-size: 1.5rem;
                    }
                }
                @media (max-width: 480px) {
                    .container {
                        max-width: 100vw;
                        padding: 0 2vw;
                    }
                    .game-header, .game-title {
                        font-size: 1.1rem;
                    }
                    .stats, .game-info, .category-box {
                        font-size: 0.98rem;
                    }
                }
                img, svg {
                    max-width: 100%;
                    height: auto;
                }
                button {
                    min-height: 44px;
                }
                html {
                    font-size: 16px;
                }
                @media (max-width: 480px) {
                    html { font-size: 15px; }
                }
                @media (max-width: 375px) {
                    html { font-size: 14px; }
                }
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
            align-items: center;
            justify-content: center;
            padding: 20px;
            padding-top: 20px;
        }

        .analysis-container {
            width: 100%;
            max-width: 600px;
            min-height: unset;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            gap: 20px;
            background: #1A1F24;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid #2A3038;
        }

        .analysis-panel {
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .analysis-details {
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .analysis-back-btn {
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

        .analysis-back-btn:hover {
            background: rgba(94, 179, 255, 0.1);
        }

        .analysis-title {
            color: #E8EAED;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            margin-top: 20px;
            text-align: center;
        }

        .ai-coach-box {
            background: #2A3038;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #3A4048;
            margin-bottom: 25px;
            width: 100%;
        }

        .ai-coach-header {
            color: #5EB3FF;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ai-coach-main {
            color: #E8EAED;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 20px;
        }


        .ai-section {
            background: rgba(94, 179, 255, 0.08);
            border-left: 4px solid #5EB3FF;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 6px;
            color: #fff;
        }

        .ai-section.strength {
            border-left-color: #a0d468;
        }

        .ai-section.focus {
            border-left-color: #f39c12;
        }

        .ai-section.pro-tip {
            border-left-color: #3b82f6;
        }

        .ai-section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .ai-section.strength .ai-section-label {
            color: #a0d468;
        }

        .ai-section.focus .ai-section-label {
            color: #f39c12;
        }

        .ai-section.pro-tip .ai-section-label {
            color: #3b82f6;
        }

        .ai-section-text {
            color: #fff;
            font-size: 13px;
            line-height: 1.5;
        }

        .progress-graph-box {
            background: #1A1F24;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #2A3038;
            margin-bottom: 25px;
            width: 100%;
        }

        .progress-graph-title {
            color: #E8EAED;
            font-size: 18px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }

        .progress-graph-box canvas {
            width: 100% !important;
            height: 320px !important;
        }

        .score-history-box {
            background: #1A1F24;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #2A3038;
            margin-bottom: 30px;
            width: 100%;
        }

        .score-history-title {
            color: #E8EAED;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }

        .chart-container {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .chart-bar-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-label {
            color: #E8EAED;
            font-size: 12px;
            min-width: 40px;
            text-align: right;
        }

        .chart-bar {
            flex: 1;
            height: 8px;
            background: rgba(94, 179, 255, 0.1);
            border-radius: 4px;
            position: relative;
            overflow: hidden;
        }

        .chart-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #5EB3FF, #4A9FFF);
            border-radius: 4px;
            transition: width 0.3s ease;
            min-width: 2px;
        }

        .chart-games {
            display: flex;
            justify-content: center;
            margin-top: 15px;
            border-top: 1px solid #2A3038;
            padding-top: 15px;
        }

        .chart-game-label {
            color: #E8EAED;
            font-size: 12px;
            text-align: center;
        }

        .chart-score-display {
            text-align: center;
            margin-top: 15px;
            color: #5EB3FF;
            font-size: 24px;
            font-weight: 700;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #1A1F24;
            border-top: 1px solid #2A3038;
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            z-index: 100;
            width: 100%;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #999999;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            padding: 10px;
            text-decoration: none;
        }

        .nav-item:hover {
            color: #5EB3FF;
        }

        .nav-item.active {
            color: #5EB3FF;
        }

        .nav-icon {
            font-size: 24px;
        }

        .nav-label {
            font-size: 12px;
            font-weight: 500;
        }

        .empty-state {
            background: linear-gradient(135deg, #1A1F24 0%, #0F1419 100%);
            border-radius: 12px;
            padding: 40px 30px;
            border: 1px solid rgba(77, 163, 255, 0.3);
            text-align: center;
            min-height: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0 20px 150px 20px;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #E8EAED;
        }

        .empty-state-text {
            color: #E8EAED;
            font-size: 15px;
            line-height: 1.6;
        }

        .match-history-box {
            background: linear-gradient(135deg, #1A1F24 0%, #0F1419 100%);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(77, 163, 255, 0.3);
            margin-bottom: 150px;
            width: 100%;
        }

        .match-history-title {
            color: #E8EAED;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }

        .match-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: rgba(42, 48, 56, 0.5);
            border-radius: 10px;
            margin-bottom: 10px;
            border-left: 4px solid #5EB3FF;
        }

        .match-info {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }

        .match-game-name {
            color: #E8EAED;
            font-size: 14px;
            font-weight: 600;
        }

        .match-score {
            color: #5EB3FF;
            font-size: 18px;
            font-weight: 700;
            min-width: 50px;
            text-align: right;
        }

        .match-time {
            color: #8A8E94;
            font-size: 12px;
        }

        .stats-summary-box {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card-small {
            flex: 1;
            background: linear-gradient(135deg, #1A1F24 0%, #0F1419 100%);
            border-radius: 12px;
            padding: 15px;
            border: 1px solid rgba(77, 163, 255, 0.2);
            text-align: center;
        }

        .stat-number-small {
            color: #5EB3FF;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label-small {
            color: #E8EAED;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #0F1419 0%, #1A1F24 100%);
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            padding-top: 20px;
        }

        .profile-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .profile-back-btn {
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

        .profile-back-btn:hover {
            background: rgba(94, 179, 255, 0.15);
        }

        .profile-section {
            width: 100%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 100px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(94, 179, 255, 0.3);
            border: 3px solid rgba(94, 179, 255, 0.5);
        }

        .profile-username {
            color: #E8EAED;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .profile-grade {
            color: #E8EAED;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .profile-joined {
            color: #8A8E94;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .profile-stats-card {
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(94, 179, 255, 0.2);
            margin-bottom: 30px;
            width: 100%;
        }

        .profile-stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(77, 163, 255, 0.1);
        }

        .profile-stat-row:last-child {
            border-bottom: none;
        }

        .profile-stat-label {
            color: #E8EAED;
            font-size: 15px;
            font-weight: 500;
        }

        .profile-stat-value {
            color: #5EB3FF;
            font-size: 18px;
            font-weight: 700;
        }

        .profile-signout-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #d63031 100%);
            border: none;
            border-radius: 12px;
            padding: 16px 24px;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.3);
            margin-top: 20px;
        }

        .profile-signout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(255, 107, 107, 0.4);
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #1A1F24 0%, #2A3038 100%);
            border-top: 1px solid rgba(94, 179, 255, 0.2);
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            z-index: 100;
            width: 100%;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #999999;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            padding: 10px;
            text-decoration: none;
        }

        .nav-item:hover {
            color: #5EB3FF;
        }

        .nav-item.active {
            color: #5EB3FF;
        }

        .nav-icon {
            font-size: 24px;
        }

        .nav-label {
            font-size: 12px;
            font-weight: 500;
        }

        /* Change Password Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(77, 163, 255, 0.2);
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            color: #E8EAED;
            font-size: 20px;
            font-weight: 600;
        }

        .modal-close {
            background: transparent;
            border: none;
            color: #8A8E94;
            font-size: 24px;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .modal-close:hover {
            color: #5EB3FF;
        }

        .modal-form-group {
            margin-bottom: 20px;
        }

        .modal-label {\n            display: block;\n            color: #E8EAED;\n            font-size: 14px;\n            font-weight: 500;\n            margin-bottom: 8px;\n        }

        .modal-input {
            width: 100%;
            padding: 12px 16px;
            background: #2A3038;
            border: 1px solid rgba(77, 163, 255, 0.2);
            border-radius: 10px;
            color: #E8EAED;
            font-size: 14px;\n            transition: all 0.3s ease;
            font-family: inherit;
        }

        .password-field {
            position: relative;
        }

        .eye-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
            font-size: 16px;
            color: #8A8E94;
        }

        .modal-input:focus {
            outline: none;
            border-color: rgba(77, 163, 255, 0.6);
            background: #f9f9f9;
        }

        .modal-input::placeholder {
            color: #8A8E94;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .modal-btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-btn-cancel {
            background: rgba(94, 179, 255, 0.1);
            color: #5EB3FF;
            border: 1px solid rgba(94, 179, 255, 0.3);
        }

        .modal-btn-cancel:hover {
            background: rgba(94, 179, 255, 0.2);
            border-color: rgba(94, 179, 255, 0.5);
        }

        .modal-btn-submit {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            color: #1A1F24;
            box-shadow: 0 10px 25px rgba(94, 179, 255, 0.3);
        }

        .modal-btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .modal-btn-submit:active {
            transform: translateY(0);
        }

        .modal-message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            font-weight: 500;
        }

        .modal-message.success {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid rgba(76, 175, 80, 0.4);
            color: #81c784;
        }

        .modal-message.error {
            background: rgba(255, 107, 107, 0.2);
            border: 1px solid rgba(255, 107, 107, 0.4);
            color: #ef5350;
        }

        .change-password-btn {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 12px;
            padding: 14px 20px;
            color: #1A1F24;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(58, 134, 255, 0.3);
            margin-bottom: 20px;
            width: 100%;
            justify-content: center;
        }

        .change-password-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(58, 134, 255, 0.4);
        }

        /* ============ CUSTOM ALERT MODAL ============ */
        .custom-alert-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .custom-alert-modal.show {
            display: flex;
        }

        .custom-alert-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1;
        }

        .custom-alert-box {
            position: relative;
            z-index: 2;
            background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
            border: 2px solid rgba(77, 163, 255, 0.4);
            border-radius: 16px;
            padding: 40px 30px;
            max-width: 400px;
            width: 90%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
            animation: alertSlideIn 0.3s ease-out;
        }

        @keyframes alertSlideIn {
            from {
                transform: scale(0.8);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .custom-alert-icon {
            font-size: 48px;
            animation: bounce 0.6s ease-out;
        }

        @keyframes bounce {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        .custom-alert-title {
            color: #E8EAED;
            font-size: 20px;
            font-weight: 700;
            text-align: center;
        }

        .custom-alert-message {
            color: #8A8E94;
            font-size: 14px;
            text-align: center;
            line-height: 1.6;
            white-space: pre-line;
        }

        .custom-alert-btn {
            background: linear-gradient(135deg, #5EB3FF 0%, #4A9FFF 100%);
            border: none;
            border-radius: 10px;
            color: #1A1F24;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 10px 25px rgba(77, 163, 255, 0.3);
        }

        .custom-alert-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(77, 163, 255, 0.4);
        }

        .custom-alert-btn:active {
            transform: translateY(0);
        }
    </style>
    <button class="analysis-back-btn" onclick="goBack()">← Back</button>
    <div class="analysis-container">
        <div class="analysis-panel">
            <h1 class="analysis-title">Performance Analysis</h1>

            <div id="contentArea">
                <?php if (count($gameScores) > 0): ?>
                    <!-- AI Coach Insight Box -->
                    <?php if ($coachInsight): ?>
                    <div class="ai-coach-box">
                        <div class="ai-coach-header">COACH INSIGHT</div>
                        <div class="ai-coach-main"><?php echo htmlspecialchars($coachInsight['main']); ?></div>
                        <div class="ai-section strength">
                            <div class="ai-section-label">✓ STRENGTH</div>
                            <div><?php echo htmlspecialchars($coachInsight['strength']); ?></div>
                        </div>
                        <div class="ai-section focus">
                            <div class="ai-section-label">⚠ FOCUS AREA</div>
                            <div><?php echo htmlspecialchars($coachInsight['focus']); ?></div>
                        </div>
                        <div class="ai-section pro-tip">
                            <div class="ai-section-label">💡 PRO TIP</div>
                            <div><?php echo htmlspecialchars($coachInsight['proTip']); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="ai-coach-box">
                        <div class="ai-coach-header">COACH INSIGHT</div>
                        <div class="ai-coach-main" style="color:#8A8E94;">No game data yet. Play a game to receive personalized coach insights here!</div>
                    </div>
    <?php endif; ?>

                <!-- Progress Graph -->
                <div class="progress-graph-box">
                    <div class="progress-graph-title">📈 Progress Graph by Game</div>
                    <div id="trendStatus" style="margin-bottom:10px;color:#a0aec0;font-weight:600;"></div>
                    <canvas id="progressChart" width="400" height="200"></canvas>
                </div>

                </div> <!-- .analysis-panel -->

                <div class="analysis-details">
                <div class="match-history-box">
                    <div class="match-history-title">📊 Score History
                        <button id="showMoreBtn" style="background:none;border:none;color:#5EB3FF;font-size:20px;cursor:pointer;padding-left:10px;vertical-align:middle;" title="Show more matches">+</button>
                    </div>
                    <div id="matchHistoryList">
                        <?php $maxMatches = min(5, count($gameScores)); ?>
                        <?php for ($i = 0; $i < $maxMatches; $i++): ?>
                            <?php $game = $gameScores[$i]; ?>
                            <div class="match-item">
                                <div class="match-info">
                                    <div>
                                        <div class="match-game-name"><?php echo htmlspecialchars($game['game_name']); ?></div>
                                        <div class="match-time"><?php echo date('n/j H:i', strtotime($game['timestamp'])); ?></div>
                                        <?php if ($game['game_name'] === 'Focus Flow' && isset($game['correct_answers']) && isset($game['total_questions'])): ?>
                                            <div class="match-details" style="color: #8A8E94; font-size: 11px; margin-top: 2px;">
                                                <?php echo $game['correct_answers']; ?>/<?php echo $game['total_questions']; ?> targets
                                                <?php if (isset($game['avg_reaction_time']) && $game['avg_reaction_time'] > 0): ?>
                                                    • <?php echo $game['avg_reaction_time']; ?>ms avg
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="match-score"><?php echo $game['score']; ?></div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <script>
                // Show more matches functionality
                const showMoreBtn = document.getElementById('showMoreBtn');
                const matchHistoryList = document.getElementById('matchHistoryList');
                let showingAll = false;
                showMoreBtn.addEventListener('click', function() {
                    if (!showingAll) {
                        matchHistoryList.innerHTML = `<?php
                            $maxMatches = min(10, count($gameScores));
                            for ($i = 0; $i < $maxMatches; $i++) {
                                $game = $gameScores[$i];
                                echo '<div class="match-item">';
                                echo '<div class="match-info"><div><div class="match-game-name">' . htmlspecialchars($game['game_name']) . '</div><div class="match-time">' . date('n/j H:i', strtotime($game['timestamp'])) . '</div>';
                                if ($game['game_name'] === 'Focus Flow' && isset($game['correct_answers']) && isset($game['total_questions'])) {
                                    echo '<div class="match-details" style="color: #999999; font-size: 11px; margin-top: 2px;">';
                                    echo $game['correct_answers'] . '/' . $game['total_questions'] . ' targets';
                                    if (isset($game['avg_reaction_time']) && $game['avg_reaction_time'] > 0) {
                                        echo ' • ' . $game['avg_reaction_time'] . 'ms avg';
                                    }
                                    echo '</div>';
                                }
                                echo '</div></div><div class="match-score">' . $game['score'] . '</div></div>';
                                echo '</div>';
                            }
                        ?>`;
                        showMoreBtn.textContent = '-';
                        showingAll = true;
                    } else {
                        matchHistoryList.innerHTML = `<?php
                            $maxMatches = min(5, count($gameScores));
                            for ($i = 0; $i < $maxMatches; $i++) {
                                $game = $gameScores[$i];
                                echo '<div class="match-item">';
                                echo '<div class="match-info"><div><div class="match-game-name">' . htmlspecialchars($game['game_name']) . '</div><div class="match-time">' . date('n/j H:i', strtotime($game['timestamp'])) . '</div>';
                                if ($game['game_name'] === 'Focus Flow' && isset($game['correct_answers']) && isset($game['total_questions'])) {
                                    echo '<div class="match-details" style="color: #999999; font-size: 11px; margin-top: 2px;">';
                                    echo $game['correct_answers'] . '/' . $game['total_questions'] . ' targets';
                                    if (isset($game['avg_reaction_time']) && $game['avg_reaction_time'] > 0) {
                                        echo ' • ' . $game['avg_reaction_time'] . 'ms avg';
                                    }
                                    echo '</div>';
                                }
                                echo '</div></div><div class="match-score">' . $game['score'] . '</div></div>';
                                echo '</div>';
                            }
                        ?>`;
                        showMoreBtn.textContent = '+';
                        showingAll = false;
                    }
                });
                </script>

                <script>
                // Score history graph by game - per session
                const ctx = document.getElementById('progressChart').getContext('2d');
                const rawScores = <?php echo json_encode($sessionScores); ?>;

                const gameScoresBySession = {};
                const allSessions = [];
                const sessionTimestamps = {};

                rawScores.forEach(item => {
                    const timestamp = item.timestamp;
                    const timeObj = new Date(timestamp);
                    const pad = n => n.toString().padStart(2, '0');
                    const sessionLabel = `${pad(timeObj.getMonth() + 1)}/${pad(timeObj.getDate())} ${pad(timeObj.getHours())}:${pad(timeObj.getMinutes())}`;
                    
                    if (!allSessions.includes(sessionLabel)) {
                        allSessions.push(sessionLabel);
                        sessionTimestamps[sessionLabel] = timestamp;
                    }
                    
                    if (!gameScoresBySession[item.game_name]) {
                        gameScoresBySession[item.game_name] = {};
                    }
                    gameScoresBySession[item.game_name][sessionLabel] = parseInt(item.score, 10);
                });

                const chartLabels = allSessions;

                const totalScoresBySession = allSessions.map(session => {
                    return Object.values(gameScoresBySession).reduce((sum, gameObj) => sum + (gameObj[session] || 0), 0);
                });

                const recentCount = Math.min(3, totalScoresBySession.length);
                const recentAvg = recentCount > 0 ? (totalScoresBySession.slice(-recentCount).reduce((a,b) => a+b,0) / recentCount) : 0;
                const earlierCount = Math.min(recentCount, Math.max(0, totalScoresBySession.length - recentCount));
                const earlierAvg = earlierCount > 0 ? (totalScoresBySession.slice(0, earlierCount).reduce((a,b) => a+b,0) / earlierCount) : 0;

                let trendText = 'Not enough data yet to determine progress.';
                let trendColor = '#a0aec0';
                if (earlierCount > 0) {
                    const changePct = ((recentAvg - earlierAvg) / Math.max(1, earlierAvg)) * 100;
                    if (changePct > 5) {
                        trendText = `Great job! You are improving by ${changePct.toFixed(1)}% (latest vs earlier sessions).`;
                        trendColor = '#10b981';
                    } else if (changePct < -5) {
                        trendText = `There is a drop of ${Math.abs(changePct).toFixed(1)}% compared to earlier sessions; consider focusing on consistency.`;
                        trendColor = '#ef4444';
                    } else {
                        trendText = `Your progress is stable (change ${changePct.toFixed(1)}%). Keep practicing for steady gains.`;
                        trendColor = '#f59e0b';
                    }
                }

                document.getElementById('trendStatus').textContent = trendText;
                document.getElementById('trendStatus').style.color = trendColor;

                const colors = [
                    '#b537f2', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316'
                ];

                const chartDatasets = Object.keys(gameScoresBySession).sort().map((gameName, idx) => {
                    const data = allSessions.map(session => gameScoresBySession[gameName][session] || 0);
                    return {
                        label: gameName,
                        data: data,
                        borderColor: colors[idx % colors.length],
                        backgroundColor: colors[idx % colors.length] + '55',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: colors[idx % colors.length],
                        pointBorderColor: '#fff'
                    };
                });

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartLabels,
                        datasets: chartDatasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: '#e2e8f0'
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(77, 163, 255, 0.1)' },
                                ticks: { color: '#a0aec0' }
                            },
                            x: {
                                grid: { color: 'rgba(77, 163, 255, 0.1)' },
                                ticks: { color: '#a0aec0' }
                            }
                        },
                        interaction: {
                            mode: 'nearest',
                            axis: 'x',
                            intersect: false
                        }
                    }
                });


                </script>
            <!-- ...existing code... (no duplicate else/endif here, as the empty state is already handled above) ... -->
            </div> <!-- .analysis-details -->
        </div> <!-- #contentArea -->

        <!-- Bottom Navigation -->
        <div class="bottom-nav">
            <a class="nav-item" href="index.php">
                <div class="nav-icon">🏠</div>
                <div class="nav-label">HOME</div>
            </a>
            <a class="nav-item active" href="analysis.php">
                <div class="nav-icon">📊</div>
                <div class="nav-label">STATS</div>
            </a>
            <a class="nav-item" href="profile.php">
                <div class="nav-icon">👤</div>
                <div class="nav-label">PROFILE</div>
            </a>
        </div>

        <script>
        function goBack() {
            window.history.back();
        }
        </script>
    </div>
</body>
</html>
