<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reader'])) {
    $name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $pdo->prepare("INSERT INTO readers (full_name, phone) VALUES (?, ?)")->execute([$name, $phone]);
    header("Location: readers.php");
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM readers WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: readers.php");
    exit;
}

$readers = $pdo->query("SELECT * FROM readers")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Читатели</title><meta charset="utf-8"><style>/* аналогично books */</style></head>
<body>
    <h2>Читатели</h2>
    <table border="1">
        <tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Действие</th></tr>
        <?php foreach ($readers as $r): ?>
        <tr>
            <td><?= $r['id'] ?></td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars($r['phone']) ?></td>
            <td><a href="?delete=<?= $r['id'] ?>" onclick="return confirm('Удалить читателя?')">Удалить</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <h3>Добавить читателя</h3>
    <form method="post">
        <input name="full_name" placeholder="ФИО" required>
        <input name="phone" placeholder="Телефон">
        <button type="submit" name="add_reader">Добавить</button>
    </form>
    <a href="index.php">На главную</a>
</body>
</html>