<?php
session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$user_id = $_SESSION['user_id'];

// Dodaj klienta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $stmt = $pdo->prepare("INSERT INTO clients (user_id, name, email, phone, company, notes) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$user_id, $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['company'], $_POST['notes']]);
}

// Usuń klienta
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $user_id]);
    header('Location: clients.php'); exit;
}

// Pobierz klientów
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ? AND (name LIKE ? OR email LIKE ? OR company LIKE ?) ORDER BY created_at DESC");
    $stmt->execute([$user_id, "%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
}
$clients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Klienci – CRM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="sidebar">
    <div class="logo">📋 CRM</div>
    <nav>
        <a href="index.php">🏠 Dashboard</a>
        <a href="clients.php" class="active">👥 Klienci</a>
        <a href="tasks.php">✅ Zadania</a>
        <a href="logout.php">🚪 Wyloguj</a>
    </nav>
</div>
<div class="main">
    <div class="topbar"><h1>👥 Klienci</h1></div>

    <div class="card">
        <h2>Dodaj klienta</h2>
        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Imię i nazwisko *" required>
            <input type="email" name="email" placeholder="Email">
            <input type="text" name="phone" placeholder="Telefon">
            <input type="text" name="company" placeholder="Firma">
            <textarea name="notes" placeholder="Notatki" colspan="2"></textarea>
            <button type="submit">➕ Dodaj klienta</button>
        </form>
    </div>

    <div class="card">
        <div class="search-bar">
            <form method="GET">
                <input type="text" name="search" placeholder="🔍 Szukaj klienta..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Szukaj</button>
                <?php if ($search): ?><a href="clients.php" class="btn-clear">✕ Wyczyść</a><?php endif; ?>
            </form>
        </div>
        <table>
            <thead>
                <tr><th>Nazwa</th><th>Email</th><th>Telefon</th><th>Firma</th><th>Akcje</th></tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                    <td><?= htmlspecialchars($c['phone']) ?></td>
                    <td><?= htmlspecialchars($c['company']) ?></td>
                    <td>
                        <a href="?delete=<?= $c['id'] ?>" class="btn-delete" onclick="return confirm('Usunąć klienta?')">🗑️ Usuń</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($clients)): ?>
                <tr><td colspan="5">Brak klientów</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>