<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = $_SESSION['user'];
$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_barrier') {
        $barrierId = (int)($_POST['barrier_id'] ?? 0);
        $newState = ($_POST['target_state'] ?? 'closed') === 'open' ? 'open' : 'closed';

        $stmt = $pdo->prepare('SELECT * FROM barriers WHERE id = ?');
        $stmt->execute([$barrierId]);
        $barrier = $stmt->fetch();

        if ($barrier) {
            if ($barrier['current_state'] === 'maintenance') {
                $message = 'Пристрій на техобслуговуванні!';
                $msgType = 'error';
            } else {
                $pdo->prepare('UPDATE barriers SET current_state = ? WHERE id = ?')->execute([$newState, $barrierId]);
                if ($newState === 'open') {
                    $method = $user['role'] === 'security' ? 'Пульт охорони' : 'Веб-інтерфейс';
                    $pdo->prepare('INSERT INTO access_logs (barrier_id, user_id, recognized_plate, access_method, direction, decision) VALUES (?, ?, "РУЧНИЙ_ЗАПУСК", ?, "В\'їзд", "granted")')
                        ->execute([$barrierId, $user['id'], $method]);
                }
                $message = 'Стан пристрою «' . $barrier['device_name'] . '» змінено на: ' . ($newState === 'open' ? 'ВІДКРИТО' : 'ЗАКРИТО');
            }
        }
    } elseif ($action === 'simulate_lpr') {
        $barrierId = (int)($_POST['barrier_id'] ?? 0);
        $plate = mb_strtoupper(trim($_POST['license_plate'] ?? ''));
        $direction = ($_POST['direction'] ?? "В'їзд") === 'Виїзд' ? 'Виїзд' : "В'їзд";

        if (!isValidPlate($plate)) {
            $message = 'Некоректний формат номера авто.';
            $msgType = 'error';
        } else {
            $vStmt = $pdo->prepare('SELECT * FROM vehicles WHERE license_plate = ? AND is_verified = 1 LIMIT 1');
            $vStmt->execute([$plate]);
            $vehicle = $vStmt->fetch();

            $pStmt = $pdo->prepare('SELECT * FROM guest_passes WHERE license_plate = ? AND barrier_id = ? AND pass_status = "active" AND NOW() BETWEEN valid_from AND valid_until LIMIT 1');
            $pStmt->execute([$plate, $barrierId]);
            $pass = $pStmt->fetch();

            if ($vehicle) {
                $pdo->prepare('UPDATE barriers SET current_state = "open" WHERE id = ?')->execute([$barrierId]);
                $pdo->prepare('INSERT INTO access_logs (barrier_id, user_id, recognized_plate, access_method, direction, decision) VALUES (?, ?, ?, "LPR-камера", ?, "granted")')
                    ->execute([$barrierId, $vehicle['owner_id'], $plate, $direction]);
                $message = "LPR-камера: номер {$plate} підтверджено (мешканець). Шлагбаум відкрито!";
            } elseif ($pass) {
                $pdo->prepare('UPDATE barriers SET current_state = "open" WHERE id = ?')->execute([$barrierId]);
                $pdo->prepare('UPDATE guest_passes SET pass_status = "used" WHERE id = ?')->execute([$pass['id']]);
                $pdo->prepare('INSERT INTO access_logs (barrier_id, user_id, recognized_plate, access_method, direction, decision) VALUES (?, ?, ?, "Гостьова перепустка", ?, "granted")')
                    ->execute([$barrierId, $pass['created_by'], $plate, $direction]);
                $message = "LPR-камера: гостьову перепустку для {$plate} підтверджено. Шлагбаум відкрито!";
            } else {
                $reason = 'Номер відсутній у базі підтверджених авто або прострочена перепустка';
                $pdo->prepare('INSERT INTO access_logs (barrier_id, user_id, recognized_plate, access_method, direction, decision, denial_reason) VALUES (?, NULL, ?, "LPR-камера", ?, "denied", ?)')
                    ->execute([$barrierId, $plate, $direction, $reason]);
                $message = "Доступ заборонено для {$plate}: {$reason}.";
                $msgType = 'error';
            }
        }
    }
}

if ($user['role'] === 'resident') {
    $stmt = $pdo->prepare('SELECT DISTINCT b.*, rc.name AS complex_name FROM barriers b JOIN residential_complexes rc ON b.complex_id = rc.id JOIN apartments a ON a.complex_id = rc.id WHERE a.owner_id = ?');
    $stmt->execute([$user['id']]);
    $barriers = $stmt->fetchAll();
} else {
    $barriers = $pdo->query('SELECT b.*, rc.name AS complex_name FROM barriers b JOIN residential_complexes rc ON b.complex_id = rc.id ORDER BY rc.name, b.device_name')->fetchAll();
}

$stats = [
    'barriers' => $pdo->query('SELECT COUNT(*) FROM barriers')->fetchColumn(),
    'vehicles' => $pdo->query('SELECT COUNT(*) FROM vehicles WHERE is_verified = 1')->fetchColumn(),
    'passes'   => $pdo->query('SELECT COUNT(*) FROM guest_passes WHERE pass_status = "active"')->fetchColumn(),
    'tickets'  => $pdo->query('SELECT COUNT(*) FROM maintenance_tickets WHERE status != "resolved"')->fetchColumn(),
];

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Панель управління смарт-шлагбаумами</h1>
        <p style="color:var(--muted);">Моніторинг точок доступу в реальному часі та дистанційне керування</p>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>"><?= e($message) ?></div><?php endif; ?>

<div class="grid-cards">
    <div class="card"><p>Точок доступу</p><h2><?= (int)$stats['barriers'] ?> пристроїв</h2></div>
    <div class="card"><p>Підтверджених авто</p><h2><?= (int)$stats['vehicles'] ?> авто</h2></div>
    <div class="card"><p>Активних перепусток</p><h2><?= (int)$stats['passes'] ?> шт.</h2></div>
    <div class="card"><p>Заявок на ремонт</p><h2><?= (int)$stats['tickets'] ?> заявок</h2></div>
</div>

<h2 style="margin-bottom:1rem;">Доступні шлагбауми та ворота</h2>
<?php if (empty($barriers)): ?>
    <div class="alert alert-error">За вашим акаунтом ще не закріплено квартири. Зверніться до адміністратора.</div>
<?php else: ?>
<div class="grid-cards">
    <?php foreach ($barriers as $b): ?>
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.6rem;">
                <span class="badge badge-<?= e($b['current_state']) ?>">
                    <?= $b['current_state'] === 'open' ? 'ВІДКРИТО' : ($b['current_state'] === 'closed' ? 'ЗАКРИТО' : 'ТЕХОБСЛУГОВУВАННЯ') ?>
                </span>
                <small style="color:var(--muted);"><?= e($b['device_type']) ?></small>
            </div>
            <h3><?= e($b['device_name']) ?></h3>
            <p><strong>ЖК:</strong> <?= e($b['complex_name']) ?></p>
            <p><strong>Локація:</strong> <?= e($b['location_description']) ?></p>
            <p><strong>IP / MAC:</strong> <code><?= e($b['ip_address']) ?></code> | <code><?= e($b['mac_address']) ?></code></p>
            <?php if ($b['current_state'] !== 'maintenance'): ?>
                <form method="POST" style="margin-top:1rem;">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="toggle_barrier">
                    <input type="hidden" name="barrier_id" value="<?= (int)$b['id'] ?>">
                    <?php if ($b['current_state'] === 'closed'): ?>
                        <input type="hidden" name="target_state" value="open">
                        <button type="submit" class="btn btn-success" style="width:100%;">Відкрити проїзд</button>
                    <?php else: ?>
                        <input type="hidden" name="target_state" value="closed">
                        <button type="submit" class="btn btn-danger" style="width:100%;">Закрити проїзд</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($barriers)): ?>
<div class="card">
    <h3>📷 Симулятор розпізнавання номерів (LPR-камера)</h3>
    <p style="margin-bottom:1rem;">Спробуйте номери: <code>BO4521CK</code> (мешканець), <code>AA1234BB</code> (гість) або <code>XX0000XX</code> (чужий).</p>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="simulate_lpr">
        <div class="form-group">
            <label>Шлагбаум</label>
            <select name="barrier_id" required>
                <?php foreach ($barriers as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= e($b['complex_name'] . ' — ' . $b['device_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Державний номер</label><input type="text" name="license_plate" data-plate required placeholder="BO4521CK"></div>
        <div class="form-group">
            <label>Напрямок</label>
            <select name="direction"><option value="В'їзд">В'їзд</option><option value="Виїзд">Виїзд</option></select>
        </div>
        <div class="form-group" style="display:flex; align-items:flex-end;">
            <button type="submit" class="btn btn-primary" style="width:100%;">Зчитати номер</button>
        </div>
    </form>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>