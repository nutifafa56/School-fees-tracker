<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

$term_id = intval($_GET['term_id'] ?? 0);
if (!$term_id) { header('Location: academic_years.php'); exit; }

$tq = $pdo->prepare('SELECT t.*, ay.name as year_name FROM terms t LEFT JOIN academic_years ay ON t.academic_year_id = ay.id WHERE t.id = ? LIMIT 1');
$tq->execute([$term_id]);
$term = $tq->fetch();
if (!$term) { header('Location: academic_years.php'); exit; }

// total payments for the term
$totStmt = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM payments WHERE term_id = ?');
$totStmt->execute([$term_id]);
$totalPayments = floatval($totStmt->fetchColumn());

// payments list
$plist = $pdo->prepare('SELECT p.*, s.full_name, c.name as class_name FROM payments p LEFT JOIN students s ON p.student_id = s.id LEFT JOIN classes c ON s.class_id = c.id WHERE p.term_id = ? ORDER BY p.paid_at DESC, p.created_at DESC');
$plist->execute([$term_id]);
$payments = $plist->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h4>Term Report: <?=htmlspecialchars($term['year_name'])?> - Term <?=intval($term['term_no'])?> <?=htmlspecialchars($term['name']?:'')?></h4>
<div class="mb-3">
  <strong>Total collected:</strong> $<?=number_format($totalPayments,2)?>
  <a class="btn btn-sm btn-outline-secondary ms-2" href="terms.php?year_id=<?=intval($term['academic_year_id'])?>">Back to Terms</a>
  <button class="btn btn-sm btn-outline-primary ms-2" onclick="window.print()">Print Report</button>
</div>

<h5>Payments (<?=count($payments)?>)</h5>
<table class="table table-sm">
  <thead><tr><th>Date</th><th>Student</th><th>Class</th><th>Amount</th><th>Method</th><th>Note</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><?=htmlspecialchars($p['paid_at'])?></td>
        <td><?=htmlspecialchars($p['full_name'] ?? 'Unknown')?></td>
        <td><?=htmlspecialchars($p['class_name'] ?? '-')?></td>
        <td>$<?=number_format($p['amount'],2)?></td>
        <td><?=htmlspecialchars($p['method'] ?? '')?></td>
        <td><?=htmlspecialchars($p['note'] ?? '')?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="payment_receipt.php?payment_id=<?=intval($p['id'])?>" target="_blank">Receipt</a></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php require __DIR__ . '/../includes/footer.php'; ?>
