<?php
require_once __DIR__ . '/auth.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBarrier — Управління шлагбаумами ЖК</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if ($user): ?>
<nav class="navbar">
    <a href="index.php" class="brand">🚧 SmartBarrier ЖК</a>
    <div class="nav-links">
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Пульт керування</a>
        <?php if ($user['role'] === 'admin'): ?>
            <a href="complexes.php" class="<?= $currentPage === 'complexes.php' ? 'active' : '' ?>">ЖК та квартири</a>
        <?php endif; ?>
        <?php if (in_array($user['role'], ['admin', 'security'], true)): ?>
            <a href="barriers.php" class="<?= $currentPage === 'barriers.php' ? 'active' : '' ?>">Шлагбауми</a>
        <?php endif; ?>
        <a href="vehicles.php" class="<?= $currentPage === 'vehicles.php' ? 'active' : '' ?>">Автомобілі</a>
        <a href="passes.php" class="<?= $currentPage === 'passes.php' ? 'active' : '' ?>">Гостьові перепустки</a>
        <a href="logs.php" class="<?= $currentPage === 'logs.php' ? 'active' : '' ?>">Журнал подій</a>
        <?php if (in_array($user['role'], ['admin', 'security'], true)): ?>
            <a href="tickets.php" class="<?= $currentPage === 'tickets.php' ? 'active' : '' ?>">Техобслуговування</a>
        <?php endif; ?>
    </div>
    <div class="user-info">
        <span><?= e($user['full_name']) ?></span>
        <span class="role-badge"><?= e(getRoleLabel($user['role'])) ?></span>
        <a href="logout.php" class="btn btn-danger btn-sm">Вийти</a>
    </div>
</nav>
<?php endif; ?>
<main class="container">