<?php
$db = new PDO('sqlite:' . __DIR__ . '/../data/sto.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$msg = '';
$err = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = (int)($_POST['service_id'] ?? 0);
    $master_id  = (int)($_POST['master_id'] ?? 0);
    $name = trim($_POST['client_name'] ?? '');
    $phone = trim($_POST['client_phone'] ?? '');
    $slot = $_POST['appointment_datetime'] ?? '';

    $st = $db->prepare('SELECT COUNT(*) FROM master_services WHERE master_id = ? AND service_id = ?');
    $st->execute([$master_id, $service_id]);
    if (!$st->fetchColumn()) {
        $msg = 'Выбранный мастер не оказывает такую услугу.';
        $err = true;
    } elseif ($name === '' || $slot === '') {
        $msg = 'Укажите имя и выберите время.';
        $err = true;
    } else {
        $st = $db->prepare('SELECT COUNT(*) FROM appointments WHERE master_id = ? AND appointment_datetime = ?');
        $st->execute([$master_id, $slot]);
        if ($st->fetchColumn()) {
            $msg = 'Это время уже занято, выберите другое.';
            $err = true;
        } else {
            $st = $db->prepare('INSERT INTO appointments (master_id, service_id, client_name, client_phone, appointment_datetime) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$master_id, $service_id, $name, $phone, $slot]);
            $msg = 'Вы записаны на ' . date('d.m.Y H:i', strtotime($slot)) . '.';
            $service_id = 0;
            $master_id = 0;
        }
    }
} else {
    $service_id = (int)($_GET['service_id'] ?? 0);
    $master_id  = (int)($_GET['master_id'] ?? 0);
}

$services = $db->query('SELECT id, name, price, duration_minutes FROM services ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

$masters = [];
if ($service_id) {
    $st = $db->prepare('SELECT m.id, m.name FROM masters m JOIN master_services ms ON m.id = ms.master_id WHERE ms.service_id = ? ORDER BY m.name');
    $st->execute([$service_id]);
    $masters = $st->fetchAll(PDO::FETCH_ASSOC);
    $ids = array_column($masters, 'id');
    if (!in_array($master_id, $ids)) {
        $master_id = 0;
    }
}

$times = [];
$duration = 0;
if ($service_id && $master_id) {
    $st = $db->prepare('SELECT duration_minutes FROM services WHERE id = ?');
    $st->execute([$service_id]);
    $duration = (int)$st->fetchColumn();

    $st = $db->prepare('SELECT a.appointment_datetime, s.duration_minutes FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.master_id = ?');
    $st->execute([$master_id]);
    $busy = [];
    foreach ($st as $b) {
        $bs = strtotime($b['appointment_datetime']);
        $busy[] = [$bs, $bs + (int)$b['duration_minutes'] * 60];
    }

    $st = $db->prepare('SELECT work_date, time_start, time_end FROM schedule WHERE master_id = ? ORDER BY work_date, time_start');
    $st->execute([$master_id]);
    $now = time();
    foreach ($st as $row) {
        $start = strtotime($row['work_date'] . ' ' . $row['time_start']);
        $end = strtotime($row['work_date'] . ' ' . $row['time_end']);
        for ($t = $start; $t + $duration * 60 <= $end; $t += 1800) {
            if ($t < $now) continue;
            $free = true;
            foreach ($busy as $b) {
                if ($t < $b[1] && $t + $duration * 60 > $b[0]) { $free = false; break; }
            }
            if ($free) $times[] = date('Y-m-d H:i', $t);
        }
    }
}

$appts = $db->query('
    SELECT a.appointment_datetime, a.client_name, a.client_phone, m.name AS master_name, s.name AS service_name
    FROM appointments a
    JOIN masters m ON a.master_id = m.id
    JOIN services s ON a.service_id = s.id
    ORDER BY a.appointment_datetime
')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Запись клиента</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Запись клиента</h1>
<p><a href="index.php">На главную</a></p>
<?php if ($msg): ?><p class="<?= $err ? 'err' : 'msg' ?>"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

<h2>Шаг 1. Услуга и мастер</h2>
<form method="get" action="appointment.php">
    <p>Услуга:
    <select name="service_id" required onchange="this.form.submit();">
        <option value="">-- выберите --</option>
        <?php foreach ($services as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $service_id == $s['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['name']) ?> (<?= $s['duration_minutes'] ?> мин, <?= number_format($s['price'], 2) ?> руб.)
            </option>
        <?php endforeach; ?>
    </select></p>

    <?php if ($service_id): ?>
        <p>Мастер (только выполняющие выбранную услугу):
        <select name="master_id" required onchange="this.form.submit();">
            <option value="">-- выберите --</option>
            <?php foreach ($masters as $m): ?>
                <option value="<?= $m['id'] ?>" <?= $master_id == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['name']) ?></option>
            <?php endforeach; ?>
        </select></p>
        <?php if (!$masters): ?><p class="hint">По этой услуге мастера не назначены.</p><?php endif; ?>
    <?php endif; ?>
</form>

<?php if ($service_id && $master_id): ?>
    <h2>Шаг 2. Свободное время и данные клиента</h2>
    <?php if ($times): ?>
        <form method="post" action="appointment.php">
            <input type="hidden" name="service_id" value="<?= $service_id ?>">
            <input type="hidden" name="master_id" value="<?= $master_id ?>">
            <p>Время:
            <select name="appointment_datetime" required>
                <option value="">-- выберите --</option>
                <?php foreach ($times as $t): ?>
                    <option value="<?= $t ?>"><?= date('d.m.Y H:i', strtotime($t)) ?></option>
                <?php endforeach; ?>
            </select></p>
            <p>Ваше имя: <input type="text" name="client_name" required></p>
            <p>Телефон: <input type="text" name="client_phone"></p>
            <p><button type="submit">Записаться</button></p>
        </form>
    <?php else: ?>
        <p class="hint">У мастера нет свободного времени: добавьте смены в график работы.</p>
    <?php endif; ?>
<?php endif; ?>

<h2>Записи</h2>
<table>
<tr><th>Дата и время</th><th>Клиент</th><th>Телефон</th><th>Мастер</th><th>Услуга</th></tr>
<?php foreach ($appts as $a): ?>
<tr>
    <td><?= date('d.m.Y H:i', strtotime($a['appointment_datetime'])) ?></td>
    <td><?= htmlspecialchars($a['client_name']) ?></td>
    <td><?= htmlspecialchars($a['client_phone'] ?: '-') ?></td>
    <td><?= htmlspecialchars($a['master_name']) ?></td>
    <td><?= htmlspecialchars($a['service_name']) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>