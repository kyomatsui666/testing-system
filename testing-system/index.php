<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$conn = getDB();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система тестирования</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">📝 TestSystem</a>
            <div class="nav-links">
                <a href="index.php">Главная</a>
                <?php if (isAdmin() || isTeacher()): ?>
                    <a href="admin.php">Админ-панель</a>
                <?php endif; ?>
                <a href="dashboard.php">📊 Мои результаты</a>
                <a href="logout.php" class="logout-btn">🚪 Выход</a>
            </div>
        </div>
    </nav>
    
    <div class="container main-content">
        <div class="welcome-card">
            <h1>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
            <p>Выберите тест для прохождения</p>
        </div>
        
        <div class="tests-grid">
            <?php
            if ($role === 'admin' || $role === 'teacher') {
                $query = "SELECT t.*, COUNT(q.id) as questions_count,
                          (SELECT COUNT(*) FROM results WHERE test_id = t.id) as attempts
                          FROM tests t
                          LEFT JOIN questions q ON t.id = q.test_id
                          GROUP BY t.id
                          ORDER BY t.created_at DESC";
            } else {
                $query = "SELECT t.*, COUNT(q.id) as questions_count,
                          (SELECT COUNT(*) FROM results WHERE test_id = t.id AND user_id = $user_id) as completed
                          FROM tests t
                          LEFT JOIN questions q ON t.id = q.test_id
                          WHERE t.is_active = 1
                          GROUP BY t.id
                          ORDER BY t.created_at DESC";
            }
            
            $result = $conn->query($query);
            
            if ($result && $result->num_rows > 0):
                while ($test = $result->fetch_assoc()):
            ?>
                <div class="test-card">
                    <h3><?php echo htmlspecialchars($test['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($test['description'], 0, 100)); ?></p>
                    <div class="test-info">
                        <span>📋 <?php echo $test['questions_count'] ?? 0; ?> вопросов</span>
                        <?php if ($test['time_limit'] > 0): ?>
                            <span>⏱️ <?php echo $test['time_limit']; ?> мин</span>
                        <?php endif; ?>
                        <span>🎯 <?php echo $test['passing_score']; ?>%</span>
                    </div>
                    
                    <?php if ($role === 'admin' || $role === 'teacher'): ?>
                        <div class="test-actions">
                            <a href="admin.php?edit=<?php echo $test['id']; ?>" class="btn btn-small">✏️ Редактировать</a>
                            <span class="attempts">👥 <?php echo $test['attempts']; ?> прохождений</span>
                        </div>
                    <?php else: ?>
                        <?php if ($test['completed'] > 0): ?>
                            <div class="completed-badge">✅ Пройден</div>
                        <?php else: ?>
                            <a href="take_test.php?id=<?php echo $test['id']; ?>" class="btn btn-primary">▶️ Начать тест</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php 
                endwhile;
            else:
            ?>
                <p class="no-tests">Нет доступных тестов. Обратитесь к администратору.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>