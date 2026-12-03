<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Заповніть усі поля для входу.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = 'Ваш обліковий запис заблоковано.';
            } else {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Невірний email або пароль.';
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-box">
    <h2>Вхід у систему SmartBarrier</h2>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="form-group">
            <label>Електронна пошта (Email)</label>
            <input type="email" name="email" required placeholder="admin@smartjk.ua" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Пароль</label>
            <input type="password" name="password" required placeholder="••••••">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Увійти</button>
    </form>
    <p style="margin-top:1rem; text-align:center; font-size:0.9rem;">
        Немає акаунту мешканця? <a href="register.php">Зареєструватися</a>
    </p>
    <div style="margin-top:1.2rem; padding:0.8rem; background:#f8fafc; border-radius:8px; font-size:0.82rem; color:#475569;">
        <strong>Тестові акаунти (пароль: 123456):</strong><br>
        Адмін: <code>admin@smartjk.ua</code><br>
        Охорона: <code>guard@smartjk.ua</code><br>
        Мешканець: <code>resident@smartjk.ua</code>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>