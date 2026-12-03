<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireRole(['admin']);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_complex') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $buildings = max(1, (int)($_POST['total_buildings'] ?? 1));
        $company = trim($_POST['management_company'] ?? '');
        $phone = trim($_POST['contact_phone'] ?? '');

        if ($name === '' || $city === '' || $address === '' || $company === '' || $phone === '') {
            $err = 'Усі поля житлового комплексу є обов’язковими.';
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE residential_complexes SET name=?, city=?, address=?, total_buildings=?, management_company=?, contact_phone=? WHERE id=?')
                ->execute([$name, $city, $address, $buildings, $company, $phone, $id]);
            $msg = 'Дані житлового комплексу оновлено.';
        } else {
            $pdo->prepare('INSERT INTO residential_complexes (name, city, address, total_buildings, management_company, contact_phone) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$name, $city, $address, $buildings, $company, $phone]);
            $msg = 'Новий житловий комплекс додано.';
        }
    } elseif ($action === 'delete_complex') {
        $pdo->prepare('DELETE FROM residential_complexes WHERE id = ?')->execute([(int)$_POST['id']]);
        $msg = 'Житловий комплекс видалено.';
    } elseif ($action === 'save_apartment') {
        $complexId = (int)($_POST['complex_id'] ?? 0);
        $ownerId = (int)($_POST['owner_id'] ?? 0);
        $building = trim($_POST['building_number'] ?? '');
        $entrance = max(1, (int)($_POST['entrance_number'] ?? 1));
        $floor = max(1, (int)($_POST['floor'] ?? 1));
        $aptNum = trim($_POST['apartment_number'] ?? '');
        $area = (float)($_POST['area_sqm'] ?? 0);
        $quota = max(0, (int)($_POST['parking_quota'] ?? 1));

        if ($complexId <= 0 || $ownerId <= 0 || $building === '' || $aptNum === '' || $area <= 0) {
            $err = 'Заповніть коректно всі поля квартири.';
        } else {
            $pdo->prepare('INSERT INTO apartments (complex_id, owner_id, building_number, entrance_number, floor, apartment_number, area_sqm, parking_quota) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$complexId, $ownerId, $building, $entrance, $floor, $aptNum, $area, $quota]);
            $msg = 'Квартиру успішно прив’язано до мешканця.';
        }
    } elseif ($action === 'delete_apartment') {
        $pdo->prepare('DELETE FROM apartments WHERE id = ?')->execute([(int)$_POST['id']]);
        $msg = 'Запис про квартиру видалено.';
    }
}

$editComplex = null;
if (isset($_GET['edit_complex'])) {
    $st = $pdo->prepare('SELECT * FROM residential_complexes WHERE id = ?');
    $st->execute([(int)$_GET['edit_complex']]);
    $editComplex = $st->fetch();
}

$complexes = $pdo->query('SELECT * FROM residential_complexes ORDER BY id DESC')->fetchAll();
$residents = $pdo->query('SELECT id, full_name, email FROM users WHERE role = "resident" ORDER BY full_name')->fetchAll();
$apartments = $pdo->query('
    SELECT a.*, rc.name AS complex_name, u.full_name AS owner_name
    FROM apartments a
    JOIN residential_complexes rc ON a.complex_id = rc.id
    JOIN users u ON a.owner_id = u.id
    ORDER BY a.id DESC
')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h1>Житлові комплекси та об’єкти нерухомості</h1></div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h3><?= $editComplex ? 'Редагувати ЖК' : 'Додати новий житловий комплекс' ?></h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="save_complex">
        <input type="hidden" name="id" value="<?= (int)($editComplex['id'] ?? 0) ?>">
        <div class="form-group"><label>Назва ЖК</label><input type="text" name="name" required value="<?= e($editComplex['name'] ?? '') ?>"></div>
        <div class="form-group"><label>Місто</label><input type="text" name="city" required value="<?= e($editComplex['city'] ?? '') ?>"></div>
        <div class="form-group"><label>Адреса</label><input type="text" name="address" required value="<?= e($editComplex['address'] ?? '') ?>"></div>
        <div class="form-group"><label>Кількість будинків</label><input type="number" name="total_buildings" min="1" required value="<?= (int)($editComplex['total_buildings'] ?? 1) ?>"></div>
        <div class="form-group"><label>Керуюча компанія</label><input type="text" name="management_company" required value="<?= e($editComplex['management_company'] ?? '') ?>"></div>
        <div class="form-group"><label>Телефон диспетчерської</label><input type="text" name="contact_phone" required value="<?= e($editComplex['contact_phone'] ?? '') ?>"></div>
        <div class="form-group" style="display:flex; align-items:flex-end; gap:0.5rem;">
            <button type="submit" class="btn btn-primary"><?= $editComplex ? 'Оновити' : 'Зберегти ЖК' ?></button>
            <?php if ($editComplex): ?><a href="complexes.php" class="btn btn-warning">Скасувати</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Назва ЖК</th><th>Місто та адреса</th><th>Будинків</th><th>Керуюча компанія</th><th>Телефон</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($complexes as $c): ?>
            <tr>
                <td><?= (int)$c['id'] ?></td>
                <td><strong><?= e($c['name']) ?></strong></td>
                <td><?= e($c['city'] . ', ' . $c['address']) ?></td>
                <td><?= (int)$c['total_buildings'] ?></td>
                <td><?= e($c['management_company']) ?></td>
                <td><?= e($c['contact_phone']) ?></td>
                <td style="white-space:nowrap;">
                    <a href="complexes.php?edit_complex=<?= (int)$c['id'] ?>" class="btn btn-warning btn-sm">Редагувати</a>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="delete_complex">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Видалити ЖК та всі пов’язані пристрої?">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Прив’язка квартири до мешканця</h3>
    <form method="POST" class="form-grid" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="save_apartment">
        <div class="form-group">
            <label>Житловий комплекс</label>
            <select name="complex_id" required>
                <?php foreach ($complexes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Власник (мешканець)</label>
            <select name="owner_id" required>
                <?php foreach ($residents as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['full_name'] . ' (' . $r['email'] . ')') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Корпус / Будинок</label><input type="text" name="building_number" required placeholder="1-Б"></div>
        <div class="form-group"><label>Під’їзд</label><input type="number" name="entrance_number" min="1" value="1" required></div>
        <div class="form-group"><label>Поверх</label><input type="number" name="floor" min="1" value="1" required></div>
        <div class="form-group"><label>№ квартири</label><input type="text" name="apartment_number" required placeholder="12"></div>
        <div class="form-group"><label>Площа (м²)</label><input type="number" step="0.1" name="area_sqm" required placeholder="65.5"></div>
        <div class="form-group"><label>Квота паркомісць</label><input type="number" name="parking_quota" min="0" value="1" required></div>
        <div class="form-group" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-success">Додати квартиру</button></div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>ЖК</th><th>Власник</th><th>Будинок / Під’їзд / Поверх</th><th>Квартира</th><th>Площа</th><th>Паркомісць</th><th>Дії</th></tr></thead>
        <tbody>
        <?php foreach ($apartments as $a): ?>
            <tr>
                <td><?= e($a['complex_name']) ?></td>
                <td><?= e($a['owner_name']) ?></td>
                <td>Буд. <?= e($a['building_number']) ?>, під. <?= (int)$a['entrance_number'] ?>, пов. <?= (int)$a['floor'] ?></td>
                <td><strong>кв. <?= e($a['apartment_number']) ?></strong></td>
                <td><?= e($a['area_sqm']) ?> м²</td>
                <td><?= (int)$a['parking_quota'] ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="delete_apartment">
                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Видалити запис про квартиру?">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>