<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = $_SESSION['user'];
$filterDecision = $_GET['decision'] ?? '';

$sql = 'SELECT l.*, b.device_name, rc.name AS complex_name, u.full_name AS user_name
        FROM access_logs l
        JOIN barriers b ON l.barrier_id = b.id
        JOIN residential_complexes rc ON b.complex_id = rc.id
        LEFT JOIN users u ON l.user_id = u.id
        WHERE 1=1';
$params = [];

if ($user['role'] === 'resident') {
    $sql .= ' AND l.user_id = ?';
    $params[] = $user['id'];
}
if (in_array($filterDecision, ['granted', 'denied'], true)) {
    $sql .= ' AND l.decision = ?';
    $params[] = $filterDecision;
}
$sql .= ' ORDER BY l.event_time DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Журнал подій та проїздів</h1>
    <div style="display:flex; gap:0.5rem;">
        <a href="logs.php" class="btn btn-primary btn-sm">Усі події</a>
        <a href="logs.php?decision=granted" class="btn btn-success btn-sm">Дозволені</a>
        <a href="logs.php?decision=denied" class="btn btn-danger btn-sm">Відмови</a>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Час події</th><th>ЖК / Шлагбаум</th><th>Розпізнаний номер</th><th>Метод доступу</th><th>Напрямок</th><th>Користувач</th><th>Рішення</th><th>Примітка</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td><?= e($l['event_time']) ?></td>
                <td><?= e($l['complex_name'] . ' — ' . $l['device_name']) ?></td>
                <td><strong><code><?= e($l['recognized_plate']) ?></code></strong></td>
                <td><?= e($l['access_method']) ?></td>
                <td><?= e($l['direction']) ?></td>
                <td><?= e($l['user_name'] ?? 'Неідентифікований') ?></td>
                <td><span class="badge badge-<?= e($l['decision']) ?>"><?= $l['decision'] === 'granted' ? 'Дозволено' : 'Відмовлено' ?></span></td>
                <td><small style="color:var(--muted);"><?= e($l['denial_reason'] ?? '—') ?></small></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>