<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

$class_id = intval($_GET['class_id'] ?? ($_POST['class_id'] ?? 0));
if (!$class_id) {
    header('Location: /myproject/school_fees_app/pages/academic_years.php');
    exit;
}

$stmt = $pdo->prepare('SELECT c.*, ay.name as year_name FROM classes c LEFT JOIN academic_years ay ON c.academic_year_id = ay.id WHERE c.id = ?');
$stmt->execute([$class_id]);
$class = $stmt->fetch();
if (!$class) { header('Location: /myproject/school_fees_app/pages/academic_years.php'); exit; }

// students in class
$stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = ? ORDER BY full_name');
$stmt->execute([$class_id]);
$students = $stmt->fetchAll();

// compute class-level aggregates: student count, expected total, collected total, outstanding
$class_student_count = intval(count($students));
$expectedStmt = $pdo->prepare("SELECT IFNULL(SUM(
  (CASE WHEN COALESCE(s.fee_amount,0) > 0 THEN s.fee_amount ELSE COALESCE(c.fee_amount,0) END) *
  (CASE WHEN COALESCE(s.half_scholarship,0)=1 THEN 0.5 ELSE (COALESCE(s.fee_percentage,100)/100) END)
),0) FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.class_id = ?");
$expectedStmt->execute([$class_id]);
$class_expected_total = floatval($expectedStmt->fetchColumn());
$collectedStmt = $pdo->prepare('SELECT IFNULL(SUM(p.amount),0) FROM payments p JOIN students s ON p.student_id = s.id WHERE s.class_id = ?');
$collectedStmt->execute([$class_id]);
$class_collected_total = floatval($collectedStmt->fetchColumn());
$class_outstanding = max(0, $class_expected_total - $class_collected_total);

// fetch terms for this class's academic year so payments can be tied to a term
$termsForClassYear = [];
if (!empty($class['academic_year_id'])) {
  $tq = $pdo->prepare('SELECT * FROM terms WHERE academic_year_id = ? ORDER BY term_no');
  $tq->execute([$class['academic_year_id']]);
  $termsForClassYear = $tq->fetchAll();
}
// allow an optional term_id in the query to preselect a term in the payments form
$selected_term_id = intval($_GET['term_id'] ?? 0);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/migration_banner.php';
?>
<h4>Class: <?=htmlspecialchars($class['name'])?> <small class="text-muted">(<?=htmlspecialchars($class['year_name'])?>)</small></h4>

<div class="mb-3">
  <div class="row">
    <div class="col-md-3"><div class="card p-2"><small class="text-muted">Students</small><div class="fw-bold"><?= $class_student_count ?></div></div></div>
    <div class="col-md-3"><div class="card p-2"><small class="text-muted">Collected</small><div class="fw-bold">$<?=number_format($class_collected_total,2)?></div></div></div>
    <div class="col-md-3"><div class="card p-2"><small class="text-muted">Outstanding</small><div class="fw-bold">$<?=number_format($class_outstanding,2)?></div></div></div>
    <div class="col-md-3"><div class="card p-2"><small class="text-muted">Class fee</small><div class="fw-bold">$<?=number_format($class['fee_amount'] ?? 0,2)?></div></div></div>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <h5>Add Student</h5>
    <form method="post" action="process_student.php">
      <input type="hidden" name="class_id" value="<?=$class_id?>">
      <div class="row">
        <div class="col-md-4 mb-2">
          <label class="form-label">First name</label>
          <input name="first_name" class="form-control">
        </div>
        <div class="col-md-4 mb-2">
          <label class="form-label">Other names</label>
          <input name="other_names" class="form-control">
        </div>
        <div class="col-md-4 mb-2">
          <label class="form-label">Last name</label>
          <input name="last_name" class="form-control">
        </div>
      </div>
      <div class="mb-2">
        <label class="form-label">Full name (optional, will be built from name parts)</label>
        <input name="full_name" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select"><option value="">--</option><option>Male</option><option>Female</option></select>
      </div>
      <div class="mb-2">
        <label class="form-label">DOB</label>
        <input name="dob" type="date" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Contact</label>
        <input name="contact" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Student ID Number</label>
        <input name="student_id_number" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Parent/Guardian name</label>
        <input name="parent_name" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Parent/Guardian contact</label>
        <input name="parent_contact" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Religion</label>
        <select name="religion" class="form-select"><option value="">--</option><option>Christian</option><option>Muslim</option><option>Other</option></select>
      </div>
      <div class="mb-2">
        <label class="form-label">Language spoken</label>
        <input name="language_spoken" class="form-control">
      </div>
      <div class="mb-2">
        <label class="form-label">Fee Amount (optional)</label>
        <input name="fee_amount" type="number" step="0.01" class="form-control" value="<?=htmlspecialchars(number_format($class['fee_amount'] ?? 0,2))?>">
      </div>
      <div class="row">
        <div class="col-md-4 mb-2">
          <label class="form-label">Fee %</label>
          <input name="fee_percentage" type="number" step="0.01" min="0" max="100" class="form-control" value="100">
        </div>
        <div class="col-md-4 mb-2">
          <label class="form-label">Half scholarship</label>
          <div class="form-check"><input type="checkbox" name="half_scholarship" value="1" class="form-check-input" id="half_sch"><label class="form-check-label" for="half_sch">Yes</label></div>
        </div>
      </div>
      <button class="btn btn-primary">Add Student</button>
    </form>
  </div>
  <div class="col-md-6">
    <h5>Students</h5>
    <table class="table table-sm">
      <thead><tr><th>Name</th><th>Age</th><th>Fee</th><th>Balance</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($students as $s):
          $paid = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM payments WHERE student_id = ?');
          $paid->execute([$s['id']]);
          $paidAmt = $paid->fetchColumn();
          $classFee = floatval($class['fee_amount'] ?? 0);
          $studentFee = (isset($s['fee_amount']) && floatval($s['fee_amount']) > 0) ? floatval($s['fee_amount']) : $classFee;
          $balance = $studentFee - $paidAmt;
          // compute age from dob
          $age = '';
          if (!empty($s['dob'])) {
              $dob = new DateTime($s['dob']);
              $now = new DateTime();
              $diff = $now->diff($dob);
              $age = $diff->y;
          }
        ?>
          <tr>
            <td>
              <strong><?=htmlspecialchars($s['full_name'])?></strong><br>
              <small class="text-muted">
                <?php if (!empty($s['student_id_number'])): ?>ID: <?=htmlspecialchars($s['student_id_number'])?> &middot; <?php endif; ?>
                <?php if (!empty($s['parent_name'])): ?>Parent: <?=htmlspecialchars($s['parent_name'])?><?php if (!empty($s['parent_contact'])): ?> (<?=htmlspecialchars($s['parent_contact'])?>)<?php endif; ?> &middot; <?php endif; ?>
                <?php if (!empty($s['religion'])): ?>Religion: <?=htmlspecialchars($s['religion'])?> &middot; <?php endif; ?>
                <?php if (!empty($s['language_spoken'])): ?>Lang: <?=htmlspecialchars($s['language_spoken'])?><?php endif; ?>
              </small>
            </td>
            <td><?= $age !== '' ? intval($age) . ' yrs' : '-' ?></td>
            <td>$<?=number_format($studentFee,2)?></td>
            <td>$<?=number_format($balance,2)?></td>
            <td>
              <a class="btn btn-sm btn-outline-secondary" href="/myproject/school_fees_app/pages/daily_grid.php?class_id=<?=$class_id?>&student_id=<?=$s['id']?>">Daily Grid</a>
              <a class="btn btn-sm btn-outline-primary" href="class_view.php?class_id=<?=$class_id?>&edit_student=<?=$s['id']?>">Edit</a>
              <form method="post" action="process_student.php" style="display:inline">
                <input type="hidden" name="delete_id" value="<?=$s['id']?>">
                <input type="hidden" name="class_id" value="<?=$class_id?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h5 class="mt-3">Open Student Daily Grid</h5>
    <form method="get" action="/myproject/school_fees_app/pages/daily_grid.php" class="row g-2 mb-3">
      <input type="hidden" name="class_id" value="<?=$class_id?>">
      <div class="col-md-8">
        <select name="student_id" class="form-select">
          <option value="">-- Select student --</option>
          <?php foreach ($students as $s): ?>
            <option value="<?=$s['id']?>"><?=htmlspecialchars($s['full_name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <button class="btn btn-secondary">Open Grid</button>
      </div>
    </form>

    <h5 class="mt-3">Payments</h5>
    <form method="post" action="process_payment.php" class="row g-2">
      <input type="hidden" name="class_id" value="<?=$class_id?>">
      <?php if (!empty($termsForClassYear)): ?>
        <div class="col-md-12 mb-2">
          <label class="form-label">Term</label>
          <select name="term_id" class="form-select">
            <option value="">-- Select term (optional) --</option>
            <?php foreach ($termsForClassYear as $t): ?>
              <option value="<?=intval($t['id'])?>" <?= $selected_term_id == $t['id'] ? 'selected' : '' ?>>Term <?=intval($t['term_no'])?> <?=htmlspecialchars($t['name']?:'')?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <input type="hidden" name="term_id" value="">
      <?php endif; ?>
      <div class="col-md-6">
        <label class="form-label">Student</label>
        <select name="student_id" class="form-select" required>
          <option value="">-- Select --</option>
          <?php foreach ($students as $s):
            $paid = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM payments WHERE student_id = ?');
            $paid->execute([$s['id']]);
            $paidAmt = floatval($paid->fetchColumn());
            $classFee = floatval($class['fee_amount'] ?? 0);
            $studentFee = (isset($s['fee_amount']) && floatval($s['fee_amount']) > 0) ? floatval($s['fee_amount']) : $classFee;
            $balance = $studentFee - $paidAmt;
          ?>
            <option value="<?=$s['id']?>"><?=htmlspecialchars($s['full_name'])?> (Balance $<?=number_format($balance,2)?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Amount</label>
        <input name="amount" type="number" step="0.01" class="form-control" required>
      </div>
      <div class="col-md-3 align-self-end">
        <button class="btn btn-success">Record Payment</button>
      </div>
    </form>
    <h6 class="mt-3">Recent Payments</h6>
    <?php
      // fetch recent payments for students in this class
      $pidStmt = $pdo->prepare('SELECT p.*, s.full_name FROM payments p LEFT JOIN students s ON p.student_id = s.id WHERE s.class_id = ? ORDER BY p.paid_at DESC LIMIT 10');
      $pidStmt->execute([$class_id]);
      $recent = $pidStmt->fetchAll();
    ?>
    <?php if ($recent): ?>
      <table class="table table-sm">
        <thead><tr><th>Date</th><th>Student</th><th>Amount</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><?=htmlspecialchars($r['paid_at'])?></td>
            <td><?=htmlspecialchars($r['full_name'] ?? 'Unknown')?></td>
            <td>$<?=number_format($r['amount'],2)?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="payment_receipt.php?payment_id=<?=intval($r['id'])?>" target="_blank">Print</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="text-muted small">No recent payments yet.</div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
