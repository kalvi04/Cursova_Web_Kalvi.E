<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            die('Помилка безпеки: недійсний CSRF-токен.');
        }
    }
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array($_SESSION['user']['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('<h2>403 — Доступ заборонено</h2><p>У вашої ролі недостатньо прав. <a href="index.php">На головну</a></p>');
    }
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function isValidPlate(string $plate): bool {
    return (bool)preg_match('/^[A-ZА-ЯІЇЄ0-9]{4,12}$/u', mb_strtoupper(trim($plate)));
}

function getRoleLabel(string $role): string {
    return match ($role) {
        'admin'    => 'Адміністратор',
        'security' => 'Охоронець / Диспетчер',
        'resident' => 'Мешканець ЖК',
        default    => 'Користувач',
    };
}