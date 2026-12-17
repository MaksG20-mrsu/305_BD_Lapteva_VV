<?php
$db = new PDO('sqlite:' . __DIR__ . '/../data/sto.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$msg = '';
$err = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid = $_POST['master_id'] ?? '';
    $date = $_POST['work_date'] ?? '';
    $t1 = $_POST['time_start'] ?? '';
    $t2 = $_POST['time_end'] ?? '';
    if (!$mid || !$date || $t1 === '' || $t2 === '') {
        $msg = 'Заполните все поля.';
        $err = true;
    } elseif ($t1 >= $t2) {
        $msg = 'Время начала должно быть раньше времени окончания.';
        $err = true;
    } else {
        try {
            $st = $db->prepare('INSERT INTO schedule (master_id, work_date, time_start, time_end) VALUES (?, ?, ?, ?)');
            $st->execute([$mid, $date, $t1, $t2]);
            $msg = 'Запись в график добавлена.';
        } catch (Exception $e) {
            $msg = 'Ошибка: ' . $e->getMessage();
            $err = true;
        }
    }
}

$masters = $db->query('SELECT id, name FROM masters ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$rows = $db->query('
    SELECT s.id, m.name, s.work_date, s.time_start, s.time_end
    FROM schedule s JOIN masters m ON s.master_id = m.id
    ORDER BY s.work_date, s.time_start
')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>График работы</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>График работы мастеров</h1>
<p><a href="index.php">На главную</a></p>
<?php if ($msg): ?><p class="<?= $err ? 'err' : 'msg' ?>"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

<h2>Добавить смену в график</h2>
<form method="post">
    <p>Мастер:
    <select name="master_id" required>
        <option value="">-- выберите --</option>
        <?php foreach ($masters as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
        <?php endforeach; ?>
    </select></p>
    <p>Дата: <input type="date" name="work_date" required></p>
    <p>Начало: <input type="time" name="time_start" required></p>
    <p>Окончание: <input type="time" name="time_end" required></p>
    <p><button type="submit">Добавить</button></p>
</form>

<h2>Текущий график</h2>
<table>
<tr><th>Мастер</th><th>Дата</th><th>Начало</th><th>Окончание</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
    <td><?= htmlspecialchars($r['name']) ?></td>
    <td><?= $r['work_date'] ?></td>
    <td><?= $r['time_start'] ?></td>
    <td><?= $r['time_end'] ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>