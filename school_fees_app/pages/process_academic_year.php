<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // set active
    if (!empty($_POST['set_active'])) {
        $id = intval($_POST['set_active']);
        $pdo->beginTransaction();
        $pdo->exec('UPDATE academic_years SET is_active = 0');
        $stmt = $pdo->prepare('UPDATE academic_years SET is_active = 1 WHERE id = ?');
        $stmt->execute([$id]);
        $pdo->commit();
        header('Location: academic_years.php?msg=Active+year+updated');
        exit;
    }

    // create new year
    $name = trim($_POST['name'] ?? '');
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $total_weeks = intval($_POST['total_weeks'] ?? 0);
    $is_active = !empty($_POST['is_active']) ? 1 : 0;

    // if edit, perform update
    if (!empty($_POST['edit_id'])) {
        $edit_id = intval($_POST['edit_id']);
        try {
            if ($is_active) {
                $pdo->beginTransaction();
                $pdo->exec('UPDATE academic_years SET is_active = 0');
            }
            $has_total = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='academic_years' AND COLUMN_NAME='total_weeks'")->fetchColumn();
            if ($has_total) {
                $upd = $pdo->prepare('UPDATE academic_years SET name = ?, start_date = ?, end_date = ?, total_weeks = ?, is_active = ?, notes = ? WHERE id = ?');
                $upd->execute([$name, $start, $end, $total_weeks, $is_active, $notes, $edit_id]);
            } else {
                $upd = $pdo->prepare('UPDATE academic_years SET name = ?, start_date = ?, end_date = ?, is_active = ?, notes = ? WHERE id = ?');
                $upd->execute([$name, $start, $end, $is_active, $notes, $edit_id]);
            }
            if ($is_active) $pdo->commit();
            header('Location: academic_years.php?msg=Academic+year+updated');
            exit;
        } catch (Exception $e) {
            if ($is_active && $pdo->inTransaction()) $pdo->rollBack();
            header('Location: academic_years.php?msg=' . urlencode('Error: ' . $e->getMessage()));
            exit;
        }
    }

    if ($name === '' || $start === '' || $end === '') {
        header('Location: academic_years.php?msg=Missing+required+fields');
        exit;
    }

    try {
        if ($is_active) {
            $pdo->beginTransaction();
            $pdo->exec('UPDATE academic_years SET is_active = 0');
        }
        // check if DB has total_weeks column to remain backward compatible
        $has_total = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='academic_years' AND COLUMN_NAME='total_weeks'")->fetchColumn();
        if ($has_total) {
            $ins = $pdo->prepare('INSERT INTO academic_years (name, start_date, end_date, total_weeks, is_active, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$name, $start, $end, $total_weeks, $is_active, $notes]);
        } else {
            $ins = $pdo->prepare('INSERT INTO academic_years (name, start_date, end_date, is_active, notes) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$name, $start, $end, $is_active, $notes]);
        }
        if ($is_active) $pdo->commit();
        header('Location: academic_years.php?msg=Academic+year+created');
        exit;
    } catch (Exception $e) {
        if ($is_active && $pdo->inTransaction()) $pdo->rollBack();
        header('Location: academic_years.php?msg=' . urlencode('Error: ' . $e->getMessage()));
        exit;
    }
}

header('Location: academic_years.php');
exit;
