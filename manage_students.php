<?php
// manage_students.php - register learners for school transport and track their fee balance.
require_once __DIR__ . '/inc/bootstrap.php';
require_view('students');
$canEdit = can_edit('students');
$term    = current_term();
$termId  = (int)($term['term_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('students');
    csrf_check();

    $adm      = trim($_POST['admission_no'] ?? '');
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name'] ?? '');
    $dob      = $_POST['date_of_birth'] ?? '';
    $gender   = $_POST['gender'] ?? '';
    $level    = $_POST['school_level'] ?? '';
    $classId  = (int)($_POST['class_id'] ?? 0);
    $routeId  = (int)($_POST['route_id'] ?? 0);
    $stopId   = (int)($_POST['pickup_stop_id'] ?? 0);
    $phone    = trim($_POST['guardian_phone'] ?? '');
    $feeInput = ($_POST['fee_amount'] ?? '') !== '' ? (float)$_POST['fee_amount'] : null;

    $stop = $stopId ? db_one('SELECT route_id FROM route_stops WHERE stop_id = ?', [$stopId]) : null;
    $route = $routeId ? db_one('SELECT termly_fee FROM routes WHERE route_id = ?', [$routeId]) : null;

    if (!$termId) {
        flash('error', 'No term exists yet. Ask the administrator to add one (Administration > Terms).');
    } elseif ($adm === '' || $first === '' || $last === '' || $dob === '') {
        flash('error', 'Admission number, names and date of birth are required.');
    } elseif (!in_array($gender, ['Male', 'Female'], true) || !in_array($level, ['Nursery', 'Primary', 'Secondary'], true)) {
        flash('error', 'Choose a valid gender and school level.');
    } elseif (!$route || !$stop || (int)$stop['route_id'] !== $routeId) {
        flash('error', 'Choose a route and a pick-up stop that belongs to that route.');
    } elseif ($feeInput !== null && $feeInput < 0) {
        flash('error', 'The fee cannot be negative.');
    } else {
        $seats = (int)db_val('SELECT COALESCE(SUM(v.seating_capacity), 0) FROM vehicle_assignments a
                              JOIN vehicles v ON v.vehicle_id = a.vehicle_id
                              WHERE a.route_id = ? AND a.term_id = ? AND a.is_active = 1', [$routeId, $termId]);
        $registered = (int)db_val('SELECT COUNT(*) FROM student_transport WHERE route_id = ? AND term_id = ?', [$routeId, $termId]);

        if ($seats > 0 && $registered >= $seats) {
            flash('error', 'This route is full: ' . $registered . ' learners registered for ' . $seats . ' seats. Assign another vehicle first.');
        } else {
            $fee = $feeInput ?? (float)($route['termly_fee'] ?? 0);
            try {
                $pdo->beginTransaction();
                db_run('INSERT INTO students (admission_no, first_name, last_name, date_of_birth, gender, school_level, class_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                       [$adm, $first, $last, $dob, $gender, $level, $classId > 0 ? $classId : null]);
                $studentId = (int)$pdo->lastInsertId();
                db_run('INSERT INTO student_transport (student_id, route_id, pickup_stop_id, dropoff_stop_id, term_id, guardian_phone, fee_amount) VALUES (?, ?, ?, ?, ?, ?, ?)',
                       [$studentId, $routeId, $stopId, $stopId, $termId, $phone !== '' ? $phone : null, $fee]);
                $pdo->commit();
                audit('CREATE', 'students', (string)$studentId, $adm . ' ' . $first . ' ' . $last);
                flash('success', $first . ' ' . $last . ' registered for transport.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', $ex->getCode() === '23000' ? 'That admission number is already registered.' : 'Could not save the learner.');
            }
        }
    }
    redirect('manage_students.php');
}

// ---- dropdown data ----
$classes = db_all('SELECT class_id, class_name, stream FROM classes ORDER BY class_name, stream');
$routes  = db_all('SELECT route_id, route_name, termly_fee FROM routes ORDER BY route_name');
$stopsByRoute = [];
foreach (db_all('SELECT stop_id, route_id, stop_name, sequence_no FROM route_stops ORDER BY route_id, sequence_no') as $s) {
    $stopsByRoute[$s['route_id']][] = ['id' => (int)$s['stop_id'], 'name' => $s['stop_name'], 'seq' => (int)$s['sequence_no']];
}

// ---- search + filters + paging (current term) ----
$q        = trim($_GET['q'] ?? '');
$routeSel = (int)($_GET['route'] ?? 0);
$feeSel   = $_GET['fees'] ?? '';
$paidExpr = '(SELECT COALESCE(SUM(p.amount_paid), 0) FROM fee_payments p WHERE p.transport_id = st.transport_id)';

$conds  = ['st.term_id = ?'];
$params = [$termId];
if ($q !== '') {
    $like = '%' . $q . '%';
    $conds[] = "(s.admission_no LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR st.guardian_phone LIKE ?)";
    array_push($params, $like, $like, $like);
}
if ($routeSel > 0) {
    $conds[] = 'st.route_id = ?';
    $params[] = $routeSel;
}
if ($feeSel === 'unpaid')  $conds[] = "$paidExpr <= 0 AND st.fee_amount > 0";
if ($feeSel === 'partial') $conds[] = "$paidExpr > 0 AND $paidExpr < st.fee_amount";
if ($feeSel === 'paid')    $conds[] = "st.fee_amount > 0 AND $paidExpr >= st.fee_amount";
$where = 'WHERE ' . implode(' AND ', $conds);

$from = 'FROM student_transport st
         JOIN students s ON s.student_id = st.student_id
         JOIN routes r ON r.route_id = st.route_id
         LEFT JOIN route_stops ps ON ps.stop_id = st.pickup_stop_id
         LEFT JOIN classes c ON c.class_id = s.class_id';
$pg = paginate((int)db_val("SELECT COUNT(*) $from $where", $params));
$list = db_all("SELECT s.admission_no, s.first_name, s.last_name, s.school_level, c.class_name, c.stream,
                       r.route_name, ps.stop_name, st.guardian_phone, st.fee_amount, $paidExpr AS paid
                $from $where ORDER BY s.last_name, s.first_name
                LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Student registry';
$active    = 'students';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Student transport registry</h1>
  <p class="sub"><?= $term ? e($term['term_name'] . ', ' . $term['academic_year']) : 'No term set up yet' ?> &middot; learners registered for the school bus.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Register a learner</h2>
  <form method="post" action="manage_students.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Admission number</label><input name="admission_no" placeholder="e.g. ADM/2026/015" required></div>
      <div class="field"><label>First name</label><input name="first_name" required></div>
      <div class="field"><label>Last name</label><input name="last_name" required></div>
      <div class="field"><label>Date of birth</label><input type="date" name="date_of_birth" max="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label>Gender</label><select name="gender"><option>Male</option><option>Female</option></select></div>
      <div class="field"><label>School level</label><select name="school_level"><option>Nursery</option><option>Primary</option><option>Secondary</option></select></div>
      <div class="field"><label>Class</label>
        <select name="class_id"><option value="0">-- Select class --</option>
          <?php foreach ($classes as $c): ?><option value="<?= (int)$c['class_id'] ?>"><?= e($c['class_name'] . ($c['stream'] ? ' ' . $c['stream'] : '')) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Route</label>
        <select name="route_id" id="route_id" required><option value="">-- Select route --</option>
          <?php foreach ($routes as $r): ?><option value="<?= (int)$r['route_id'] ?>" data-fee="<?= e($r['termly_fee']) ?>"><?= e($r['route_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Pick-up stop</label>
        <select name="pickup_stop_id" id="pickup_stop_id" required><option value="">-- Choose a route first --</option></select></div>
      <div class="field"><label>Guardian phone</label><input name="guardian_phone" placeholder="e.g. 0772000000"></div>
      <div class="field"><label>Fee for the term (<?= e(CURRENCY) ?>)</label><input type="number" name="fee_amount" id="fee_amount" min="0" step="1">
        <div class="hint">Filled in from the route; change it if the learner has a discount.</div></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Register learner</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2>Registered learners</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, admission no. or phone">
    <select name="route"><option value="0">All routes</option>
      <?php foreach ($routes as $r): ?><option value="<?= (int)$r['route_id'] ?>"<?= $routeSel === (int)$r['route_id'] ? ' selected' : '' ?>><?= e($r['route_name']) ?></option><?php endforeach; ?>
    </select>
    <select name="fees"><option value="">All fee statuses</option>
      <option value="unpaid"<?= $feeSel === 'unpaid' ? ' selected' : '' ?>>Unpaid</option>
      <option value="partial"<?= $feeSel === 'partial' ? ' selected' : '' ?>>Part paid</option>
      <option value="paid"<?= $feeSel === 'paid' ? ' selected' : '' ?>>Fully paid</option>
    </select>
    <button class="btn btn-outline" type="submit">Filter</button>
    <?php if ($q !== '' || $routeSel > 0 || $feeSel !== ''): ?><a class="btn btn-outline" href="manage_students.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$list): ?><p class="empty">No learners found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Adm. no.</th><th>Learner</th><th>Class</th><th>Route</th><th>Pick-up stop</th><th>Guardian</th><th class="num">Fee</th><th class="num">Balance</th><th>Fees</th></tr></thead>
    <tbody>
    <?php foreach ($list as $s):
        $fee = (float)$s['fee_amount']; $paid = (float)$s['paid']; $bal = max(0, $fee - $paid);
        if ($fee <= 0)            { $badge = '<span class="badge badge-grey">No fee</span>'; }
        elseif ($paid >= $fee)    { $badge = '<span class="badge badge-green">Paid</span>'; }
        elseif ($paid > 0)        { $badge = '<span class="badge badge-amber">Part paid</span>'; }
        else                      { $badge = '<span class="badge badge-red">Unpaid</span>'; } ?>
      <tr>
        <td><strong><?= e($s['admission_no']) ?></strong></td>
        <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
        <td><?= e($s['class_name'] ? $s['class_name'] . ($s['stream'] ? ' ' . $s['stream'] : '') : $s['school_level']) ?></td>
        <td><?= e($s['route_name']) ?></td>
        <td><?= e($s['stop_name'] ?: '-') ?></td>
        <td class="nowrap"><?= e($s['guardian_phone'] ?: '-') ?></td>
        <td class="num"><?= e(number_format($fee)) ?></td>
        <td class="num"><?= e(number_format($bal)) ?></td>
        <td><?= $badge ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>

<?php if ($canEdit): ?>
<script>
  // Stops depend on the chosen route; the fee is copied from the route.
  var STOPS = <?= json_encode($stopsByRoute, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var routeSel = document.getElementById('route_id'),
      stopSel  = document.getElementById('pickup_stop_id'),
      feeInput = document.getElementById('fee_amount');
  routeSel.addEventListener('change', function () {
    stopSel.innerHTML = '<option value="">-- Select stop --</option>';
    (STOPS[this.value] || []).forEach(function (s) {
      var o = document.createElement('option');
      o.value = s.id; o.textContent = s.seq + '. ' + s.name;
      stopSel.appendChild(o);
    });
    var opt = this.options[this.selectedIndex];
    if (opt && opt.dataset.fee) { feeInput.value = Math.round(opt.dataset.fee); }
  });
</script>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
