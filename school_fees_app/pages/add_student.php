<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

// fetch classes for selection
$classes = $pdo->query('SELECT id, name FROM classes ORDER BY name')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h4>Add Student</h4>
<div class="card mb-3">
  <div class="card-body">
    <form method="post" action="process_student.php">
      <div class="mb-3">
        <label class="form-label">Class</label>
        <select name="class_id" class="form-select" required>
          <option value="">-- Select class --</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">First name</label>
          <input name="first_name" class="form-control">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Other names</label>
          <input name="other_names" class="form-control">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Last name</label>
          <input name="last_name" class="form-control">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Full name (optional)</label>
        <input name="full_name" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Student ID Number</label>
        <input name="student_id_number" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Parent/Guardian name</label>
        <input name="parent_name" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Parent/Guardian contact</label>
        <input name="parent_contact" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Religion</label>
        <select name="religion" class="form-select"><option value="">--</option><option>Christian</option><option>Muslim</option><option>Other</option></select>
      </div>
      <div class="mb-3">
        <label class="form-label">Language spoken</label>
        <input name="language_spoken" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">DOB</label>
        <input name="dob" type="date" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Contact</label>
        <input name="contact" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Fee Amount (optional)</label>
        <input name="fee_amount" type="number" step="0.01" class="form-control" placeholder="Leave blank to use class fee">
      </div>
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Fee %</label>
          <input name="fee_percentage" type="number" step="0.01" min="0" max="100" class="form-control" value="100">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Half scholarship</label>
          <div class="form-check"><input type="checkbox" name="half_scholarship" value="1" class="form-check-input" id="half_sch_add"><label class="form-check-label" for="half_sch_add">Yes</label></div>
        </div>
      </div>
      <button class="btn btn-primary">Add Student</button>
      <a class="btn btn-link" href="/myproject/school_fees_app/pages/dashboard.php">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
