<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /myproject/school_fees_app/pages/academic_years.php');
    exit;
}

$student_id = intval($_POST['student_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$method = $_POST['method'] ?? 'cash';
$note = $_POST['note'] ?? null;
$class_id = intval($_POST['class_id'] ?? 0);
$term_id = !empty($_POST['term_id']) ? intval($_POST['term_id']) : null;

if (!$student_id || $amount <= 0) {
    header('Location: class_view.php?class_id=' . $class_id . '&msg=Invalid+payment');
    exit;
}

// If no term_id provided, attempt to determine the appropriate term for this student
if (empty($term_id)) {
    try {
        $q = $pdo->prepare('SELECT class_id FROM students WHERE id = ?');
        $q->execute([$student_id]);
        $stuClassId = $q->fetchColumn();
        if ($stuClassId) {
            $cq = $pdo->prepare('SELECT academic_year_id FROM classes WHERE id = ?');
            $cq->execute([$stuClassId]);
            $ayid = $cq->fetchColumn();
            if ($ayid) {
                // try to find a term that contains today's date
                $tq = $pdo->prepare('SELECT id FROM terms WHERE academic_year_id = ? AND start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1');
                $tq->execute([$ayid]);
                $found = $tq->fetchColumn();
                if ($found) {
                    $term_id = intval($found);
                } else {
                    // fallback to active term for the year
                    $tq2 = $pdo->prepare('SELECT id FROM terms WHERE academic_year_id = ? AND is_active = 1 LIMIT 1');
                    $tq2->execute([$ayid]);
                    $found2 = $tq2->fetchColumn();
                    if ($found2) $term_id = intval($found2);
                }
            }
        }
    } catch (Exception $e) { /* ignore and allow null term */ }
}

    // If there are terms for the student's academic year, require a term be selected (or auto-assigned)
    try {
        $q2 = $pdo->prepare('SELECT c.academic_year_id FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?');
        $q2->execute([$student_id]);
        $ayid_check = $q2->fetchColumn();
        if ($ayid_check) {
            $tcount = $pdo->prepare('SELECT COUNT(*) FROM terms WHERE academic_year_id = ?');
            $tcount->execute([$ayid_check]);
            $numTerms = intval($tcount->fetchColumn());
            if ($numTerms > 0 && empty($term_id)) {
                // redirect back to class view with message
                header('Location: class_view.php?class_id=' . $class_id . '&msg=Please+select+the+term+for+this+payment');
                exit;
            }
        }
    } catch (Exception $e) { /* ignore */ }

$ins = $pdo->prepare('INSERT INTO payments (student_id, amount, method, note, paid_at, term_id) VALUES (?, ?, ?, ?, CURDATE(), ?)');
$ins->execute([$student_id, $amount, $method, $note, $term_id]);

$paymentId = $pdo->lastInsertId();
// Redirect to printable receipt
header('Location: payment_receipt.php?payment_id=' . intval($paymentId));
exit;
