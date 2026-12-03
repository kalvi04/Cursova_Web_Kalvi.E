<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($fullName) < 3) $errors[] = 'Введіть коректне ПІБ.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некоректний email.';
    if (mb_strlen($phone) < 10) $errors[] = 'Некоректний телефон.';
    if (mb_strlen($password) < 6) $errors[] = 'Пароль мінімум 6 символів.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Цей email уже зареєстрований.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, "resident")')
                ->execute([$fullName, $email, $hash, $phone]);
            $success = 'Реєстрація успішна!';
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-box">
    <h2>Реєстрація мешканця ЖК</h2>
    <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?> <a href="login.php">Увійти</a></div><?php endif; ?>
    <form method="POST" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="form-group"><label>ПІБ</label><input type="text" name="full_name" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Телефон</label><input type="text" name="phone" required placeholder="+380671234567"></div>
        <div class="form-group"><label>Пароль</label><input type="password" name="password" required data-minlen="6"></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Зареєструватися</button>
    </form>
    <p style="margin-top:1rem; text-align:center; font-size:0.9rem;"><a href="login.php">Назад до входу</a></p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>