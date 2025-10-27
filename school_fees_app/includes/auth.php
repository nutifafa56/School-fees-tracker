<?php
// auth.php - require this on protected pages
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config.php';

function require_login() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: /myproject/school_fees_app/pages/login.php');
        exit;
    }
}

function admin_info() {
    if (empty($_SESSION['admin_id'])) return null;
    $pdo = pdo_connect();
    $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}
