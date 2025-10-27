<?php
require_once __DIR__ . '/../config.php';
session_start();
$pdo = pdo_connect();
$error = '';
// If no admin exists yet (db not seeded), create a default admin for local setup
try {
  $adminCount = $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
  if (intval($adminCount) === 0) {
    $defaultHash = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO admins (username, password) VALUES (?, ?)');
    $ins->execute(['admin', $defaultHash]);
    // helpful notice for local dev
    $error = 'A default admin account was created: username "admin" password "admin123". Please change it after login.';
  }
} catch (Exception $e) {
  // ignore - if table missing or DB issue, original error handling will surface
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please provide username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, password FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password'])) {
            $_SESSION['admin_id'] = $row['id'];
            header('Location: /myproject/school_fees_app/pages/dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h3>Admin Login</h3>
    <?php if (!empty($_GET['registered'])): ?>
      <div class="alert alert-success">Account created. You can now log in.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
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
      <button class="btn btn-primary">Login</button>
    </form>
    <hr>
    <p><strong>Default admin:</strong> username <code>admin</code> password <code>admin123</code> (change after setup)</p>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
