<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

// totals
$totClasses = $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();
$totStudents = $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totCollected = $pdo->query('SELECT IFNULL(SUM(amount),0) FROM payments')->fetchColumn();
// compute total expected across all students based on student fee or class fee, scholarship and percentage
$cols = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME IN ('fee_amount','half_scholarship','fee_percentage')")->fetchAll(PDO::FETCH_COLUMN);

// build base fee expression depending on whether students.fee_amount exists
if (in_array('fee_amount', $cols)) {
  $baseFeeExpr = "(CASE WHEN COALESCE(s.fee_amount,0) > 0 THEN s.fee_amount ELSE COALESCE(c.fee_amount,0) END)";
} else {
  // student fee_amount not present, fall back to class fee only
  $baseFeeExpr = "COALESCE(c.fee_amount,0)";
}

// build multiplier expression depending on scholarship/percentage columns
if (in_array('half_scholarship', $cols) && in_array('fee_percentage', $cols)) {
  $multExpr = "(CASE WHEN COALESCE(s.half_scholarship,0)=1 THEN 0.5 ELSE (COALESCE(s.fee_percentage,100)/100) END)";
} elseif (in_array('half_scholarship', $cols)) {
  $multExpr = "(CASE WHEN COALESCE(s.half_scholarship,0)=1 THEN 0.5 ELSE 1 END)";
} elseif (in_array('fee_percentage', $cols)) {
  $multExpr = "(COALESCE(s.fee_percentage,100)/100)";
} else {
  $multExpr = "1";
}

$sql = "SELECT IFNULL(SUM( ($baseFeeExpr) * ($multExpr) ),0) FROM students s LEFT JOIN classes c ON s.class_id = c.id";
$expectedStmt = $pdo->prepare($sql);
$expectedStmt->execute();
$totExpected = floatval($expectedStmt->fetchColumn());
$outstanding = max(0, $totExpected - floatval($totCollected));

// Active academic year
$activeYear = $pdo->query('SELECT * FROM academic_years WHERE is_active = 1 LIMIT 1')->fetch();

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/migration_banner.php';
// include a small back button if appropriate (uses HTTP_REFERER or set $back_url before include)
require __DIR__ . '/../includes/back_button.php';
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="card p-3">
      <h6 class="mb-1">Classes</h6>
      <p class="display-6 mb-0"><?=$totClasses?></p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card p-3">
      <h6 class="mb-1">Students</h6>
      <p class="display-6 mb-0"><?=$totStudents?></p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card p-3">
      <h6 class="mb-1">Fees Collected</h6>
      <p class="display-6 mb-0">$<?=number_format($totCollected,2)?></p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card p-3">
      <h6 class="mb-1">Outstanding</h6>
      <p class="display-6 mb-0">$<?=number_format($outstanding,2)?></p>
    </div>
  </div>
</div>

<hr>
<div class="d-flex gap-2 mb-3">
  <a class="btn btn-primary" href="/myproject/school_fees_app/pages/daily_grid.php">Open Weekly Daily Grid</a>
  <a class="btn btn-success" href="/myproject/school_fees_app/pages/add_student.php">Add Student</a>
  <a class="btn btn-outline-secondary" href="/myproject/school_fees_app/pages/academic_years.php">Manage Academic Years</a>
  <?php if ($activeYear): ?>
    <a class="btn btn-outline-success" href="/myproject/school_fees_app/pages/year_classes.php?year_id=<?=$activeYear['id']?>">Open Classes for <?=htmlspecialchars($activeYear['name'])?></a>
  <?php endif; ?>
</div>

<?php if ($activeYear): ?>
  <div class="card mb-3">
    <div class="card-body">
      <h5 class="card-title">Active Academic Year</h5>
      <p class="card-text"><strong><?=htmlspecialchars($activeYear['name'])?></strong> &middot; <?=htmlspecialchars($activeYear['start_date'])?> to <?=htmlspecialchars($activeYear['end_date'])?></p>
      <?php if (!empty($activeYear['notes'])): ?><p class="small text-muted"><?=nl2br(htmlspecialchars($activeYear['notes']))?></p><?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
