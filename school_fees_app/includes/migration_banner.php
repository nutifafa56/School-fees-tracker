<?php
// migration_banner.php - show an admin alert when expected student columns are missing
if (empty($__migration_banner_shown)) {
    $__migration_banner_shown = true;
    try {
        $needed = ['fee_amount','half_scholarship','fee_percentage','student_id_number','parent_name','parent_contact'];
        $placeholders = implode(',', array_fill(0, count($needed), '?'));
        $stmt = pdo_connect()->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME IN ($placeholders)");
        $stmt->execute($needed);
        $found = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        $missing = array_diff($needed, $found);
        if (!empty($missing)) {
            ?>
            <div class="alert alert-warning">
              <h6 class="mb-1">Database migration recommended</h6>
              <div class="small text-muted">Your database is missing some student/profile columns that enable scholarships, per-student fees and better reporting.</div>
              <ul class="mb-2 mt-2">
                <?php foreach ($missing as $m): ?><li><?=htmlspecialchars($m)?></li><?php endforeach; ?>
              </ul>
              <div>
                <a class="btn btn-sm btn-primary" href="/myproject/school_fees_app/pages/migrate.php">Run Migration Helper</a>
                <a class="btn btn-sm btn-outline-secondary" href="/myproject/school_fees_app/db.sql">View db.sql</a>
              </div>
            </div>
            <?php
        }
    } catch (Exception $e) {
        // if anything goes wrong, don't break the page
    }
}
