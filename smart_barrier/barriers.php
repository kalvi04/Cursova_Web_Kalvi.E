<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireRole(['admin', 'security']);

$isAdmin = $_SESSION['user']['role'] === 'admin';
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save' && $isAdmin) {
        $id = (int)($_POST['id'] ?? 0);
        $complexId = (int)($_POST['complex_id'] ?? 0);
        $name = trim($_POST['device_name'] ?? '');
        $type = $_POST['device_type'] ?? 'Шлагбаум';
        $loc = trim($_POST['location_description'] ?? '');
        $ip = trim($_POST['ip_address'] ?? '');
        $mac = mb_strtoupper(trim($_POST['mac_address'] ?? ''));
        $state = $_POST['current_state'] ?? 'closed';

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $err = 'Некоректна IP-адреса пристрою.';
        } elseif (!preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $mac)) {
            $err = 'Некоректний формат MAC-адреси.';
        } elseif ($name === '' || $loc === '') {
            $err = 'Заповніть назву та опис розташування.';
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE barriers SET complex_id=?, device_name=?, device_type=?, location_description=?, ip_address=?, mac_address=?, current_state=? WHERE id=?')
                ->execute([$complexId, $name, $type, $loc, $ip, $mac, $state, $id]);
            $msg = 'Параметри пристрою оновлено.';
        } else {
            $pdo->prepare('INSERT INTO barriers (complex_id, device_name, device_type, location_description, ip_address, mac_address, current_state) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$complexId, $name, $type, $loc, $ip, $mac, $state]);
            $msg = 'Новий смарт-шлагбаум додано в систему.';
        }
    } elseif ($action === 'change_state') {
        $id = (int)($_POST['id'] ?? 0);
        $state = $_POST['current_state'] ?? 'closed';
        $pdo->prepare('UPDATE barriers SET current_state = ? WHERE id = ?')->execute([$state, $id]);
        $msg = 'Статус пристрою змінено.';
    } elseif ($action === 'delete' && $isAdmin) {
        $pdo->prepare('DELETE FROM barriers WHERE id = ?')->execute([(int)$_POST['id']]);
        $msg = 'Пристрій видалено.';
    }
}

$editItem = null;
if ($isAdmin && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM barriers WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editItem = $st->fetch();
}

$complexes = $pdo->query('SELECT id, name FROM residential_complexes ORDER BY name')->fetchAll();
$barriers = $pdo->query('SELECT b.*, rc.name AS complex_name FROM barriers b JOIN residential_complexes rc ON b.complex_id = rc.id ORDER BY b.id DESC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>Реєстр смарт-шлагбаумів та воріт</h1></div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<?php if ($isAdmin): ?>
<div class="card">
    <h3><?= $editItem ? 'Редагування контролера проїзду' : 'Підключення нового шлагбаума / воріт' ?></h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
        <div class="form-group">
            <label>Житловий комплекс</label>
            <select name="complex_id" required>
                <?php foreach ($complexes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ($editItem['complex_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Назва пристрою</label><input type="text" name="device_name" required value="<?= e($editItem['device_name'] ?? '') ?>"></div>
        <div class="form-group">
            <label>Тип конструкції</label>
            <select name="device_type">
                <?php foreach (['Шлагбаум', 'Відкатні ворота', 'Розпашні ворота'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($editItem['device_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Опис розташування</label><input type="text" name="location_description" required value="<?= e($editItem['location_description'] ?? '') ?>"></div>
        <div class="form-group"><label>IPv4-адреса контролера</label><input type="text" name="ip_address" data-ip required placeholder="192.168.10.105" value="<?= e($editItem['ip_address'] ?? '') ?>"></div>
        <div class="form-group"><label>MAC-адреса</label><input type="text" name="mac_address" data-mac required placeholder="00:1B:44:11:3A:C9" value="<?= e($editItem['mac_address'] ?? '') ?>"></div>
        <div class="form-group">
            <label>Поточний стан</label>
            <select name="current_state">
                <option value="closed" <?= ($editItem['current_state'] ?? '') === 'closed' ? 'selected' : '' ?>>Закрито</option>
                <option value="open" <?= ($editItem['current_state'] ?? '') === 'open' ? 'selected' : '' ?>>Відкрито</option>
                <option value="maintenance" <?= ($editItem['current_state'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Техобслуговування</option>
            </select>
        </div>
        <div class="form-group" style="display:flex; align-items:flex-end; gap:0.5rem;">
            <button type="submit" class="btn btn-primary"><?= $editItem ? 'Зберегти зміни' : 'Додати пристрій' ?></button>
            <?php if ($editItem): ?><a href="barriers.php" class="btn btn-warning">Скасувати</a><?php endif; ?>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead><tr><th>ЖК</th><th>Пристрій</th><th>Тип</th><th>Локація</th><th>Мережеві дані</th><th>Стан</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($barriers as $b): ?>
            <tr>
                <td><?= e($b['complex_name']) ?></td>
                <td><strong><?= e($b['device_name']) ?></strong></td>
                <td><?= e($b['device_type']) ?></td>
                <td><?= e($b['location_description']) ?></td>
                <td><code><?= e($b['ip_address']) ?></code><br><small><?= e($b['mac_address']) ?></small></td>
                <td>
                    <span class="badge badge-<?= e($b['current_state']) ?>">
                        <?= $b['current_state'] === 'open' ? 'Відкрито' : ($b['current_state'] === 'closed' ? 'Закрито' : 'Ремонт') ?>
                    </span>
                </td>
                <td style="white-space:nowrap;">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="change_state">
                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <select name="current_state" onchange="this.form.submit()" style="padding:0.25rem; border-radius:4px;">
                            <option value="closed" <?= $b['current_state'] === 'closed' ? 'selected' : '' ?>>Закрито</option>
                            <option value="open" <?= $b['current_state'] === 'open' ? 'selected' : '' ?>>Відкрито</option>
                            <option value="maintenance" <?= $b['current_state'] === 'maintenance' ? 'selected' : '' ?>>Ремонт</option>
                        </select>
                    </form>
                    <?php if ($isAdmin): ?>
                        <a href="barriers.php?edit=<?= (int)$b['id'] ?>" class="btn btn-warning btn-sm">Ред.</a>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Видалити шлагбаум?">Вид.</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>