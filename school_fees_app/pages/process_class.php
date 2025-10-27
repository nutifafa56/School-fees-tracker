<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['delete_id'])) {
        $id = intval($_POST['delete_id']);
        $stmt = $pdo->prepare('DELETE FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: year_classes.php?year_id=' . intval($_POST['academic_year_id'] ?? 0));
        exit;
    }

    // create
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $fee = floatval($_POST['fee_amount'] ?? 0);
    $year_id = intval($_POST['academic_year_id'] ?? 0);
    if ($name === '' || !$year_id) {
        header('Location: year_classes.php?year_id=' . $year_id . '&msg=Missing+fields');
        exit;
    }
    // if edit_id provided, perform update instead of insert
    if (!empty($_POST['edit_id'])) {
        $edit_id = intval($_POST['edit_id']);
        $hasFeeCol = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='classes' AND COLUMN_NAME='fee_amount'")->fetchColumn();
        if ($hasFeeCol) {
            $upd = $pdo->prepare('UPDATE classes SET name = ?, description = ?, academic_year_id = ?, fee_amount = ? WHERE id = ?');
            $upd->execute([$name, $desc, $year_id, $fee, $edit_id]);
        } else {
            $upd = $pdo->prepare('UPDATE classes SET name = ?, description = ?, academic_year_id = ? WHERE id = ?');
            $upd->execute([$name, $desc, $year_id, $edit_id]);
        }
        header('Location: year_classes.php?year_id=' . $year_id . '&msg=Class+updated');
        exit;
    }
    // Some older databases might not have the fee_amount column yet.
    // Detect column existence and use an appropriate INSERT to remain backward compatible.
    $hasFeeCol = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='classes' AND COLUMN_NAME='fee_amount'")->fetchColumn();
    if ($hasFeeCol) {
        $ins = $pdo->prepare('INSERT INTO classes (name, description, academic_year_id, fee_amount) VALUES (?, ?, ?, ?)');
        $ins->execute([$name, $desc, $year_id, $fee]);
    } else {
        $ins = $pdo->prepare('INSERT INTO classes (name, description, academic_year_id) VALUES (?, ?, ?)');
        $ins->execute([$name, $desc, $year_id]);
    }
    header('Location: year_classes.php?year_id=' . $year_id);
    exit;
}

header('Location: ../pages/academic_years.php');
exit;
