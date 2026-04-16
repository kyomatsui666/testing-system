<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$conn = getDB();
$user_id = $_SESSION['user_id'];

$results = $conn->query("
    SELECT r.*, t.title 
    FROM results r 
    JOIN tests t ON r.test_id = t.id 
    WHERE r.user_id = $user_id 
    ORDER BY r.completed_at DESC
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои результаты</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">📝 TestSystem</a>
            <div class="nav-links">
                <a href="index.php">Главная</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php">Админ-панель</a>
                <?php endif; ?>
                <a href="dashboard.php">📊 Мои результаты</a>
                <a href="logout.php" class="logout-btn">🚪 Выход</a>
            </div>
        </div>
    </nav>
    
    <div class="container main-content">
        <div class="welcome-card">
            <h1>📊 Моя статистика</h1>
            <?php
            $stats = $conn->query("
                SELECT 
                    COUNT(*) as total,
                    AVG(percentage) as avg,
                    SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count
                FROM results WHERE user_id = $user_id
            ")->fetch_assoc();
            ?>
            <div style="display: flex; justify-content: center; gap: 40px; margin-top: 20px;">
                <div>
                    <div style="font-size: 36px; color: #667eea;"><?php echo $stats['total'] ?? 0; ?></div>
                    <div>Пройдено тестов</div>
                </div>
                <div>
                    <div style="font-size: 36px; color: #48bb78;"><?php echo round($stats['avg'] ?? 0, 1); ?>%</div>
                    <div>Средний балл</div>
                </div>
                <div>
                    <div style="font-size: 36px; color: #ed8936;"><?php echo $stats['passed_count'] ?? 0; ?></div>
                    <div>Успешно сдано</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>История прохождений</h2>
            <?php if ($results && $results->num_rows > 0): ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th>Тест</th>
                            <th>Результат</th>
                            <th>Баллы</th>
                            <th>Дата</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $results->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo round($row['percentage'], 1); ?>%</td>
                                <td><?php echo $row['score']; ?>/<?php echo $row['max_score']; ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($row['completed_at'])); ?></td>
                                <td>
                                    <?php if ($row['passed']): ?>
                                        <span style="color: #48bb78;">✅ Сдан</span>
                                    <?php else: ?>
                                        <span style="color: #f56565;">❌ Не сдан</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Вы ещё не проходили ни одного теста</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>