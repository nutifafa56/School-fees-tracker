<?php
/**
 * Simple migration helper: adds missing columns/tables if necessary.
 * Run once locally if you upgraded an existing DB.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();
$messages = [];

// helper to check column
function column_exists($pdo, $table, $column) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return $stmt->fetchColumn() > 0;
}

// add academic_years table if missing
$res = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'academic_years'")->fetchColumn();
if (!$res) {
    $pdo->exec("CREATE TABLE academic_years (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, start_date DATE NOT NULL, end_date DATE NOT NULL, total_weeks INT NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 0, notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $messages[] = 'Created table academic_years';
}

if (!column_exists($pdo, 'classes', 'academic_year_id')) {
    $pdo->exec('ALTER TABLE classes ADD COLUMN academic_year_id INT DEFAULT NULL');
    $messages[] = 'Added column classes.academic_year_id';
}

if (!column_exists($pdo, 'students', 'fee_amount')) {
    $pdo->exec("ALTER TABLE students ADD COLUMN fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0");
    $messages[] = 'Added column students.fee_amount';
}

if (!column_exists($pdo, 'classes', 'fee_amount')) {
    $pdo->exec("ALTER TABLE classes ADD COLUMN fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0");
    $messages[] = 'Added column classes.fee_amount';
}

if (!column_exists($pdo, 'academic_years', 'total_weeks')) {
    // add total_weeks to track number of weeks per academic year
    $pdo->exec("ALTER TABLE academic_years ADD COLUMN total_weeks INT NOT NULL DEFAULT 0");
    $messages[] = 'Added column academic_years.total_weeks';
}

// add terms table to represent the 3 terms per academic year
$res = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'terms'")->fetchColumn();
if (!$res) {
    $pdo->exec("CREATE TABLE terms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        academic_year_id INT NOT NULL,
        term_no INT NOT NULL,
        name VARCHAR(100) DEFAULT NULL,
        start_date DATE DEFAULT NULL,
        end_date DATE DEFAULT NULL,
        total_weeks INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE
    )");
    $messages[] = 'Created table terms (for academic year terms)';
}

// students: add additional profile fields
$studentCols = [
    'student_id_number' => "VARCHAR(100) DEFAULT NULL",
    'parent_name' => "VARCHAR(255) DEFAULT NULL",
    'parent_contact' => "VARCHAR(100) DEFAULT NULL",
    'religion' => "VARCHAR(32) DEFAULT NULL",
    'language_spoken' => "VARCHAR(64) DEFAULT NULL",
    'first_name' => "VARCHAR(100) DEFAULT NULL",
    'last_name' => "VARCHAR(100) DEFAULT NULL",
    'other_names' => "VARCHAR(255) DEFAULT NULL",
    'half_scholarship' => "TINYINT(1) NOT NULL DEFAULT 0",
    'fee_percentage' => "DECIMAL(5,2) NOT NULL DEFAULT 100"
];
foreach ($studentCols as $col => $ddl) {
    if (!column_exists($pdo, 'students', $col)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN {$col} {$ddl}");
        $messages[] = "Added column students.{$col}";
    }
}

// add term_id to payments to associate payments with a term
if (!column_exists($pdo, 'payments', 'term_id')) {
    // ensure terms table exists (created earlier in this script)
    $pdo->exec("ALTER TABLE payments ADD COLUMN term_id INT DEFAULT NULL");
    // optionally add FK - wrapped in try to avoid failures on strict setups
    try {
        $pdo->exec("ALTER TABLE payments ADD CONSTRAINT fk_payments_term FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE SET NULL");
    } catch (Exception $e) {
        // ignore FK creation errors
    }
    $messages[] = 'Added column payments.term_id';
}

$messages[] = 'Migration complete.';
require __DIR__ . '/../includes/header.php';
?>
<h4>Migration results</h4>
<?php foreach ($messages as $m): ?>
  <div class="alert alert-info"><?=htmlspecialchars($m)?></div>
<?php endforeach; ?>
<a class="btn btn-link" href="/myproject/school_fees_app/pages/dashboard.php">Back to Dashboard</a>
<?php require __DIR__ . '/../includes/footer.php'; ?>
