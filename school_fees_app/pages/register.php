<?php
require_once __DIR__ . '/../config.php';
session_start();
$pdo = pdo_connect();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($username === '') $errors[] = 'Username is required.';
    if ($password === '') $errors[] = 'Password is required.';
    if ($password !== $password2) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        // check uniqueness
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO admins (username, password) VALUES (?, ?)');
            try {
                $ins->execute([$username, $hash]);
                header('Location: /myproject/school_fees_app/pages/login.php?registered=1');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Failed to create account: ' . $e->getMessage();
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h3>Register Admin</h3>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?=htmlspecialchars($e)?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input name="username" class="form-control" value="<?=htmlspecialchars($_POST['username'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input name="password" type="password" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input name="password2" type="password" class="form-control">
      </div>
      <button class="btn btn-primary">Create Account</button>
      <a class="btn btn-link" href="/myproject/school_fees_app/pages/login.php">Back to login</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
