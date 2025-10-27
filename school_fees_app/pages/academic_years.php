<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

// handle optional messages
$msg = $_GET['msg'] ?? '';

// fetch years
// fetch years
// fetch years
$years = $pdo->query('SELECT ay.*, (SELECT IFNULL(SUM(total_weeks),0) FROM terms t WHERE t.academic_year_id = ay.id) as terms_weeks FROM academic_years ay ORDER BY start_date DESC')->fetchAll();

// edit mode support
$edit_id = intval($_GET['edit_id'] ?? 0);
$editYear = null;
if ($edit_id) {
  try {
    $es = $pdo->prepare('SELECT * FROM academic_years WHERE id = ? LIMIT 1');
    $es->execute([$edit_id]);
    $editYear = $es->fetch();
  } catch (Exception $e) {
    $editYear = null;
  }
}

// optional: compute week totals when requested via GET view_year and week
$weekTotal = null;
$weekInfo = null;
if (!empty($_GET['view_year']) && !empty($_GET['week'])) {
  $vy = intval($_GET['view_year']);
  $w = intval($_GET['week']);
  // load year
  $stmt = $pdo->prepare('SELECT * FROM academic_years WHERE id = ?');
  $stmt->execute([$vy]);
  $year = $stmt->fetch();
  if ($year && intval($year['total_weeks'] ?? 0) >= $w && $w > 0) {
    $start = new DateTime($year['start_date']);
    $start->modify('+' . (($w - 1) * 7) . ' days');
    $end = clone $start;
    $end->modify('+6 days');
    $sdate = $start->format('Y-m-d');
    $edate = $end->format('Y-m-d');
    // sum payments for students in classes in this academic year within the week
  $sumStmt = $pdo->prepare("SELECT IFNULL(SUM(p.amount),0) FROM payments p LEFT JOIN terms t ON p.term_id = t.id LEFT JOIN students s ON p.student_id = s.id LEFT JOIN classes c ON s.class_id = c.id WHERE ((t.academic_year_id = ?) OR (c.academic_year_id = ?)) AND p.paid_at BETWEEN ? AND ?");
  $sumStmt->execute([$vy, $vy, $sdate, $edate]);
    $weekTotal = floatval($sumStmt->fetchColumn());
    $weekInfo = ['year' => $year['name'], 'week' => $w, 'start' => $sdate, 'end' => $edate];
  }
}

require __DIR__ . '/../includes/header.php';
?>
<?php if ($weekTotal !== null && $weekInfo): ?>
  <div class="alert alert-primary">Total payments for <?=htmlspecialchars($weekInfo['year'])?> - Week <?=intval($weekInfo['week'])?> (<?=htmlspecialchars($weekInfo['start'])?> to <?=htmlspecialchars($weekInfo['end'])?>): <strong>$<?=number_format($weekTotal,2)?></strong></div>
<?php endif; ?>
<div class="row">
  <div class="col-md-6">
    <h4>Create Academic Year</h4>
    <form method="post" action="process_academic_year.php">
      <?php if ($editYear): ?>
        <input type="hidden" name="edit_id" value="<?= intval($editYear['id']) ?>">
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label">Name (e.g. 2025/2026)</label>
        <input name="name" class="form-control" required value="<?= htmlspecialchars($editYear['name'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Start date</label>
        <input name="start_date" type="date" class="form-control" required value="<?= htmlspecialchars($editYear['start_date'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">End date</label>
        <input name="end_date" type="date" class="form-control" required value="<?= htmlspecialchars($editYear['end_date'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($editYear['notes'] ?? '') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Total weeks in year</label>
        <input name="total_weeks" type="number" min="0" class="form-control" placeholder="e.g. 40" value="<?= isset($editYear['total_weeks']) ? intval($editYear['total_weeks']) : '' ?>">
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" class="form-check-input" id="active" name="is_active" value="1" <?= (!empty($editYear['is_active']) ? 'checked' : '') ?>>
        <label class="form-check-label" for="active">Set as active year</label>
      </div>
      <button class="btn btn-primary"><?= $editYear ? 'Update Year' : 'Create Year' ?></button>
      <?php if ($editYear): ?>
        <a class="btn btn-link" href="academic_years.php">Cancel</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="col-md-6">
    <h4>Existing Academic Years</h4>
    <?php if ($msg): ?><div class="alert alert-info"><?=htmlspecialchars($msg)?></div><?php endif; ?>
    <table class="table table-sm table-striped">
      <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Weeks</th><th>Active</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($years as $y): ?>
          <tr>
            <td><?=htmlspecialchars($y['name'])?></td>
            <td><?=htmlspecialchars($y['start_date'])?></td>
            <td><?=htmlspecialchars($y['end_date'])?></td>
            <td><?=isset($y['terms_weeks']) ? intval($y['terms_weeks']) : (isset($y['total_weeks']) && $y['total_weeks'] ? intval($y['total_weeks']) : '-')?></td>
            <td><?= $y['is_active'] ? '<span class="badge bg-success">Active</span>' : '' ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="terms.php?year_id=<?=$y['id']?>">Classes</a>
              <a class="btn btn-sm btn-outline-info" href="terms.php?year_id=<?=$y['id']?>">Manage Terms</a>
              <a class="btn btn-sm btn-outline-secondary" href="academic_years.php?edit_id=<?=$y['id']?>">Edit</a>
              <form method="get" action="academic_years.php" style="display:inline-block; margin-left:6px;">
                <input type="hidden" name="view_year" value="<?= $y['id'] ?>">
                <select name="week" class="form-select form-select-sm d-inline-block" style="width:110px; vertical-align:middle; display:inline-block;">
                  <option value="">Week</option>
                  <?php for ($w=1;$w<=intval($y['terms_weeks'] ?? ($y['total_weeks'] ?? 0));$w++): ?>
                    <option value="<?= $w ?>">Week <?= $w ?></option>
                  <?php endfor; ?>
                </select>
                <button class="btn btn-sm btn-outline-secondary">View</button>
              </form>
              <?php if (!$y['is_active']): ?>
                <form method="post" action="process_academic_year.php" style="display:inline">
                  <input type="hidden" name="set_active" value="<?= $y['id'] ?>">
                  <button class="btn btn-sm btn-outline-primary">Set Active</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
