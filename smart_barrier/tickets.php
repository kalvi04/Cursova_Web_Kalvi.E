<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireRole(['admin', 'security']);

$user = $_SESSION['user'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $barrierId = (int)($_POST['barrier_id'] ?? 0);
        $title = trim($_POST['issue_title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';

        if ($title === '' || $desc === '') {
            $err = 'Вкажіть заголовок та опис несправності.';
        } else {
            $pdo->prepare('INSERT INTO maintenance_tickets (barrier_id, reported_by, issue_title, description, priority, status) VALUES (?, ?, ?, ?, ?, "new")')
                ->execute([$barrierId, $user['id'], $title, $desc, $priority]);
            $msg = 'Заявку на технічне обслуговування створено.';
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'in_progress';
        $note = trim($_POST['technician_note'] ?? '');
        $pdo->prepare('UPDATE maintenance_tickets SET status = ?, technician_note = ? WHERE id = ?')->execute([$status, $note, $id]);
        $msg = 'Статус заявки оновлено.';
    } elseif ($action === 'delete' && $user['role'] === 'admin') {
        $pdo->prepare('DELETE FROM maintenance_tickets WHERE id = ?')->execute([(int)$_POST['id']]);
        $msg = 'Заявку видалено.';
    }
}

$barriers = $pdo->query('SELECT b.id, b.device_name, rc.name AS complex_name FROM barriers b JOIN residential_complexes rc ON b.complex_id = rc.id ORDER BY rc.name')->fetchAll();
$tickets = $pdo->query('
    SELECT t.*, b.device_name, rc.name AS complex_name, u.full_name AS reporter_name
    FROM maintenance_tickets t
    JOIN barriers b ON t.barrier_id = b.id
    JOIN residential_complexes rc ON b.complex_id = rc.id
    JOIN users u ON t.reported_by = u.id
    ORDER BY t.id DESC
')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>Заявки на технічне обслуговування та ремонт</h1></div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h3>Зареєструвати несправність обладнання</h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label>Пристрій (шлагбаум / ворота)</label>
            <select name="barrier_id" required>
                <?php foreach ($barriers as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['complex_name'] . ' — ' . $b['device_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Короткий заголовок проблеми</label><input type="text" name="issue_title" required placeholder="Не працює підсвітка стріли"></div>
        <div class="form-group">
            <label>Пріоритет</label>
            <select name="priority">
                <option value="low">Низький</option>
                <option value="medium" selected>Середній</option>
                <option value="high">Високий</option>
                <option value="critical">Критичний</option>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;"><label>Детальний опис несправності</label><textarea name="description" rows="2" required></textarea></div>
        <div class="form-group"><button type="submit" class="btn btn-primary">Створити заявку</button></div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Дата</th><th>Пристрій</th><th>Проблема</th><th>Пріоритет</th><th>Статус</th><th>Коментар інженера</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td><?= e($t['created_at']) ?><br><small>Автор: <?= e($t['reporter_name']) ?></small></td>
                <td><?= e($t['complex_name'] . ' — ' . $t['device_name']) ?></td>
                <td><strong><?= e($t['issue_title']) ?></strong><br><small><?= e($t['description']) ?></small></td>
                <td><span class="badge badge-<?= e($t['priority']) ?>"><?= e($t['priority']) ?></span></td>
                <td><span class="badge badge-<?= e($t['status']) ?>"><?= $t['status'] === 'new' ? 'Нова' : ($t['status'] === 'in_progress' ? 'В роботі' : 'Вирішено') ?></span></td>
                <td>
                    <form method="POST" style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <select name="status" style="padding:0.25rem; border-radius:4px;">
                            <option value="new" <?= $t['status'] === 'new' ? 'selected' : '' ?>>Нова</option>
                            <option value="in_progress" <?= $t['status'] === 'in_progress' ? 'selected' : '' ?>>В роботі</option>
                            <option value="resolved" <?= $t['status'] === 'resolved' ? 'selected' : '' ?>>Вирішено</option>
                        </select>
                        <input type="text" name="technician_note" placeholder="Примітка..." value="<?= e($t['technician_note'] ?? '') ?>" style="padding:0.25rem; border-radius:4px; border:1px solid #cbd5e1;">
                        <button type="submit" class="btn btn-success btn-sm">Оновити</button>
                    </form>
                </td>
                <td>
                    <?php if ($user['role'] === 'admin'): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Видалити заявку?">Вид.</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>