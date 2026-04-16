<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$test_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$conn = getDB();

$test = $conn->query("SELECT * FROM tests WHERE id = $test_id AND is_active = 1")->fetch_assoc();
if (!$test) {
    redirect('index.php?error=Тест не найден');
}

$check = $conn->query("SELECT id FROM results WHERE user_id = $user_id AND test_id = $test_id");
if ($check->num_rows > 0) {
    redirect('index.php?error=Вы уже проходили этот тест');
}

$questions = $conn->query("SELECT * FROM questions WHERE test_id = $test_id ORDER BY id");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $score = 0;
    $max_score = 0;
    $answers = [];
    
    while ($q = $questions->fetch_assoc()) {
        $max_score += $q['points'];
        $answer = $_POST['q_' . $q['id']] ?? '';
        $answers[$q['id']] = $answer;
        
        if ($q['question_type'] === 'text') {
            if (strtolower(trim($answer)) === strtolower(trim($q['correct_answer']))) {
                $score += $q['points'];
            }
        } else {
            if ($answer === $q['correct_answer']) {
                $score += $q['points'];
            }
        }
    }
    
    $percentage = ($max_score > 0) ? ($score / $max_score) * 100 : 0;
    $passed = $percentage >= $test['passing_score'];
    $answers_json = json_encode($answers, JSON_UNESCAPED_UNICODE);
    $started_at = $_POST['started_at'];
    
    $conn->query("INSERT INTO results (user_id, test_id, score, max_score, percentage, passed, answers, started_at, completed_at) 
                  VALUES ($user_id, $test_id, $score, $max_score, $percentage, " . ($passed ? 1 : 0) . ", '$answers_json', '$started_at', NOW())");
    
    redirect("result.php?id=" . $conn->insert_id);
}

$questions = $conn->query("SELECT * FROM questions WHERE test_id = $test_id ORDER BY id");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($test['title']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if ($test['time_limit'] > 0): ?>
    <div class="timer" id="timer">
        ⏰ <span id="time"></span>
    </div>
    <script>
        let timeLeft = <?php echo $test['time_limit'] * 60; ?>;
        function updateTimer() {
            let minutes = Math.floor(timeLeft / 60);
            let seconds = timeLeft % 60;
            document.getElementById('time').innerText = 
                String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            if (timeLeft <= 0) {
                document.getElementById('test-form').submit();
            }
            timeLeft--;
        }
        setInterval(updateTimer, 1000);
    </script>
    <?php endif; ?>
    
    <div class="container" style="max-width: 800px; padding: 40px 20px;">
        <div style="background: white; border-radius: 20px; padding: 25px; margin-bottom: 20px;">
            <h2><?php echo htmlspecialchars($test['title']); ?></h2>
            <p><?php echo htmlspecialchars($test['description']); ?></p>
            <hr style="margin: 15px 0;">
            <p>📝 Вопросов: <?php echo $questions->num_rows; ?> | ✅ Проходной балл: <?php echo $test['passing_score']; ?>%</p>
        </div>
        
        <form method="POST" id="test-form">
            <input type="hidden"