-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Апр 16 2026 г., 06:26
-- Версия сервера: 5.5.23
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `library_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `authors`
--

CREATE TABLE `authors` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `authors`
--

INSERT INTO `authors` (`id`, `name`, `created_at`) VALUES
(1, 'Лев Толстой', '2026-04-16 04:25:19'),
(2, 'Фёдор Достоевский', '2026-04-16 04:25:19'),
(3, 'Джордж Оруэлл', '2026-04-16 04:25:19');

-- --------------------------------------------------------

--
-- Структура таблицы `books`
--

CREATE TABLE `books` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `books`
--

INSERT INTO `books` (`id`, `title`, `year`, `isbn`, `created_at`) VALUES
(1, 'Война и мир', 1869, '978-5-17-118346-0', '2026-04-16 04:25:19'),
(2, 'Преступление и наказание', 1866, '978-5-04-098738-2', '2026-04-16 04:25:19'),
(3, '1984', 1949, '978-5-17-118345-3', '2026-04-16 04:25:19');

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `books_with_authors`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `books_with_authors` (
`id` int(10) unsigned
,`title` varchar(200)
,`year` int(11)
,`isbn` varchar(20)
,`authors` text
);

-- --------------------------------------------------------

--
-- Структура таблицы `book_authors`
--

CREATE TABLE `book_authors` (
  `book_id` int(10) UNSIGNED NOT NULL,
  `author_id` int(10) UNSIGNED NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `book_authors`
--

INSERT INTO `book_authors` (`book_id`, `author_id`) VALUES
(1, 1),
(2, 2),
(3, 3);

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `current_loans`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `current_loans` (
`id` int(10) unsigned
,`book_title` varchar(200)
,`reader_name` varchar(100)
,`loan_date` date
);

-- --------------------------------------------------------

--
-- Структура таблицы `loans`
--

CREATE TABLE `loans` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `book_id` int(10) UNSIGNED NOT NULL,
  `reader_id` int(10) UNSIGNED NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `loans`
--

INSERT INTO `loans` (`id`, `loan_date`, `return_date`, `book_id`, `reader_id`) VALUES
(1, '2025-01-10', NULL, 1, 1),
(2, '2025-01-15', '2025-01-20', 2, 2);

--
-- Триггеры `loans`
--
DELIMITER $$
CREATE TRIGGER `before_loan_update` BEFORE UPDATE ON `loans` FOR EACH ROW BEGIN
    IF NEW.return_date IS NOT NULL AND OLD.return_date IS NULL THEN
        SET NEW.return_date = CURDATE();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `readers`
--

CREATE TABLE `readers` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `readers`
--

INSERT INTO `readers` (`id`, `full_name`, `phone`, `address`, `created_at`) VALUES
(1, 'Иван Петров', '+7 (123) 456-78-90', 'г. Москва, ул. Ленина, д.1', '2026-04-16 04:25:19'),
(2, 'Мария Сидорова', '+7 (987) 654-32-10', 'г. Санкт-Петербург, Невский пр., д.2', '2026-04-16 04:25:19');

-- --------------------------------------------------------

--
-- Структура для представления `books_with_authors`
--
DROP TABLE IF EXISTS `books_with_authors`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `books_with_authors`  AS SELECT `b`.`id` AS `id`, `b`.`title` AS `title`, `b`.`year` AS `year`, `b`.`isbn` AS `isbn`, group_concat(`a`.`name` separator ', ') AS `authors` FROM ((`books` `b` left join `book_authors` `ba` on((`b`.`id` = `ba`.`book_id`))) left join `authors` `a` on((`ba`.`author_id` = `a`.`id`))) GROUP BY `b`.`id` ;

-- --------------------------------------------------------

--
-- Структура для представления `current_loans`
--
DROP TABLE IF EXISTS `current_loans`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `current_loans`  AS SELECT `l`.`id` AS `id`, `b`.`title` AS `book_title`, `r`.`full_name` AS `reader_name`, `l`.`loan_date` AS `loan_date` FROM ((`loans` `l` join `books` `b` on((`l`.`book_id` = `b`.`id`))) join `readers` `r` on((`l`.`reader_id` = `r`.`id`))) WHERE isnull(`l`.`return_date`) ;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_authors_name` (`name`);

--
-- Индексы таблицы `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `isbn` (`isbn`),
  ADD KEY `idx_books_title` (`title`);

--
-- Индексы таблицы `book_authors`
--
ALTER TABLE `book_authors`
  ADD PRIMARY KEY (`book_id`,`author_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Индексы таблицы `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loans_reader` (`reader_id`),
  ADD KEY `idx_loans_book` (`book_id`),
  ADD KEY `idx_loans_date` (`loan_date`);

--
-- Индексы таблицы `readers`
--
ALTER TABLE `readers`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `authors`
--
ALTER TABLE `authors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `books`
--
ALTER TABLE `books`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `readers`
--
ALTER TABLE `readers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
