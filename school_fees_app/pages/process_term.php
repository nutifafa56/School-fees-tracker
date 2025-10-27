<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = pdo_connect();

// Create or update a term
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // set active by id
    if (!empty($_POST['set_active'])) {
        $tid = intval($_POST['set_active']);
        // find academic_year_id for this term
        $row = $pdo->prepare('SELECT academic_year_id FROM terms WHERE id = ?');
        $row->execute([$tid]);
        $yid = $row->fetchColumn();
        if ($yid) {
            // clear other active flags for that academic year
            $stmt = $pdo->prepare('UPDATE terms SET is_active = 0 WHERE academic_year_id = ?');
            $stmt->execute([$yid]);
            $u = $pdo->prepare('UPDATE terms SET is_active = 1 WHERE id = ?');
            $u->execute([$tid]);
            header('Location: terms.php?year_id=' . intval($yid) . '&msg=Activated'); exit;
        }
    }

    // create 3 default terms helper
    if (!empty($_POST['create_defaults']) && $academic_year_id) {
        try {
            $ay = $pdo->prepare('SELECT start_date, end_date FROM academic_years WHERE id = ? LIMIT 1');
            $ay->execute([$academic_year_id]);
            $row = $ay->fetch();
            if ($row) {
                $start = new DateTime($row['start_date']);
                $end = new DateTime($row['end_date']);
                $totalDays = (int)$end->diff($start)->format('%a') + 1;
                $part = intdiv($totalDays, 3);
                $dates = [];
                $s = clone $start;
                for ($i=0;$i<3;$i++) {
                    $pStart = clone $s;
                    $pEnd = clone $s;
                    if ($i < 2) {
                        $pEnd->modify('+' . ($part - 1) . ' days');
                    } else {
                        // last term goes to overall end
                        $pEnd = clone $end;
                    }
                    $dates[] = [$pStart->format('Y-m-d'), $pEnd->format('Y-m-d')];
                    $s = clone $pEnd;
                    $s->modify('+1 day');
                }
                // insert the 3 terms
                foreach ($dates as $idx => $d) {
                    $days = (new DateTime($d[1]))->diff(new DateTime($d[0]))->format('%a') + 1;
                    $weeks = max(0, intdiv($days,7));
                    // ensure at least 1 week if range is shorter
                    if ($weeks == 0 && $days > 0) $weeks = 1;
                    $ins = $pdo->prepare('INSERT INTO terms (academic_year_id, term_no, name, start_date, end_date, total_weeks, is_active) VALUES (?, ?, ?, ?, ?, ?, 0)');
                    $ins->execute([$academic_year_id, $idx+1, 'Term '.($idx+1), $d[0], $d[1], $weeks]);
                }
                // update academic year total_weeks
                $sum = $pdo->prepare('SELECT IFNULL(SUM(total_weeks),0) FROM terms WHERE academic_year_id = ?');
                $sum->execute([$academic_year_id]);
                $total = intval($sum->fetchColumn());
                $pdo->prepare('UPDATE academic_years SET total_weeks = ? WHERE id = ?')->execute([$total, $academic_year_id]);
            }
        } catch (Exception $e) { /* ignore errors */ }
        header('Location: terms.php?year_id=' . intval($academic_year_id) . '&msg=Default+terms+created'); exit;
    }

    $academic_year_id = intval($_POST['academic_year_id'] ?? 0);
    $term_no = intval($_POST['term_no'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $total_weeks = intval($_POST['total_weeks'] ?? 0);
    $is_active = !empty($_POST['is_active']) ? 1 : 0;

    if (!empty($_POST['edit_id'])) {
        $edit_id = intval($_POST['edit_id']);
        $u = $pdo->prepare('UPDATE terms SET term_no = ?, name = ?, start_date = ?, end_date = ?, total_weeks = ?, is_active = ? WHERE id = ? AND academic_year_id = ?');
        $u->execute([$term_no, $name ?: null, $start_date ?: null, $end_date ?: null, $total_weeks, $is_active, $edit_id, $academic_year_id]);
        // if set active, clear others
        if ($is_active) {
            $pdo->prepare('UPDATE terms SET is_active = 0 WHERE academic_year_id = ? AND id <> ?')->execute([$academic_year_id, $edit_id]);
        }
        // update academic_years.total_weeks as cumulative sum of term weeks
        try {
            $sum = $pdo->prepare('SELECT IFNULL(SUM(total_weeks),0) FROM terms WHERE academic_year_id = ?');
            $sum->execute([$academic_year_id]);
            $total = intval($sum->fetchColumn());
            $pdo->prepare('UPDATE academic_years SET total_weeks = ? WHERE id = ?')->execute([$total, $academic_year_id]);
        } catch (Exception $e) { /* ignore */ }
        header('Location: terms.php?year_id=' . intval($academic_year_id) . '&msg=Term+updated'); exit;
    }

    // insert new term
    $ins = $pdo->prepare('INSERT INTO terms (academic_year_id, term_no, name, start_date, end_date, total_weeks, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $ins->execute([$academic_year_id, $term_no, $name ?: null, $start_date ?: null, $end_date ?: null, $total_weeks, $is_active]);
    // if active, clear others
    if ($is_active) {
        $newId = $pdo->lastInsertId();
        $pdo->prepare('UPDATE terms SET is_active = 0 WHERE academic_year_id = ? AND id <> ?')->execute([$academic_year_id, $newId]);
    }
    // update academic_years.total_weeks as cumulative sum of term weeks
    try {
        $sum = $pdo->prepare('SELECT IFNULL(SUM(total_weeks),0) FROM terms WHERE academic_year_id = ?');
        $sum->execute([$academic_year_id]);
        $total = intval($sum->fetchColumn());
        $pdo->prepare('UPDATE academic_years SET total_weeks = ? WHERE id = ?')->execute([$total, $academic_year_id]);
    } catch (Exception $e) { /* ignore */ }
    header('Location: terms.php?year_id=' . intval($academic_year_id) . '&msg=Term+created');
}

header('Location: academic_years.php');
exit;
