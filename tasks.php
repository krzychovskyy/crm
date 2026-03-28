<?php
session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$user_id = $_SESSION['user_id'];

// Dodaj zadanie
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $stmt = $pdo->prepare("INSERT INTO tasks (user_id, client_id, title, description, status, due_date) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$user_id, $_POST['client_id'] ?: null, $_POST['title'], $_POST['description'], $_POST['status'], $_POST['due_date'] ?: null]);
    header('Location: tasks.php'); exit;
}

// Zmień status
if (isset($_GET['status']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['status'], $_GET['id'], $user_id]);
    header('Location: tasks.php'); exit;
}

// Usuń zadanie
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $user_id]);
    header('Location: tasks.php'); exit;
}

// Pobierz zadania
$filter = $_GET['filter'] ?? 'wszystkie';
if ($filter !== 'wszystkie') {
    $stmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tasks t LEFT JOIN clients c ON t.client_id = c.id WHERE t.user_id = ? AND t.status = ? ORDER BY t.due_date ASC");
    $stmt->execute([$user_id, $filter]);
} else {
    $stmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tasks t LEFT JOIN clients c ON t.client_id = c.id WHERE t.user_id = ? ORDER BY t.due_date ASC");
    $stmt->execute([$user_id]);
}
$tasks = $stmt->fetchAll();

// Klienci do wyboru
$stmt = $pdo->prepare("SELECT id, name FROM clients WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$clients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zadania – CRM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="sidebar">
    <div class="logo">📋 CRM</div>
    <nav>
        <a href="index.php">🏠 Dashboard</a>
        <a href="clients.php">👥 Klienci</a>
        <a href="tasks.php" class="active">✅ Zadania</a>
        <a href="logout.php">🚪 Wyloguj</a>
    </nav>
</div>
<div class="main">
    <div class="topbar"><h1>✅ Zadania</h1></div>

    <div class="card">
        <h2>Dodaj zadanie</h2>
        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="add">
            <input type="text" name="title" placeholder="Tytuł zadania *" required>
            <select name="client_id">
                <option value="">-- Brak klienta --</option>
                <?php foreach ($clients as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="do zrobienia">Do zrobienia</option>
                <option value="w trakcie">W trakcie</option>
                <option value="zakończone">Zakończone</option>
            </select>
            <input type="date" name="due_date">
            <textarea name="description" placeholder="Opis zadania"></textarea>
            <button type="submit">➕ Dodaj zadanie</button>
        </form>
    </div>

    <div class="card">
        <div class="filter-bar">
            <a href="?filter=wszystkie" class="<?= $filter==='wszystkie'?'active':'' ?>">Wszystkie</a>
            <a href="?filter=do zrobienia" class="<?= $filter==='do zrobienia'?'active':'' ?>">Do zrobienia</a>
            <a href="?filter=w trakcie" class="<?= $filter==='w trakcie'?'active':'' ?>">W trakcie</a>
            <a href="?filter=zakończone" class="<?= $filter==='zakończone'?'active':'' ?>">Zakończone</a>
        </div>
        <table>
            <thead>
                <tr><th>Tytuł</th><th>Klient</th><th>Status</th><th>Termin</th><th>Akcje</th></tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['title']) ?></td>
                    <td><?= htmlspecialchars($t['client_name'] ?? '–') ?></td>
                    <td>
                        <span class="badge badge-<?= str_replace(' ', '-', $t['status']) ?>">
                            <?= htmlspecialchars($t['status']) ?>
                        </span>
                    </td>
                    <td><?= $t['due_date'] ? date('d.m.Y', strtotime($t['due_date'])) : '–' ?></td>
                    <td class="actions">
                        <?php if ($t['status'] !== 'zakończone'): ?>
                        <a href="?status=zakończone&id=<?= $t['id'] ?>" class="btn-done">✅</a>
                        <?php endif; ?>
                        <a href="?delete=<?= $t['id'] ?>" class="btn-delete" onclick="return confirm('Usunąć zadanie?')">🗑️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tasks)): ?>
                <tr><td colspan="5">Brak zadań</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>