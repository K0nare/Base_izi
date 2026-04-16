<?php
require_once 'config.php';

$sql = "
CREATE TABLE IF NOT EXISTS authors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    year INT,
    isbn VARCHAR(20)
);

CREATE TABLE IF NOT EXISTS book_authors (
    book_id INT,
    author_id INT,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE CASCADE,
    PRIMARY KEY (book_id, author_id)
);

CREATE TABLE IF NOT EXISTS readers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20)
);

CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_date DATE NOT NULL,
    return_date DATE,
    book_id INT,
    reader_id INT,
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (reader_id) REFERENCES readers(id)
);
";

try {
    $pdo->exec($sql);
    
    // Тестовые данные
    $pdo->exec("INSERT IGNORE INTO authors (id, name) VALUES (1, 'Лев Толстой'), (2, 'Фёдор Достоевский')");
    $pdo->exec("INSERT IGNORE INTO books (id, title, year, isbn) VALUES (1, 'Война и мир', 1869, '123'), (2, 'Преступление и наказание', 1866, '456')");
    $pdo->exec("INSERT IGNORE INTO book_authors (book_id, author_id) VALUES (1,1), (2,2)");
    $pdo->exec("INSERT IGNORE INTO readers (id, full_name, phone) VALUES (1, 'Иван Петров', '123456'), (2, 'Мария Сидорова', '789012')");
    $pdo->exec("INSERT IGNORE INTO loans (id, loan_date, book_id, reader_id) VALUES (1, '2025-01-10', 1, 1), (2, '2025-01-15', 2, 2)");
    
    echo "База данных успешно инициализирована!";
} catch(PDOException $e) {
    die("Ошибка инициализации: " . $e->getMessage());
}
?>