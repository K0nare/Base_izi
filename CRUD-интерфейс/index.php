<?php
// Универсальный CRUD для всех 30 БД (с поддержкой ENUM и внешних ключей)
// Исправлено: удаление работает через GET

$host = 'localhost';
$user = 'root';
$pass = 'root'; // если пароль есть, укажите

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

$stmt = $pdo->query("SHOW DATABASES LIKE 'db_%'");
$databases = $stmt->fetchAll(PDO::FETCH_COLUMN);

$selectedDb = $_GET['db'] ?? '';
$selectedTable = $_GET['table'] ?? '';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($selectedDb && in_array($selectedDb, $databases)) {
    $pdo->exec("USE `$selectedDb`");
}

$tables = [];
if ($selectedDb) {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getColumnsInfo($pdo, $table) {
    $stmt = $pdo->prepare("DESCRIBE `$table`");
    $stmt->execute();
    $cols = [];
    $primaryKey = null;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $type = $col['Type'];
        $enumValues = [];
        if (preg_match('/^enum\((.*)\)$/i', $type, $matches)) {
            $enumValues = str_getcsv($matches[1], ',', "'");
        }
        $cols[] = [
            'name' => $col['Field'],
            'type' => $type,
            'null' => $col['Null'] === 'YES',
            'key' => $col['Key'],
            'default' => $col['Default'],
            'enum' => $enumValues
        ];
        if ($col['Key'] === 'PRI') $primaryKey = $col['Field'];
    }
    return [$cols, $primaryKey];
}

function getForeignKeys($pdo, $table, $db) {
    $sql = "SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$db, $table]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getDisplayValue($pdo, $table, $id, $keyColumn) {
    if (!$id) return '';
    $stmt = $pdo->prepare("DESCRIBE `$table`");
    $stmt->execute();
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $displayCol = $keyColumn;
    foreach ($cols as $col) {
        $name = $col['Field'];
        if (in_array($name, ['name', 'title', 'full_name', 'login', 'company_name', 'description'])) {
            $displayCol = $name;
            break;
        }
    }
    $stmt2 = $pdo->prepare("SELECT `$displayCol` FROM `$table` WHERE `$keyColumn` = ?");
    $stmt2->execute([$id]);
    $row = $stmt2->fetch(PDO::FETCH_ASSOC);
    return $row ? $row[$displayCol] : $id;
}

// Обработка POST (добавление/редактирование)
if ($selectedDb && $selectedTable && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$colsInfo, $primaryKey] = getColumnsInfo($pdo, $selectedTable);
    if ($action === 'add') {
        $setParts = [];
        $values = [];
        foreach ($colsInfo as $col) {
            $name = $col['name'];
            if ($name === $primaryKey) continue;
            if (isset($_POST[$name]) && $_POST[$name] !== '') {
                $setParts[] = "`$name` = ?";
                $values[] = $_POST[$name];
            } elseif (!$col['null'] && !isset($_POST[$name])) {
                // NOT NULL поле без значения - пропускаем, пусть БД использует DEFAULT
            }
        }
        if ($setParts) {
            $sql = "INSERT INTO `$selectedTable` SET " . implode(',', $setParts);
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
        }
        header("Location: ?db=" . urlencode($selectedDb) . "&table=" . urlencode($selectedTable));
        exit;
    }
    elseif ($action === 'edit' && $id) {
        $setParts = [];
        $values = [];
        foreach ($colsInfo as $col) {
            $name = $col['name'];
            if ($name === $primaryKey) continue;
            if (isset($_POST[$name])) {
                $setParts[] = "`$name` = ?";
                $values[] = $_POST[$name];
            }
        }
        if ($setParts) {
            $values[] = $id;
            $sql = "UPDATE `$selectedTable` SET " . implode(',', $setParts) . " WHERE `$primaryKey` = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
        }
        header("Location: ?db=" . urlencode($selectedDb) . "&table=" . urlencode($selectedTable));
        exit;
    }
}

// Обработка GET удаления (с подтверждением через JS уже есть в ссылке)
if ($selectedDb && $selectedTable && $action === 'delete' && $id) {
    [$colsInfo, $primaryKey] = getColumnsInfo($pdo, $selectedTable);
    if ($primaryKey) {
        $stmt = $pdo->prepare("DELETE FROM `$selectedTable` WHERE `$primaryKey` = ?");
        $stmt->execute([$id]);
    }
    header("Location: ?db=" . urlencode($selectedDb) . "&table=" . urlencode($selectedTable));
    exit;
}

// Получение данных для отображения
$rows = [];
$colsInfo = [];
$primaryKey = null;
$foreignKeys = [];
if ($selectedDb && $selectedTable) {
    [$colsInfo, $primaryKey] = getColumnsInfo($pdo, $selectedTable);
    $foreignKeys = getForeignKeys($pdo, $selectedTable, $selectedDb);
    $stmt = $pdo->query("SELECT * FROM `$selectedTable`");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$editRow = null;
if ($action === 'edit' && $id && $selectedTable) {
    $stmt = $pdo->prepare("SELECT * FROM `$selectedTable` WHERE `$primaryKey` = ?");
    $stmt->execute([$id]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Универсальный CRUD для 30 БД</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial; margin: 20px; }
        select, button, a { margin: 5px; padding: 5px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        form { margin-top: 20px; background: #f9f9f9; padding: 10px; }
    </style>
</head>
<body>

<h1>Универсальный CRUD-интерфейс (30 БД)</h1>

<form method="get">
    <label>База данных:</label>
    <select name="db" onchange="this.form.submit()">
        <option value="">-- Выберите БД --</option>
        <?php foreach ($databases as $db): ?>
            <option value="<?= htmlspecialchars($db) ?>" <?= $selectedDb === $db ? 'selected' : '' ?>>
                <?= htmlspecialchars($db) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($selectedDb && $tables): ?>
    <form method="get" style="margin-top: 10px;">
        <input type="hidden" name="db" value="<?= htmlspecialchars($selectedDb) ?>">
        <label>Таблица:</label>
        <select name="table" onchange="this.form.submit()">
            <option value="">-- Выберите таблицу --</option>
            <?php foreach ($tables as $tbl): ?>
                <option value="<?= htmlspecialchars($tbl) ?>" <?= $selectedTable === $tbl ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tbl) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
<?php endif; ?>

<?php if ($selectedDb && $selectedTable): ?>
    <h2>Таблица: <?= htmlspecialchars($selectedTable) ?></h2>
    <a href="?db=<?= urlencode($selectedDb) ?>&table=<?= urlencode($selectedTable) ?>&action=add">➕ Добавить запись</a>
    
    <?php if ($rows): ?>
        <table>
            <thead>
                <tr>
                    <?php foreach ($colsInfo as $col): ?>
                        <th><?= htmlspecialchars($col['name']) ?></th>
                    <?php endforeach; ?>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($colsInfo as $col): ?>
                            <td>
                                <?php 
                                    $val = $row[$col['name']];
                                    $isFk = false;
                                    foreach ($foreignKeys as $fk) {
                                        if ($fk['COLUMN_NAME'] === $col['name']) {
                                            $isFk = true;
                                            $refTable = $fk['REFERENCED_TABLE_NAME'];
                                            $refCol = $fk['REFERENCED_COLUMN_NAME'];
                                            echo htmlspecialchars(getDisplayValue($pdo, $refTable, $val, $refCol));
                                            break;
                                        }
                                    }
                                    if (!$isFk) echo htmlspecialchars($val ?? '');
                                ?>
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <a href="?db=<?= urlencode($selectedDb) ?>&table=<?= urlencode($selectedTable) ?>&action=edit&id=<?= $row[$primaryKey] ?>">✏️ Ред</a>
                            <a href="?db=<?= urlencode($selectedDb) ?>&table=<?= urlencode($selectedTable) ?>&action=delete&id=<?= $row[$primaryKey] ?>" onclick="return confirm('Удалить запись?')">🗑️ Дел</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Нет данных.</p>
    <?php endif; ?>
    
    <?php if ($action === 'add' || ($action === 'edit' && $editRow)): ?>
        <h3><?= $action === 'add' ? 'Добавление' : 'Редактирование' ?></h3>
        <form method="post">
            <?php foreach ($colsInfo as $col): 
                $name = $col['name'];
                if ($name === $primaryKey && $action === 'add') continue;
                if ($name === $primaryKey && $action === 'edit') continue;
                $value = $editRow ? ($editRow[$name] ?? '') : '';
                $isFk = false;
                $fkTable = '';
                $fkColumn = '';
                foreach ($foreignKeys as $fk) {
                    if ($fk['COLUMN_NAME'] === $name) {
                        $isFk = true;
                        $fkTable = $fk['REFERENCED_TABLE_NAME'];
                        $fkColumn = $fk['REFERENCED_COLUMN_NAME'];
                        break;
                    }
                }
            ?>
                <label><?= htmlspecialchars($name) ?>:</label>
                <?php if ($isFk && $fkTable): ?>
                    <select name="<?= $name ?>">
                        <option value="">-- Не выбрано --</option>
                        <?php
                        $fkStmt = $pdo->query("SELECT `$fkColumn`, * FROM `$fkTable`");
                        $fkRows = $fkStmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($fkRows as $opt) {
                            $optId = $opt[$fkColumn];
                            $selected = ($value == $optId) ? 'selected' : '';
                            $display = $optId;
                            foreach (['name', 'title', 'full_name', 'login', 'company_name', 'description'] as $candidate) {
                                if (isset($opt[$candidate])) { $display = $opt[$candidate]; break; }
                            }
                            echo "<option value='$optId' $selected>" . htmlspecialchars($display) . "</option>";
                        }
                        ?>
                    </select><br>
                <?php elseif (!empty($col['enum'])): ?>
                    <select name="<?= $name ?>">
                        <option value="">-- Выберите --</option>
                        <?php foreach ($col['enum'] as $enumVal): ?>
                            <option value="<?= htmlspecialchars($enumVal) ?>" <?= ($value == $enumVal) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($enumVal) ?>
                            </option>
                        <?php endforeach; ?>
                    </select><br>
                <?php else: ?>
                    <input type="text" name="<?= $name ?>" value="<?= htmlspecialchars($value) ?>"><br>
                <?php endif; ?>
            <?php endforeach; ?>
            <button type="submit"><?= $action === 'add' ? 'Добавить' : 'Сохранить' ?></button>
            <a href="?db=<?= urlencode($selectedDb) ?>&table=<?= urlencode($selectedTable) ?>">Отмена</a>
        </form>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>