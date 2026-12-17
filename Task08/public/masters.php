<?php
$db = new PDO('sqlite:' . __DIR__ . '/../data/sto.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$msg = '';
$err = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $services = $_POST['services'] ?? [];
    if ($name === '') {
        $msg = 'Укажите ФИО мастера.';
        $err = true;
    } else {
        try {
            $db->beginTransaction();
            $st = $db->prepare('INSERT INTO masters (name, phone) VALUES (?, ?)');
            $st->execute([$name, $phone]);
            $mid = $db->lastInsertId();
            $st = $db->prepare('INSERT INTO master_services (master_id, service_id) VALUES (?, ?)');
            foreach ($services as $sid) {
                $st->execute([$mid, $sid]);
            }
            $db->commit();
            $msg = 'Мастер добавлен.';
        } catch (Exception $e) {
            $db->rollBack();
            $msg = 'Ошибка: ' . $e->getMessage();
            $err = true;
        }
    }
}

$masters = $db->query("
    SELECT m.id, m.name, m.phone, GROUP_CONCAT(s.name, ', ') AS services
    FROM masters m
    LEFT JOIN master_services ms ON m.id = ms.master_id
    LEFT JOIN services s ON ms.service_id = s.id
    GROUP BY m.id
    ORDER BY m.name
")->fetchAll(PDO::FETCH_ASSOC);

$all_services = $db->query('SELECT id, name FROM services ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Мастера</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Мастера</h1>
<p><a href="index.php">На главную</a></p>
<?php if ($msg): ?><p class="<?= $err ? 'err' : 'msg' ?>"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

<h2>Добавить мастера</h2>
<form method="post">
    <p>ФИО: <input type="text" name="name" required></p>
    <p>Телефон: <input type="text" name="phone"></p>
    <p>Услуги, которые может выполнять:<br>
    <?php foreach ($all_services as $s): ?>
        <label><input type="checkbox" name="services[]" value="<?= $s['id'] ?>"> <?= htmlspecialchars($s['name']) ?></label><br>
    <?php endforeach; ?>
    </p>
    <p><button type="submit">Добавить</button></p>
</form>

<h2>Список мастеров</h2>
<table>
<tr><th>№</th><th>ФИО</th><th>Телефон</th><th>Услуги</th></tr>
<?php foreach ($masters as $m): ?>
<tr>
    <td><?= $m['id'] ?></td>
    <td><?= htmlspecialchars($m['name']) ?></td>
    <td><?= htmlspecialchars($m['phone'] ?: '-') ?></td>
    <td><?= htmlspecialchars($m['services'] ?: 'не заданы') ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>