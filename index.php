<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Statystyki
$stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE user_id = ?");
$stmt->execute([$user_id]);
$clients_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'do zrobienia'");
$stmt->execute([$user_id]);
$tasks_todo = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'zakończone'");
$stmt->execute([$user_id]);
$tasks_done = $stmt->fetchColumn();

// Ostatni klienci
$stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_clients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Dashboard – CRM</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="sidebar">
        <div class="logo">📋 CRM</div>
        <nav>
            <a href="index.php" class="active">🏠 Dashboard</a>
            <a href="clients.php">👥 Klienci</a>
            <a href="tasks.php">✅ Zadania</a>
            <a href="logout.php">🚪 Wyloguj</a>
        </nav>
    </div>
    <div class="main">
        <div class="topbar">
            <h1>Dashboard</h1>
            <span>Witaj, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>!</span>
        </div>
        <div class="stats">
            <div class="stat-card">
                <h3><?= $clients_count ?></h3>
                <p>Klientów</p>
            </div>
            <div class="stat-card">
                <h3><?= $tasks_todo ?></h3>
                <p>Zadań do zrobienia</p>
            </div>
            <div class="stat-card">
                <h3><?= $tasks_done ?></h3>
                <p>Zadań zakończonych</p>
            </div>
        </div>
        <div class="chart-box">
            <h2>Zadania – status</h2>
            <canvas id="tasksChart" width="400" height="200"></canvas>
        </div>
        <div class="recent">
            <h2>Ostatnio dodani klienci</h2>
            <table>
                <thead>
                    <tr><th>Nazwa</th><th>Email</th><th>Firma</th><th>Telefon</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_clients as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td><?= htmlspecialchars($c['company']) ?></td>
                        <td><?= htmlspecialchars($c['phone']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recent_clients)): ?>
                    <tr><td colspan="4">Brak klientów – <a href="clients.php">dodaj pierwszego!</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        const ctx = document.getElementById('tasksChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Do zrobienia', 'Zakończone'],
                datasets: [{
                    data: [<?= $tasks_todo ?>, <?= $tasks_done ?>],
                    backgroundColor: ['#f59e0b', '#10b981'],
                    borderWidth: 0
                }]
            },
            options: {
                plugins: { legend: { labels: { color: '#e2e8f0' } } }
            }
        });
    </script>
</body>
</html>