<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

$payment_id = intval($_GET['payment_id'] ?? 0);
if (!$payment_id) { header('Location: academic_years.php'); exit; }

$pq = $pdo->prepare('SELECT p.*, s.full_name, s.student_id_number, c.name as class_name, t.term_no, t.name as term_name, ay.name as year_name FROM payments p LEFT JOIN students s ON p.student_id = s.id LEFT JOIN classes c ON s.class_id = c.id LEFT JOIN terms t ON p.term_id = t.id LEFT JOIN academic_years ay ON COALESCE(t.academic_year_id, c.academic_year_id) = ay.id WHERE p.id = ? LIMIT 1');
$pq->execute([$payment_id]);
$p = $pq->fetch();
if (!$p) { echo "Payment not found"; exit; }

// render simple printable receipt
?><!doctype html>
<html><head><meta charset="utf-8"><title>Payment Receipt</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{font-family:Inter,Arial,Helvetica,sans-serif;padding:20px} .receipt{max-width:700px;margin:0 auto;border:1px solid #ddd;padding:20px;border-radius:6px}</style>
</head><body>
  <div class="receipt">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4>School Fees Receipt</h4>
      <div><small><?=htmlspecialchars(date('Y-m-d H:i'))?></small></div>
    </div>
    <div class="mb-2">Receipt #: <strong>#<?=intval($p['id'])?></strong></div>
    <div class="mb-2">Student: <strong><?=htmlspecialchars($p['full_name'] ?? '')?></strong> <?= !empty($p['student_id_number']) ? ' (ID: '.htmlspecialchars($p['student_id_number']).')' : '' ?></div>
    <div class="mb-2">Class: <strong><?=htmlspecialchars($p['class_name'] ?? '-')?></strong></div>
    <div class="mb-2">Academic Year / Term: <strong><?=htmlspecialchars($p['year_name'] ?? '-')?> <?= !empty($p['term_no']) ? '- Term '.intval($p['term_no']).' '.htmlspecialchars($p['term_name']?:'') : '' ?></strong></div>
    <hr>
    <div class="mb-2">Amount: <strong>$<?=number_format($p['amount'],2)?></strong></div>
    <div class="mb-2">Method: <?=htmlspecialchars($p['method'] ?? '')?></div>
    <?php if (!empty($p['note'])): ?><div class="mb-2">Note: <?=htmlspecialchars($p['note'])?></div><?php endif; ?>
    <div class="mt-4 d-flex justify-content-between">
      <button class="btn btn-primary" onclick="window.print()">Print</button>
      <a class="btn btn-outline-secondary" href="/myproject/school_fees_app/pages/class_view.php?class_id=<?=intval($p['class_id'] ?? 0)?>">Back</a>
    </div>
  </div>
</body></html>
