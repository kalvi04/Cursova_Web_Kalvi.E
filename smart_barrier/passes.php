<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = $_SESSION['user'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $barrierId = (int)($_POST['barrier_id'] ?? 0);
        $guestName = trim($_POST['guest_name'] ?? '');
        $guestPhone = trim($_POST['guest_phone'] ?? '');
        $plate = mb_strtoupper(trim($_POST['license_plate'] ?? ''));
        $purpose = trim($_POST['purpose'] ?? '');
        $hours = max(1, min(72, (int)($_POST['hours'] ?? 4)));

        if (!isValidPlate($plate)) {
            $err = 'Некоректний держномер гостя.';
        } elseif ($guestName === '' || $guestPhone === '' || $purpose === '') {
            $err = 'Заповніть усі поля гостьової перепустки.';
        } else {
            $pdo->prepare('INSERT INTO guest_passes (created_by, barrier_id, guest_name, guest_phone, license_plate, purpose, valid_from, valid_until, pass_status) VALUES (?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? HOUR), "active")')
                ->execute([$user['id'], $barrierId, $guestName, $guestPhone, $plate, $purpose, $hours]);
            $msg = "Тимчасову перепустку для авто {$plate} оформлено на {$hours} год.";
        }
    } elseif ($action === 'cancel') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE guest_passes SET pass_status = "expired" WHERE id = ?')->execute([$id]);
        $msg = 'Перепустку анульовано.';
    }
}

$barriers = $pdo->query('SELECT b.id, b.device_name, rc.name AS complex_name FROM barriers b JOIN residential_complexes rc ON b.complex_id = rc.id ORDER BY rc.name')->fetchAll();

if ($user['role'] === 'resident') {
    $st = $pdo->prepare('SELECT gp.*, b.device_name, u.full_name AS author_name FROM guest_passes gp JOIN barriers b ON gp.barrier_id = b.id JOIN users u ON gp.created_by = u.id WHERE gp.created_by = ? ORDER BY gp.id DESC');
    $st->execute([$user['id']]);
    $passes = $st->fetchAll();
} else {
    $passes = $pdo->query('SELECT gp.*, b.device_name, u.full_name AS author_name FROM guest_passes gp JOIN barriers b ON gp.barrier_id = b.id JOIN users u ON gp.created_by = u.id ORDER BY gp.id DESC')->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>Тимчасові гостьові перепустки</h1></div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h3>Оформити перепустку для гостя / кур’єра / таксі</h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label>Точка в’їзду (шлагбаум)</label>
            <select name="barrier_id" required>
                <?php foreach ($barriers as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['complex_name'] . ' — ' . $b['device_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>ПІБ гостя або служба</label><input type="text" name="guest_name" required placeholder="Кур’єр Glovo / Іваненко П."></div>
        <div class="form-group"><label>Телефон гостя</label><input type="text" name="guest_phone" required placeholder="+380670001122"></div>
        <div class="form-group"><label>Держномер авто</label><input type="text" name="license_plate" data-plate required placeholder="AA5678CC"></div>
        <div class="form-group"><label>Мета візиту</label><input type="text" name="purpose" required placeholder="Доставка меблів / Гості"></div>
        <div class="form-group"><label>Термін дії (годин)</label><input type="number" name="hours" min="1" max="72" value="4" required></div>
        <div class="form-group" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary">Видати перепустку</button></div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Номер авто</th><th>Гість / Телефон</th><th>Шлагбаум</th><th>Мета</th><th>Дійсна до</th><th>Хто видав</th><th>Статус</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($passes as $p): ?>
            <tr>
                <td><strong><code><?= e($p['license_plate']) ?></code></strong></td>
                <td><?= e($p['guest_name']) ?><br><small><?= e($p['guest_phone']) ?></small></td>
                <td><?= e($p['device_name']) ?></td>
                <td><?= e($p['purpose']) ?></td>
                <td><?= e($p['valid_until']) ?></td>
                <td><?= e($p['author_name']) ?></td>
                <td><span class="badge badge-<?= e($p['pass_status']) ?>"><?= $p['pass_status'] === 'active' ? 'Активна' : ($p['pass_status'] === 'used' ? 'Використана' : 'Закінчилась') ?></span></td>
                <td>
                    <?php if ($p['pass_status'] === 'active'): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Анулювати</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>