<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: daily_grid.php');
    exit;
}

$records = $_POST['records'] ?? [];
$class_id = intval($_POST['class_id'] ?? 0);
$week_start = $_POST['week_start'] ?? '';

// iterate and upsert
$upIns = $pdo->prepare("INSERT INTO daily_records (student_id, day_date, feeding_paid, bus_paid, attendance) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE feeding_paid = VALUES(feeding_paid), bus_paid = VALUES(bus_paid), attendance = VALUES(attendance), updated_at = CURRENT_TIMESTAMP");

foreach ($records as $student_id => $days) {
    $student_id = intval($student_id);
    foreach ($days as $day_date => $vals) {
        $feeding = isset($vals['feeding']) && $vals['feeding'] == '1' ? 1 : 0;
        $bus = isset($vals['bus']) && $vals['bus'] == '1' ? 1 : 0;
        $attendance = ($vals['attendance'] === 'present') ? 'present' : 'absent';
        try {
            $upIns->execute([$student_id, $day_date, $feeding, $bus, $attendance]);
        } catch (Exception $e) {
            // ignore individual failures for now
        }
    }
}

header('Location: daily_grid.php?class_id=' . $class_id . '&week_start=' . urlencode($week_start));
exit;
