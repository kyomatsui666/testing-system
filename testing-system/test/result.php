<?php
// test/result.php - Страница с результатом теста
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$result_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$conn = getDB();

// Получаем результат
$result = $conn->query("
    SELECT r.*, t.title, t.passing_score, t.time_limit
    FROM results r 
    JOIN tests t ON r.test_id = t.id 
    WHERE r.id = $result_id AND r.user_id = $user_id
")->fetch_assoc();

if (!$result) {
    redirect('../index.php?error=Результат не найден');
}

// Получаем ответы пользователя
$answers = json_decode($result['answers'], true);

// Получаем вопросы и правильные ответы для детального просмотра
$questions = $conn->query("
    SELECT id, question_text, correct_answer, points, 
           option_a, option_b, option_c, option_d
    FROM questions 
    WHERE test_id = {$result['test_id']}
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат: <?php echo htmlspecialchars($result['title']); ?></title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .result-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .result-header {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .score-circle {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            margin: 20px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            font-weight: bold;
        }
        
        .score-circle.passed {
            background: #c6f6d5;
            color: #22543d;
            border: 4px solid #48bb78;
        }
        
        .score-circle.failed {
            background: #fed7d7;
            color: #742a2a;
            border: 4px solid #f56565;
        }
        
        .result-stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .stat {
            text-align: center;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
        }
        
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #ddd;
        }
        
        .detail-card.correct {
            border-left-color: #48bb78;
            background: #f0fff4;
        }
        
        .detail-card.incorrect {
            border-left-color: #f56565;
            background: #fff5f5;
        }
        
        .question-text-detail {
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .user-answer {
            font-size: 14px;
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 8px;
            display: inline-block;
        }
        
        .user-answer.correct {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .user-answer.incorrect {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .correct-answer {
            font-size: 14px;
            margin-top: 8px;
            color: #48bb78;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        @media (max-width: 600px) {
            .result-stats {
                gap: 20px;
            }
            .stat-value {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="../index.php" class="logo">📝 TestSystem</a>
            <div class="nav-links">
                <a href="../index.php">Главная</a>
                <?php if (isAdmin()): ?>
                    <a href="../admin.php">Админ-панель</a>
                <?php endif; ?>
                <a href="../dashboard.php">📊 Мои результаты</a>
                <a href="../logout.php" class="logout-btn">🚪 Выход</a>
            </div>
        </div>
    </nav>
    
    <div class="result-container">
        <!-- Основной результат -->
        <div class="result-header">
            <h2><?php echo htmlspecialchars($result['title']); ?></h2>
            
            <div class="score-circle <?php echo $result['passed'] ? 'passed' : 'failed'; ?>">
                <?php echo round($result['percentage'], 1); ?>%
            </div>
            
            <div class="result-stats">
                <div class="stat">
                    <div class="stat-value"><?php echo $result['score']; ?> / <?php echo $result['max_score']; ?></div>
                    <div class="stat-label">Правильных ответов</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo round($result['percentage'], 1); ?>%</div>
                    <div class="stat-label">Результат</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo $result['passing_score']; ?>%</div>
                    <div class="stat-label">Проходной балл</div>
                </div>
            </div>
            
            <div class="result-status">
                <?php if ($result['passed']): ?>
                    <div style="background: #48bb78; color: white; padding: 10px 20px; border-radius: 30px; display: inline-block;">
                        🎉 ПОЗДРАВЛЯЕМ! ТЕСТ СДАН
                    </div>
                <?php else: ?>
                    <div style="background: #f56565; color: white; padding: 10px 20px; border-radius: 30px; display: inline-block;">
                        😞 ТЕСТ НЕ СДАН. ПОПРОБУЙТЕ ДРУГОЙ ТЕСТ
                    </div>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 15px; color: #666; font-size: 14px;">
                📅 Пройден: <?php echo date('d.m.Y H:i:s', strtotime($result['completed_at'])); ?>
            </div>
        </div>
        
        <!-- Детальный разбор ответов -->
        <div class="result-header" style="text-align: left;">
            <h3>📋 Детальный разбор ответов</h3>
            <?php 
            $q_num = 1;
            while ($q = $questions->fetch_assoc()): 
                $user_ans = $answers[$q['id']] ?? '(нет ответа)';
                $is_correct = ($user_ans === $q['correct_answer']);
                
                // Форматируем ответ для отображения
                $answer_text = '';
                if ($user_ans === 'A') $answer_text = $q['option_a'];
                elseif ($user_ans === 'B') $answer_text = $q['option_b'];
                elseif ($user_ans === 'C') $answer_text = $q['option_c'];
                elseif ($user_ans === 'D') $answer_text = $q['option_d'];
                else $answer_text = $user_ans;
                
                $correct_text = '';
                if ($q['correct_answer'] === 'A') $correct_text = $q['option_a'];
                elseif ($q['correct_answer'] === 'B') $correct_text = $q['option_b'];
                elseif ($q['correct_answer'] === 'C') $correct_text = $q['option_c'];
                elseif ($q['correct_answer'] === 'D') $correct_text = $q['option_d'];
                else $correct_text = $q['correct_answer'];
            ?>
                <div class="detail-card <?php echo $is_correct ? 'correct' : 'incorrect'; ?>">
                    <div class="question-text-detail">
                        <?php echo $q_num++ . '. ' . htmlspecialchars($q['question_text']); ?>
                        <span style="font-size: 12px; color: #888;"> (<?php echo $q['points']; ?> балл)</span>
                    </div>
                    <div class="user-answer <?php echo $is_correct ? 'correct' : 'incorrect'; ?>">
                        📝 Ваш ответ: <?php echo htmlspecialchars($answer_text); ?>
                    </div>
                    <?php if (!$is_correct): ?>
                        <div class="correct-answer">
                            ✅ Правильный ответ: <?php echo htmlspecialchars($correct_text); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
            
            <div class="btn-group">
                <a href="../index.php" class="btn btn-primary">📚 К списку тестов</a>
                <a href="../dashboard.php" class="btn btn-warning">📊 Мои результаты</a>
            </div>
        </div>
    </div>
</body>
</html>