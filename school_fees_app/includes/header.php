<?php
// header.php - start session, basic head markup
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>School Fees App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Inter font for modern UI (like eskooly) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="/myproject/school_fees_app/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
  <div class="row">
  <nav id="app-sidebar" class="col-12 col-sm-3 col-md-2 bg-light border-end vh-100 p-3 d-flex flex-column">
      <a class="d-block mb-3 fs-5 text-decoration-none" href="/myproject/school_fees_app/index.php">School Fees</a>
      <?php
      // try to fetch active academic year id for quick links (safe if DB not available)
      $__active_year_id = null;
      try {
          if (!function_exists('pdo_connect')) include __DIR__ . '/../config.php';
          $__pdo_temp = pdo_connect();
          $ar = $__pdo_temp->query('SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1')->fetch();
          if ($ar) $__active_year_id = $ar['id'];
      } catch (Exception $e) {
          // ignore - header should not fail if DB missing
          $__active_year_id = null;
      }
      ?>
      <ul class="nav nav-pills flex-column">
        <?php if (!empty($_SESSION['admin_id'])): ?>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/academic_years.php"><i class="bi bi-calendar3 me-2"></i>Academic Years</a></li>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/year_classes.php<?= $__active_year_id ? '?year_id=' . intval($__active_year_id) : '' ?>"><i class="bi bi-people me-2"></i>Classes</a></li>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/add_student.php"><i class="bi bi-person-plus me-2"></i>Add Student</a></li>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/daily_grid.php"><i class="bi bi-journal-check me-2"></i>Daily Grid</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/login.php"><i class="bi bi-box-arrow-in-right me-2"></i>Login</a></li>
          <li class="nav-item"><a class="nav-link" href="/myproject/school_fees_app/pages/register.php"><i class="bi bi-person-plus me-2"></i>Register</a></li>
        <?php endif; ?>
      </ul>
      <?php if (!empty($_SESSION['admin_id'])): ?>
        <div class="mt-auto">
          <a class="nav-link text-danger" href="/myproject/school_fees_app/pages/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
        </div>
      <?php endif; ?>
    </nav>
    <main id="app-main" class="col-12 col-sm-9 col-md-10 py-4">
      <div class="container">
