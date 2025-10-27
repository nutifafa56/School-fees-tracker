<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /myproject/school_fees_app/pages/academic_years.php');
    exit;
}

// delete
if (!empty($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $class_id = intval($_POST['class_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: class_view.php?class_id=' . $class_id);
    exit;
}

// create (simple)
$class_id = intval($_POST['class_id'] ?? 0);
// gather fields (support both old and new form fields)
$class_id = intval($_POST['class_id'] ?? 0);
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$other_names = trim($_POST['other_names'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$gender = $_POST['gender'] ?? null;
$dob = $_POST['dob'] ?? null;
$contact = $_POST['contact'] ?? null;
$parent_name = trim($_POST['parent_name'] ?? '');
$parent_contact = trim($_POST['parent_contact'] ?? '');
$religion = trim($_POST['religion'] ?? '');
$language_spoken = trim($_POST['language_spoken'] ?? '');
$student_id_number = trim($_POST['student_id_number'] ?? '');
$half_scholarship = !empty($_POST['half_scholarship']) ? 1 : 0;
$fee_percentage = floatval($_POST['fee_percentage'] ?? 100);
$fee_amount = floatval($_POST['fee_amount'] ?? 0);

// basic validation
if (($full_name === '' && ($first_name === '' && $last_name === '')) || !$class_id) {
    header('Location: class_view.php?class_id=' . $class_id . '&msg=Missing+fields');
    exit;
}

// build full_name if not provided
if ($full_name === '') {
    $parts = array_filter([$first_name, $other_names, $last_name]);
    $full_name = implode(' ', $parts);
}

// compute final fee: if fee_amount provided >0 use it, else use class fee * percentage/100 and apply half scholarship
$classFee = 0;
$c = $pdo->prepare('SELECT fee_amount FROM classes WHERE id = ?');
$c->execute([$class_id]);
$classFee = floatval($c->fetchColumn() ?? 0);
if ($fee_amount > 0) {
    $baseFee = $fee_amount;
} else {
    $baseFee = $classFee;
}
// apply percentage
$finalFee = $baseFee * (max(0, min(100, $fee_percentage)) / 100.0);
// apply half scholarship flag (override to 50%) if set
if ($half_scholarship) {
    $finalFee = $baseFee * 0.5;
}

// prepare dynamic insert based on available columns
$cols = ['full_name','class_id','gender','dob','contact','fee_amount'];
$vals = [$full_name, $class_id, $gender, $dob, $contact, $finalFee];
// additional optional columns
$optional = [
    'student_id_number' => $student_id_number,
    'parent_name' => $parent_name,
    'parent_contact' => $parent_contact,
    'religion' => $religion,
    'language_spoken' => $language_spoken,
    'first_name' => $first_name,
    'last_name' => $last_name,
    'other_names' => $other_names,
    'half_scholarship' => $half_scholarship,
    'fee_percentage' => $fee_percentage
];

foreach ($optional as $col => $val) {
    // only include column if it exists
    $exists = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='students' AND COLUMN_NAME=?");
    $exists->execute([$col]);
    if ($exists->fetchColumn()) {
        $cols[] = $col;
        $vals[] = $val;
    }
}

$placeholders = rtrim(str_repeat('?,', count($cols)), ',');
$insSql = 'INSERT INTO students (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')';
$ins = $pdo->prepare($insSql);
$ins->execute($vals);
header('Location: class_view.php?class_id=' . $class_id);
exit;
