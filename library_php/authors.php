<?php
require_once 'config.php';

// Добавление автора
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    $name = $_POST['name'];
    $pdo->prepare("INSERT INTO authors (name) VALUES (?)")->execute([$name]);
    header("Location: authors.php");
    exit;
}

// Привязка автора к книге
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['link_author'])) {
    $book_id = $_POST['book_id'];
    $author_id = $_POST['author_id'];
    $pdo->prepare("INSERT IGNORE INTO book_authors (book_id, author_id) VALUES (?, ?)")->execute([$book_id, $author_id]);
    header("Location: authors.php");
    exit;
}

// Удаление связи
if (isset($_GET['unlink'])) {
    $book_id = $_GET['book'];
    $author_id = $_GET['author'];
    $pdo->prepare("DELETE FROM book_authors WHERE book_id = ? AND author_id = ?")->execute([$book_id, $author_id]);
    header("Location: authors.php");
    exit;
}

$authors = $pdo->query("SELECT * FROM authors")->fetchAll();
$books = $pdo->query("SELECT id, title FROM books")->fetchAll();

// Для каждой книги показываем её авторов
$book_authors = [];
foreach ($books as $book) {
    $stmt = $pdo->prepare("SELECT a.id, a.name FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = ?");
    $stmt->execute([$book['id']]);
    $book_authors[$book['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html>
<head><title>Авторы</title><meta charset="utf-8"></head>
<body>
    <h2>Авторы</h2>
    <ul>
    <?php foreach ($authors as $a): ?>
        <li><?= htmlspecialchars($a['name']) ?></li>
    <?php endforeach; ?>
    </ul>
    <form method="post">
        <input name="name" placeholder="Имя автора" required>
        <button type="submit" name="add_author">Добавить автора</button>
    </form>

    <h3>Привязать автора к книге</h3>
    <form method="post">
        <select name="book_id">
            <?php foreach ($books as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="author_id">
            <?php foreach ($authors as $a): ?>
                <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="link_author">Привязать</button>
    </form>

    <h3>Авторы книг</h3>
    <?php foreach ($books as $book): ?>
        <b><?= htmlspecialchars($book['title']) ?>:</b>
        <?php if (empty($book_authors[$book['id']])): ?>
            нет авторов
        <?php else: ?>
            <ul>
            <?php foreach ($book_authors[$book['id']] as $author): ?>
                <li><?= htmlspecialchars($author['name']) ?> 
                    <a href="?unlink=1&book=<?= $book['id'] ?>&author=<?= $author['id'] ?>" onclick="return confirm('Удалить связь?')">[x]</a>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endforeach; ?>
    <a href="index.php">На главную</a>
</body>
</html>