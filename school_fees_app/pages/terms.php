<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

$year_id = intval($_GET['year_id'] ?? 0);
if (!$year_id) {
    header('Location: academic_years.php'); exit;
}

// load academic year
$stmt = $pdo->prepare('SELECT * FROM academic_years WHERE id = ?');
$stmt->execute([$year_id]);
$year = $stmt->fetch();
if (!$year) { header('Location: academic_years.php'); exit; }

// edit support
$edit_id = intval($_GET['edit_id'] ?? 0);
$editTerm = null;
if ($edit_id) {
  $t = $pdo->prepare('SELECT * FROM terms WHERE id = ? AND academic_year_id = ? LIMIT 1');
  $t->execute([$edit_id, $year_id]);
  $editTerm = $t->fetch();
}

// fetch terms for year
$terms = $pdo->prepare('SELECT * FROM terms WHERE academic_year_id = ? ORDER BY term_no');
$terms->execute([$year_id]);
$terms = $terms->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h4>Manage Terms for <?=htmlspecialchars($year['name'])?></h4>
<div class="row">
  <div class="col-md-6">
    <form method="post" action="process_term.php">
      <?php if ($editTerm): ?><input type="hidden" name="edit_id" value="<?=intval($editTerm['id'])?>"><?php endif; ?>
      <input type="hidden" name="academic_year_id" value="<?=intval($year_id)?>">
      <div class="mb-3">
        <label class="form-label">Term number</label>
        <input name="term_no" type="number" min="1" max="3" class="form-control" required value="<?=htmlspecialchars($editTerm['term_no'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Name (optional)</label>
        <input name="name" class="form-control" value="<?=htmlspecialchars($editTerm['name'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Start date</label>
        <input name="start_date" type="date" class="form-control" value="<?=htmlspecialchars($editTerm['start_date'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label class="form-label">End date</label>
        <input name="end_date" type="date" class="form-control" value="<?=htmlspecialchars($editTerm['end_date'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Total weeks (for this term)</label>
        <input name="total_weeks" type="number" min="0" class="form-control" value="<?=isset($editTerm['total_weeks'])?intval($editTerm['total_weeks']):''?>">
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" <?=(!empty($editTerm['is_active'])?'checked':'')?>>
        <label class="form-check-label" for="is_active">Set as active term</label>
      </div>
      <button class="btn btn-primary"><?= $editTerm ? 'Update Term' : 'Create Term' ?></button>
      <a class="btn btn-link" href="terms.php?year_id=<?=intval($year_id)?>">Cancel</a>
    </form>
  </div>
  <div class="col-md-6">
    <h5>Existing terms</h5>
    <div class="mb-3">
      <form method="post" action="process_term.php" onsubmit="return confirm('Create 3 default terms for this academic year? This will add terms and may change the academic year weeks total.')">
        <input type="hidden" name="academic_year_id" value="<?=intval($year_id)?>">
        <input type="hidden" name="create_defaults" value="1">
        <button class="btn btn-sm btn-outline-success">Create 3 Default Terms</button>
      </form>
    </div>
    <table class="table table-sm table-striped">
      <thead><tr><th>Term</th><th>Name</th><th>Start</th><th>End</th><th>Weeks</th><th>Active</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($terms as $t): ?>
          <tr>
            <td><?=intval($t['term_no'])?></td>
            <td><?=htmlspecialchars($t['name'])?></td>
            <td><?=htmlspecialchars($t['start_date'])?></td>
            <td><?=htmlspecialchars($t['end_date'])?></td>
            <td><?=intval($t['total_weeks'])?></td>
            <td><?= $t['is_active'] ? '<span class="badge bg-success">Active</span>' : '' ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="year_classes.php?year_id=<?=intval($year_id)?>&term_id=<?=intval($t['id'])?>">View Classes</a>
              <a class="btn btn-sm btn-outline-secondary" href="term_report.php?term_id=<?=intval($t['id'])?>">Report</a>
              <a class="btn btn-sm btn-outline-secondary" href="terms.php?year_id=<?=intval($year_id)?>&edit_id=<?=intval($t['id'])?>">Edit</a>
              <?php if (!$t['is_active']): ?>
                <form method="post" action="process_term.php" style="display:inline">
                  <input type="hidden" name="set_active" value="<?=intval($t['id'])?>">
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

<p><a class="btn btn-link" href="academic_years.php">Back to Academic Years</a></p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
