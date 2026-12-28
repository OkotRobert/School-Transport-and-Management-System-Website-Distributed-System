<?php
// terms.php - school terms (administrator only). Registration and fees are tied to the current term.
require_once __DIR__ . '/inc/bootstrap.php';
require_view('terms');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('terms');
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $year  = trim($_POST['academic_year'] ?? '');
        $name  = $_POST['term_name'] ?? '';
        $start = $_POST['start_date'] ?? '';
        $end   = $_POST['end_date'] ?? '';
        $makeCurrent = !empty($_POST['is_current']);

        if (!preg_match('#^\d{4}/\d{4}$#', $year)) {
            flash('error', 'Academic year must look like 2026/2027.');
        } elseif (!in_array($name, ['Term 1', 'Term 2', 'Term 3'], true)) {
            flash('error', 'Choose a term.');
        } elseif ($start === '' || $end === '' || $end < $start) {
            flash('error', 'Enter valid start and end dates (the end cannot be before the start).');
        } else {
            try {
                $pdo->beginTransaction();
                if ($makeCurrent) {
                    $pdo->exec('UPDATE terms SET is_current = 0');
                }
                db_run('INSERT INTO terms (academic_year, term_name, start_date, end_date, is_current) VALUES (?, ?, ?, ?, ?)',
                       [$year, $name, $start, $end, $makeCurrent ? 1 : 0]);
                $pdo->commit();
                audit('CREATE', 'terms', (string)$pdo->lastInsertId(), $name . ' ' . $year);
                flash('success', $name . ' ' . $year . ' added.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', $ex->getCode() === '23000' ? 'That term already exists.' : 'Could not save the term.');
            }
        }
    } elseif ($action === 'set_current') {
        $id = (int)($_POST['term_id'] ?? 0);
        $pdo->beginTransaction();
        $pdo->exec('UPDATE terms SET is_current = 0');
        db_run('UPDATE terms SET is_current = 1 WHERE term_id = ?', [$id]);
        $pdo->commit();
        audit('UPDATE', 'terms', (string)$id, 'Set as current term');
        flash('success', 'Current term updated.');
    }
    redirect('terms.php');
}

$terms = db_all('SELECT t.*, (SELECT COUNT(*) FROM student_transport st WHERE st.term_id = t.term_id) AS learners
                   FROM terms t ORDER BY t.start_date DESC');

$pageTitle = 'Terms';
$active    = 'terms';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Terms</h1><p class="sub">Learner registrations, fees and trip rosters belong to the current term.</p></div>

<div class="card">
  <h2>Add a term</h2>
  <form method="post" action="terms.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="form-grid">
      <div class="field"><label>Academic year</label><input name="academic_year" placeholder="2026/2027" maxlength="9" required></div>
      <div class="field"><label>Term</label><select name="term_name" required><option>Term 1</option><option>Term 2</option><option>Term 3</option></select></div>
      <div class="field"><label>Start date</label><input type="date" name="start_date" required></div>
      <div class="field"><label>End date</label><input type="date" name="end_date" required></div>
      <div class="field"><label>&nbsp;</label><label style="font-weight:500"><input type="checkbox" name="is_current" value="1"> Make this the current term</label></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save term</button></div>
  </form>
</div>

<div class="card">
  <h2>All terms</h2>
  <?php if (!$terms): ?><p class="empty">No terms yet. Add the first one above.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Year</th><th>Term</th><th>Starts</th><th>Ends</th><th class="num">Learners</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($terms as $t): ?>
      <tr>
        <td><?= e($t['academic_year']) ?></td><td><strong><?= e($t['term_name']) ?></strong></td>
        <td><?= e(date('d M Y', strtotime($t['start_date']))) ?></td><td><?= e(date('d M Y', strtotime($t['end_date']))) ?></td>
        <td class="num"><?= (int)$t['learners'] ?></td>
        <td><?= $t['is_current'] ? '<span class="badge badge-green">Current</span>' : '<span class="badge badge-grey">Past or future</span>' ?></td>
        <td><?php if (!$t['is_current']): ?>
          <form method="post" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="set_current"><input type="hidden" name="term_id" value="<?= (int)$t['term_id'] ?>">
            <button class="btn btn-outline btn-sm" type="submit">Make current</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
