<?php
require_once 'config.php';

// Добавление выдачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_loan'])) {
    $loan_date = $_POST['loan_date'];
    $book_id = $_POST['book_id'];
    $reader_id = $_POST['reader_id'];
    $stmt = $pdo->prepare("INSERT INTO loans (loan_date, book_id, reader_id) VALUES (?, ?, ?)");
    $stmt->execute([$loan_date, $book_id, $reader_id]);
    header("Location: loans.php");
    exit;
}

// Возврат книги (установка return_date)
if (isset($_GET['return'])) {
    $loan_id = $_GET['return'];
    $pdo->prepare("UPDATE loans SET return_date = CURDATE() WHERE id = ?")->execute([$loan_id]);
    header("Location: loans.php");
    exit;
}

// Список выдач с JOIN
$loans = $pdo->query("
    SELECT loans.id, loans.loan_date, loans.return_date, books.title, readers.full_name 
    FROM loans 
    JOIN books ON loans.book_id = books.id 
    JOIN readers ON loans.reader_id = readers.id
    ORDER BY loans.id DESC
")->fetchAll();

$books = $pdo->query("SELECT id, title FROM books")->fetchAll();
$readers = $pdo->query("SELECT id, full_name FROM readers")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Выдачи</title><meta charset="utf-8"></head>
<body>
    <h2>Выдачи книг</h2>
    <table border="1">
        <tr><th>ID</th><th>Книга</th><th>Читатель</th><th>Дата выдачи</th><th>Дата возврата</th><th>Действие</th></tr>
        <?php foreach ($loans as $loan): ?>
        <tr>
            <td><?= $loan['id'] ?></td>
            <td><?= htmlspecialchars($loan['title']) ?></td>
            <td><?= htmlspecialchars($loan['full_name']) ?></td>
            <td><?= $loan['loan_date'] ?></td>
            <td><?= $loan['return_date'] ?? 'не возвращена' ?></td>
            <td>
                <?php if (is_null($loan['return_date'])): ?>
                    <a href="?return=<?= $loan['id'] ?>">Вернуть</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Выдать книгу</h3>
    <form method="post">
        <label>Книга:</label>
        <select name="book_id" required>
            <?php foreach ($books as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
            <?php endforeach; ?>
        </select><br>
        <label>Читатель:</label>
        <select name="reader_id" required>
            <?php foreach ($readers as $r): ?>
                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['full_name']) ?></option>
            <?php endforeach; ?>
        </select><br>
        <label>Дата выдачи:</label>
        <input type="date" name="loan_date" required><br>
        <button type="submit" name="add_loan">Выдать</button>
    </form>
    <a href="index.php">На главную</a>
</body>
</html>