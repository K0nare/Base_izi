<?php
require_once 'config.php';

// Обработка добавления новой книги
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = $_POST['title'];
    $year = $_POST['year'] ?: null;
    $isbn = $_POST['isbn'];
    $stmt = $pdo->prepare("INSERT INTO books (title, year, isbn) VALUES (?, ?, ?)");
    $stmt->execute([$title, $year, $isbn]);
    header("Location: books.php");
    exit;
}

// Удаление книги
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$id]);
    header("Location: books.php");
    exit;
}

// Получение списка книг
$books = $pdo->query("SELECT * FROM books ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Книги</title>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        .delete { color: red; cursor: pointer; }
        form { margin-top: 20px; }
    </style>
</head>
<body>
    <h2>Список книг</h2>
    <table>
        <tr><th>ID</th><th>Название</th><th>Год</th><th>ISBN</th><th>Действие</th></tr>
        <?php foreach ($books as $book): ?>
        <tr>
            <td><?= $book['id'] ?></td>
            <td><?= htmlspecialchars($book['title']) ?></td>
            <td><?= $book['year'] ?></td>
            <td><?= htmlspecialchars($book['isbn']) ?></td>
            <td><a href="?delete=<?= $book['id'] ?>" onclick="return confirm('Удалить книгу?')" class="delete">Удалить</a></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Добавить новую книгу</h3>
    <form method="post">
        <input type="text" name="title" placeholder="Название" required>
        <input type="number" name="year" placeholder="Год">
        <input type="text" name="isbn" placeholder="ISBN">
        <button type="submit" name="add_book">Добавить</button>
    </form>
    <p><a href="index.php">На главную</a></p>
</body>
</html>