<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = $_SESSION['user'];
$isAdmin = $user['role'] === 'admin';
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $plate = mb_strtoupper(trim($_POST['license_plate'] ?? ''));
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $type = $_POST['vehicle_type'] ?? 'Легковий';
        $ownerId = $isAdmin && !empty($_POST['owner_id']) ? (int)$_POST['owner_id'] : (int)$user['id'];

        if (!isValidPlate($plate)) {
            $err = 'Некоректний формат державного номера (4–12 символів без пробілів).';
        } elseif ($brand === '' || $model === '' || $color === '') {
            $err = 'Заповніть марку, модель та колір автомобіля.';
        } else {
            try {
                $verified = $isAdmin ? 1 : 0;
                $pdo->prepare('INSERT INTO vehicles (owner_id, license_plate, brand, model, color, vehicle_type, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$ownerId, $plate, $brand, $model, $color, $type, $verified]);
                $msg = $isAdmin ? 'Автомобіль додано та підтверджено.' : 'Заявку на додавання авто створено. Очікуйте верифікації адміністратором.';
            } catch (PDOException $e) {
                $err = 'Автомобіль із таким державним номером уже зареєстровано в базі.';
            }
        }
    } elseif ($action === 'verify' && $isAdmin) {
        $id = (int)($_POST['id'] ?? 0);
        $state = (int)($_POST['is_verified'] ?? 1);
        $pdo->prepare('UPDATE vehicles SET is_verified = ? WHERE id = ?')->execute([$state, $id]);
        $msg = 'Статус верифікації авто оновлено.';
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($isAdmin) {
            $pdo->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$id]);
        } else {
            $pdo->prepare('DELETE FROM vehicles WHERE id = ? AND owner_id = ?')->execute([$id, $user['id']]);
        }
        $msg = 'Автомобіль видалено зі списку.';
    }
}

if ($user['role'] === 'resident') {
    $st = $pdo->prepare('SELECT v.*, u.full_name AS owner_name FROM vehicles v JOIN users u ON v.owner_id = u.id WHERE v.owner_id = ? ORDER BY v.id DESC');
    $st->execute([$user['id']]);
    $vehicles = $st->fetchAll();
} else {
    $vehicles = $pdo->query('SELECT v.*, u.full_name AS owner_name FROM vehicles v JOIN users u ON v.owner_id = u.id ORDER BY v.is_verified ASC, v.id DESC')->fetchAll();
}

$residents = $isAdmin ? $pdo->query('SELECT id, full_name FROM users WHERE role = "resident" ORDER BY full_name')->fetchAll() : [];

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>База автомобілів мешканців</h1></div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<?php if ($user['role'] !== 'security'): ?>
<div class="card">
    <h3>Додати транспортний засіб</h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="add">
        <?php if ($isAdmin): ?>
            <div class="form-group">
                <label>Власник (мешканець)</label>
                <select name="owner_id" required>
                    <?php foreach ($residents as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['full_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="form-group"><label>Державний номер</label><input type="text" name="license_plate" data-plate required placeholder="BO1234AA"></div>
        <div class="form-group"><label>Марка</label><input type="text" name="brand" required placeholder="Skoda"></div>
        <div class="form-group"><label>Модель</label><input type="text" name="model" required placeholder="Octavia"></div>
        <div class="form-group"><label>Колір</label><input type="text" name="color" required placeholder="Чорний"></div>
        <div class="form-group">
            <label>Тип ТЗ</label>
            <select name="vehicle_type">
                <option value="Легковий">Легковий</option>
                <option value="Позашляховик">Позашляховик</option>
                <option value="Електрокар">Електрокар</option>
                <option value="Мотоцикл">Мотоцикл</option>
            </select>
        </div>
        <div class="form-group" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary">Зареєструвати авто</button></div>
    </form>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead><tr><th>Держномер</th><th>Автомобіль</th><th>Колір / Тип</th><th>Власник</th><th>Верифікація LPR</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($vehicles as $v): ?>
            <tr>
                <td><strong><code><?= e($v['license_plate']) ?></code></strong></td>
                <td><?= e($v['brand'] . ' ' . $v['model']) ?></td>
                <td><?= e($v['color'] . ' (' . $v['vehicle_type'] . ')') ?></td>
                <td><?= e($v['owner_name']) ?></td>
                <td>
                    <span class="badge <?= $v['is_verified'] ? 'badge-granted' : 'badge-pending' ?>">
                        <?= $v['is_verified'] ? 'Підтверджено' : 'Очікує перевірки' ?>
                    </span>
                </td>
                <td style="white-space:nowrap;">
                    <?php if ($isAdmin): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="verify">
                            <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <input type="hidden" name="is_verified" value="<?= $v['is_verified'] ? 0 : 1 ?>">
                            <button type="submit" class="btn btn-success btn-sm"><?= $v['is_verified'] ? 'Скасувати' : 'Підтвердити' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($isAdmin || (int)$v['owner_id'] === (int)$user['id']): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Видалити автомобіль?">Видалити</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>