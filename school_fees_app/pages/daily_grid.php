<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

// Get classes for selector
$classes = $pdo->query('SELECT id, name FROM classes ORDER BY name')->fetchAll();

// get active academic year if any
$activeYear = $pdo->query('SELECT * FROM academic_years WHERE is_active = 1 LIMIT 1')->fetch();

// fetch terms for active year (if any) and support selected term
$termsForYear = [];
$selected_term_id = intval($_GET['term_id'] ?? ($_POST['term_id'] ?? 0));
$selected_term = null;
if ($activeYear) {
  $tstmt = $pdo->prepare('SELECT * FROM terms WHERE academic_year_id = ? ORDER BY term_no');
  $tstmt->execute([$activeYear['id']]);
  $termsForYear = $tstmt->fetchAll();
  if ($selected_term_id) {
    $st = $pdo->prepare('SELECT * FROM terms WHERE id = ? AND academic_year_id = ? LIMIT 1');
    $st->execute([$selected_term_id, $activeYear['id']]);
    $selected_term = $st->fetch();
  }
}

$selected_class = intval($_GET['class_id'] ?? ($_POST['class_id'] ?? 0));
$week_start = $_GET['week_start'] ?? ($_POST['week_start'] ?? '');
$week_label = trim($_GET['week_label'] ?? ($_POST['week_label'] ?? ''));
$selected_week_no = intval($_GET['week_no'] ?? ($_POST['week_no'] ?? 0));

// default week_start to this week's Monday
if (!$week_start) {
  // prefer selected term if provided when computing week start
  if ($selected_term && $selected_week_no > 0 && intval($selected_term['total_weeks'] ?? 0) >= $selected_week_no) {
    $dt = new DateTime($selected_term['start_date'] ?: $activeYear['start_date']);
    $dt->modify('+' . (($selected_week_no - 1) * 7) . ' days');
    $week_start = $dt->format('Y-m-d');
    if (!$week_label) $week_label = 'Week ' . $selected_week_no;
  } elseif ($activeYear && $selected_week_no > 0 && intval($activeYear['total_weeks'] ?? 0) >= $selected_week_no) {
    $dt = new DateTime($activeYear['start_date']);
    $dt->modify('+' . (($selected_week_no - 1) * 7) . ' days');
    $week_start = $dt->format('Y-m-d');
    if (!$week_label) $week_label = 'Week ' . $selected_week_no;
  } else {
    $dt = new DateTime();
    $dt->modify('monday this week');
    $week_start = $dt->format('Y-m-d');
  }
}

// compute 5 days Monday-Friday
$days = [];
$d = new DateTime($week_start);
for ($i=0;$i<5;$i++) { $days[] = $d->format('Y-m-d'); $d->modify('+1 day'); }

// optional single student view
// for dropdown population
$students = [];
$selected_student = intval($_GET['student_id'] ?? ($_POST['student_id'] ?? 0));
$studentsForSelect = [];
if ($selected_student) {
  // if class not provided, infer from student
  if (!$selected_class) {
    $c = $pdo->prepare('SELECT class_id FROM students WHERE id = ?');
    $c->execute([$selected_student]);
    $selected_class = $c->fetchColumn();
  }
  $stmt = $pdo->prepare('SELECT id, full_name FROM students WHERE id = ?');
  $stmt->execute([$selected_student]);
  $row = $stmt->fetch();
  if ($row) $students = [$row];
  // also populate dropdown of all students in class for convenience
  if ($selected_class) {
    $sstmt = $pdo->prepare('SELECT id, full_name FROM students WHERE class_id = ? ORDER BY full_name');
    $sstmt->execute([$selected_class]);
    $studentsForSelect = $sstmt->fetchAll();
  }
} elseif ($selected_class) {
  $stmt = $pdo->prepare('SELECT id, full_name FROM students WHERE class_id = ? ORDER BY full_name');
  $stmt->execute([$selected_class]);
  $students = $stmt->fetchAll();
  // also populate dropdown
  $studentsForSelect = $students;
}

require __DIR__ . '/../includes/header.php';
?>
<h3>Weekly Daily Grid (Feeding, Bus, Attendance)</h3>

<form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-md-4">
    <label class="form-label">Class</label>
    <select name="class_id" class="form-select">
      <option value="">-- Select class --</option>
      <?php foreach ($classes as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $selected_class == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Student (optional)</label>
    <select name="student_id" class="form-select">
      <option value="">-- All students --</option>
      <?php foreach ($studentsForSelect as $ss): ?>
        <option value="<?= $ss['id'] ?>" <?= $selected_student == $ss['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ss['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Week label</label>
    <input type="text" name="week_label" class="form-control" placeholder="Week 1" value="<?=htmlspecialchars($week_label)?>">
  </div>
  <?php if ($activeYear): ?>
    <div class="col-md-3">
      <label class="form-label">Term (<?=htmlspecialchars($activeYear['name'])?>)</label>
      <select name="term_id" class="form-select">
        <option value="">-- Select term --</option>
        <?php foreach ($termsForYear as $term): ?>
          <option value="<?=intval($term['id'])?>" <?= $selected_term_id == $term['id'] ? 'selected' : '' ?>>Term <?=intval($term['term_no'])?> <?=htmlspecialchars($term['name']?:'')?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($selected_term): ?>
      <div class="col-md-3">
        <label class="form-label">Week number (<?=htmlspecialchars($selected_term['name'] ?: 'Term '.intval($selected_term['term_no']))?>)</label>
        <select name="week_no" class="form-select">
          <option value="">-- Select week --</option>
          <?php for ($w=1;$w<=intval($selected_term['total_weeks']);$w++): ?>
            <option value="<?= $w ?>" <?= $selected_week_no == $w ? 'selected' : '' ?>>Week <?= $w ?></option>
          <?php endfor; ?>
        </select>
      </div>
    <?php else: ?>
      <div class="col-md-3">
        <label class="form-label">Week start (Monday)</label>
        <input type="date" name="week_start" class="form-control" value="<?=htmlspecialchars($week_start)?>">
      </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="col-md-2">
      <label class="form-label">Week start (Monday)</label>
      <input type="date" name="week_start" class="form-control" value="<?=htmlspecialchars($week_start)?>">
    </div>
  <?php endif; ?>
  <div class="col-md-2">
    <button class="btn btn-secondary">Load</button>
  </div>
</form>

<?php
// If a single student is selected, fetch fee info and payments to show balance
if ($selected_student && !empty($students)) {
    $sId = $selected_student;
  // fetch student and class fee separately so missing DB column won't fatal
  $sInfo = $pdo->prepare('SELECT * FROM students WHERE id = ?');
  $sInfo->execute([$sId]);
  $sRow = $sInfo->fetch();
  if ($sRow) {
    $studentFee = (isset($sRow['fee_amount']) && floatval($sRow['fee_amount']) > 0) ? floatval($sRow['fee_amount']) : 0;
    // try to get class fee; if classes.fee_amount missing, catch and fallback to 0
    $classFee = 0;
    if (!empty($sRow['class_id'])) {
      try {
        $cf = $pdo->prepare('SELECT fee_amount FROM classes WHERE id = ?');
        $cf->execute([$sRow['class_id']]);
        $classFee = floatval($cf->fetchColumn() ?? 0);
      } catch (PDOException $e) {
        // column might be missing on older DBs; keep classFee as 0 and advise migration elsewhere
        $classFee = 0;
      }
    }
    if ($studentFee <= 0) $studentFee = $classFee;
    $paidTotal = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM payments WHERE student_id = ?');
    $paidTotal->execute([$sId]);
    $paidAmt = floatval($paidTotal->fetchColumn());
    $balance = $studentFee - $paidAmt;
    ?>
        <div class="card mb-3">
          <div class="card-body">
            <h5><?=htmlspecialchars($sRow['full_name'])?></h5>
            <p>Fee due: <strong>$<?=number_format($studentFee,2)?></strong> &nbsp;|&nbsp; Paid: <strong>$<?=number_format($paidAmt,2)?></strong> &nbsp;|&nbsp; Balance: <strong>$<?=number_format($balance,2)?></strong></p>
            <p><a class="btn btn-sm btn-primary" href="/myproject/school_fees_app/pages/class_view.php?class_id=<?=$sRow['class_id']?>">Open class</a></p>
          </div>
        </div>
        <?php
    }
}?>

<?php if ($selected_class && $students): ?>
  <form method="post" action="process_daily.php">
    <input type="hidden" name="class_id" value="<?=htmlspecialchars($selected_class)?>">
  <input type="hidden" name="week_start" value="<?=htmlspecialchars($week_start)?>">
  <input type="hidden" name="week_no" value="<?=intval($selected_week_no)?>">
  <input type="hidden" name="term_id" value="<?=intval($selected_term_id)?>">
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th>Student</th>
            <?php foreach ($days as $day): ?>
              <th><?= (new DateTime($day))->format('D<br>Y-m-d') ?></th>
            <?php endforeach; ?>
            <th style="min-width:140px;">Totals<br><small class="text-muted">Feed / Bus / Present</small></th>
          </tr>
        </thead>
        <tbody>
          <?php 
            $class_feed_total = 0; $class_bus_total = 0; $class_present_total = 0;
            foreach ($students as $student): 
              $student_feed_count = 0; $student_bus_count = 0; $student_present_count = 0;
          ?>
            <tr>
              <td><?=htmlspecialchars($student['full_name'])?></td>
              <?php foreach ($days as $day):
                // fetch existing record
                $stmt = $pdo->prepare('SELECT feeding_paid, bus_paid, attendance FROM daily_records WHERE student_id = ? AND day_date = ?');
                $stmt->execute([$student['id'], $day]);
                $rec = $stmt->fetch();
                $feeding = $rec['feeding_paid'] ?? 0;
                $bus = $rec['bus_paid'] ?? 0;
                $attendance = $rec['attendance'] ?? 'absent';
                // increment counters
                if ($feeding) { $student_feed_count++; $class_feed_total++; }
                if ($bus) { $student_bus_count++; $class_bus_total++; }
                if ($attendance === 'present') { $student_present_count++; $class_present_total++; }
                ?>
                <td style="min-width:180px;">
                  <div class="mb-1">
                    <small class="text-muted">Feeding</small> 
                    <!-- hidden input ensures a value is always POSTed -->
                    <input type="hidden" name="records[<?= $student['id'] ?>][<?= $day ?>][feeding]" value="0">
                    <div class="form-check form-switch">
                      <input class="form-check-input pay-switch" type="checkbox" role="switch" id="f_toggle_<?= $student['id'] ?>_<?= $day ?>" name="records[<?= $student['id'] ?>][<?= $day ?>][feeding]" value="1" <?= $feeding ? 'checked' : '' ?> data-label-on="Paid" data-label-off="Unpaid">
                      <label class="form-check-label" for="f_toggle_<?= $student['id'] ?>_<?= $day ?>"><span class="switch-label"><?= $feeding ? 'Paid' : 'Unpaid' ?></span></label>
                    </div>
                  </div>
                  <div class="mb-1">
                    <small class="text-muted">Bus</small> 
                    <input type="hidden" name="records[<?= $student['id'] ?>][<?= $day ?>][bus]" value="0">
                    <div class="form-check form-switch">
                      <input class="form-check-input pay-switch" type="checkbox" role="switch" id="b_toggle_<?= $student['id'] ?>_<?= $day ?>" name="records[<?= $student['id'] ?>][<?= $day ?>][bus]" value="1" <?= $bus ? 'checked' : '' ?> data-label-on="Paid" data-label-off="Unpaid">
                      <label class="form-check-label" for="b_toggle_<?= $student['id'] ?>_<?= $day ?>"><span class="switch-label"><?= $bus ? 'Paid' : 'Unpaid' ?></span></label>
                    </div>
                  </div>
                  <div>
                    <small class="text-muted">Attendance</small>  
                    <input type="hidden" name="records[<?= $student['id'] ?>][<?= $day ?>][attendance]" value="absent">
                    <div class="form-check form-switch">
                      <input class="form-check-input attendance-switch" type="checkbox" role="switch" id="a_toggle_<?= $student['id'] ?>_<?= $day ?>" name="records[<?= $student['id'] ?>][<?= $day ?>][attendance]" value="present" <?= $attendance === 'present' ? 'checked' : '' ?> data-label-on="Present" data-label-off="Absent">
                      <label class="form-check-label" for="a_toggle_<?= $student['id'] ?>_<?= $day ?>"><span class="switch-label"><?= $attendance === 'present' ? 'Present' : 'Absent' ?></span></label>
                    </div>
                  </div>
                </td>
              <?php endforeach; ?>
              <td>
                <div class="small">Feeding: <strong><?=$student_feed_count?></strong></div>
                <div class="small">Bus: <strong><?=$student_bus_count?></strong></div>
                <div class="small">Present: <strong><?=$student_present_count?></strong></div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th>Class totals</th>
            <th colspan="<?=count($days)?>"></th>
            <th>
              <div class="small">Feeding: <strong><?=$class_feed_total?></strong></div>
              <div class="small">Bus: <strong><?=$class_bus_total?></strong></div>
              <div class="small">Present: <strong><?=$class_present_total?></strong></div>
            </th>
          </tr>
        </tfoot>
      </table>
    </div>
    <button class="btn btn-success">Save Week</button>
  </form>
<?php elseif ($selected_class): ?>
  <div class="alert alert-info">No students in selected class.</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
// Update switch labels on change and initialize labels
document.addEventListener('DOMContentLoaded', function () {
  function syncLabel(input) {
    try {
      var label = input.closest('.form-check').querySelector('.switch-label');
      if (!label) return;
      var on = input.getAttribute('data-label-on') || 'On';
      var off = input.getAttribute('data-label-off') || 'Off';
      label.textContent = input.checked ? on : off;
    } catch (e) { /* ignore */ }
  }
  document.querySelectorAll('.pay-switch, .attendance-switch').forEach(function (el) {
    syncLabel(el);
    el.addEventListener('change', function () { syncLabel(el); });
  });
});
</script>
