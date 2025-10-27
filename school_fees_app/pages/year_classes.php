<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

$year_id = intval($_GET['year_id'] ?? 0);
$term_id = intval($_GET['term_id'] ?? 0);
if (!$year_id) {
    header('Location: ../pages/academic_years.php');
    exit;
}

$year = $pdo->prepare('SELECT * FROM academic_years WHERE id = ?');
$year->execute([$year_id]);
$year = $year->fetch();
if (!$year) {
    header('Location: ../pages/academic_years.php');
    exit;
}

$term = null;
if ($term_id) {
  $tq = $pdo->prepare('SELECT * FROM terms WHERE id = ? AND academic_year_id = ? LIMIT 1');
  $tq->execute([$term_id, $year_id]);
  $term = $tq->fetch();
}

// fetch classes for this year with aggregated stats: student count, expected fees, collected
// but be defensive: older DBs may not have some student columns (fee_amount, half_scholarship, fee_percentage)
$colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME IN ('fee_amount','half_scholarship','fee_percentage')");
$colStmt->execute();
$presentCols = array_map(function($r){ return $r['COLUMN_NAME']; }, $colStmt->fetchAll(PDO::FETCH_ASSOC));
$has_fee_amount = in_array('fee_amount', $presentCols);
$has_half = in_array('half_scholarship', $presentCols);
$has_pct = in_array('fee_percentage', $presentCols);

$baseFeeExpr = $has_fee_amount ? "(CASE WHEN COALESCE(s.fee_amount,0)>0 THEN s.fee_amount ELSE COALESCE(c.fee_amount,0) END)" : "COALESCE(c.fee_amount,0)";
if ($has_half && $has_pct) {
  $multExpr = "(CASE WHEN COALESCE(s.half_scholarship,0)=1 THEN 0.5 ELSE (COALESCE(s.fee_percentage,100)/100) END)";
} elseif ($has_half) {
  $multExpr = "(CASE WHEN COALESCE(s.half_scholarship,0)=1 THEN 0.5 ELSE 1 END)";
} elseif ($has_pct) {
  $multExpr = "(COALESCE(s.fee_percentage,100)/100)";
} else {
  $multExpr = "1";
}

$expectedSub = "(SELECT IFNULL(SUM({$baseFeeExpr} * {$multExpr}),0) FROM students s WHERE s.class_id = c.id) as expected_total";

$sql = "SELECT c.*, 
  (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as student_count,\n    {$expectedSub},\n    (SELECT IFNULL(SUM(p.amount),0) FROM payments p JOIN students s2 ON p.student_id = s2.id WHERE s2.class_id = c.id) as collected_total\n    FROM classes c WHERE c.academic_year_id = ? ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$year_id]);
$classes = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/migration_banner.php';
?>
<?php
// edit mode
$edit_id = intval($_GET['edit_id'] ?? 0);
$editClass = null;
if ($edit_id) {
  try {
    $es = $pdo->prepare('SELECT * FROM classes WHERE id = ? LIMIT 1');
    $es->execute([$edit_id]);
    $editClass = $es->fetch();
    // ensure it belongs to this year (optional)
    if ($editClass && $editClass['academic_year_id'] != $year_id) {
      $editClass = null;
    }
  } catch (PDOException $e) {
    $editClass = null;
  }
}
?>

<h4>Classes for <?=htmlspecialchars($year['name'])?> <?= $term ? ' - Term '.intval($term['term_no']).' '.htmlspecialchars($term['name']??'') : '' ?></h4>

<?php
// Note: classes were fetched above with aggregated stats (student_count, expected_total, collected_total)

?>

<div class="row">
  <div class="col-md-6">
    <form method="post" action="process_class.php">
      <input type="hidden" name="academic_year_id" value="<?= $year_id ?>">
      <?php if ($editClass): ?>
        <input type="hidden" name="edit_id" value="<?= intval($editClass['id']) ?>">
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label">Class Name</label>
        <input name="name" class="form-control" required value="<?= htmlspecialchars($editClass['name'] ?? '') ?>">
      </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <input name="description" class="form-control" value="<?= htmlspecialchars($editClass['description'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Class fee (total amount per student)</label>
          <input name="fee_amount" type="number" step="0.01" class="form-control" value="<?= isset($editClass['fee_amount']) ? number_format($editClass['fee_amount'],2,'.','') : '0' ?>">
        </div>
      <button class="btn btn-primary"><?= $editClass ? 'Update Class' : 'Create Class' ?></button>
      <?php if (!$editClass): ?>
        <a class="btn btn-link" href="/myproject/school_fees_app/pages/academic_years.php">Back</a>
      <?php else: ?>
        <a class="btn btn-link" href="year_classes.php?year_id=<?= $year_id ?>">Cancel</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="col-md-6">
    <h5>Existing Classes</h5>
    <table class="table table-sm">
        <thead><tr><th>Name</th><th>Students</th><th>Collected</th><th>Outstanding</th><th>Fee</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($classes as $c): 
            $student_count = intval($c['student_count'] ?? 0);
            $collected = floatval($c['collected_total'] ?? 0);
            $expected = floatval($c['expected_total'] ?? 0);
            $out = max(0, $expected - $collected);
        ?>
          <tr>
            <td><?=htmlspecialchars($c['name'])?></td>
            <td><?= $student_count ?></td>
            <td>$<?= number_format($collected,2) ?></td>
            <td>$<?= number_format($out,2) ?></td>
            <td>$<?=number_format($c['fee_amount'] ?? 0,2)?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="class_view.php?class_id=<?=$c['id']?><?= $term ? '&term_id='.intval($term['id']) : '' ?>">Open</a>
              <a class="btn btn-sm btn-outline-secondary" href="year_classes.php?year_id=<?=$year_id?>&edit_id=<?=$c['id']?>">Edit</a>
              <form method="post" action="process_class.php" style="display:inline">
                <input type="hidden" name="delete_id" value="<?=$c['id']?>">
                <input type="hidden" name="academic_year_id" value="<?=$year_id?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
