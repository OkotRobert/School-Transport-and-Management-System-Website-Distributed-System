<?php
// assignments.php - which vehicle, driver and attendant run which route this term.
require_once __DIR__ . '/inc/bootstrap.php';
require_view('assignments');
$canEdit = can_edit('assignments');
$term    = current_term();
$termId  = (int)($term['term_id'] ?? 0);
$today   = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('assignments');
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $vehicleId   = (int)($_POST['vehicle_id'] ?? 0);
        $routeId     = (int)($_POST['route_id'] ?? 0);
        $driverId    = (int)($_POST['driver_id'] ?? 0);
        $attendantId = (int)($_POST['attendant_id'] ?? 0);

        $vehicle = db_one('SELECT * FROM vehicles WHERE vehicle_id = ?', [$vehicleId]);
        $driver  = db_one('SELECT * FROM drivers WHERE driver_id = ? AND is_active = 1', [$driverId]);

        if (!$termId) {
            flash('error', 'Add a term first (Administration > Terms).');
        } elseif (!$vehicle || $routeId < 1 || !$driver) {
            flash('error', 'Choose a vehicle, a route and a driver.');
        } elseif ($vehicle['status'] !== 'Active') {
            flash('error', 'Vehicle ' . $vehicle['registration_no'] . ' is not active (' . $vehicle['status'] . ').');
        } elseif ($vehicle['insurance_expiry'] && $vehicle['insurance_expiry'] < $today) {
            flash('error', 'Vehicle ' . $vehicle['registration_no'] . ' has expired insurance. Renew it before assigning.');
        } elseif ($vehicle['licence_expiry'] && $vehicle['licence_expiry'] < $today) {
            flash('error', 'Vehicle ' . $vehicle['registration_no'] . ' has an expired road licence. Renew it before assigning.');
        } elseif ($driver['licence_expiry'] && $driver['licence_expiry'] < $today) {
            flash('error', 'That driver\'s permit has expired. Choose another driver.');
        } elseif ($attendantId > 0 && $attendantId === $driverId) {
            flash('error', 'The driver and the attendant must be different people.');
        } else {
            try {
                db_run('INSERT INTO vehicle_assignments (vehicle_id, route_id, driver_id, attendant_id, term_id) VALUES (?, ?, ?, ?, ?)',
                       [$vehicleId, $routeId, $driverId, $attendantId > 0 ? $attendantId : null, $termId]);
                audit('CREATE', 'vehicle_assignments', (string)$pdo->lastInsertId(), $vehicle['registration_no'] . ' on route ' . $routeId);
                flash('success', 'Assignment saved.');
            } catch (PDOException $ex) {
                flash('error', $ex->getCode() === '23000' ? 'That vehicle is already assigned to that route this term.' : 'Could not save the assignment.');
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['assignment_id'] ?? 0);
        db_run('UPDATE vehicle_assignments SET is_active = 1 - is_active, updated_at = NOW() WHERE assignment_id = ?', [$id]);
        audit('UPDATE', 'vehicle_assignments', (string)$id, 'Toggled active status');
        flash('success', 'Assignment updated.');
    }
    redirect('assignments.php');
}

$vehicles = db_all("SELECT vehicle_id, registration_no, seating_capacity FROM vehicles WHERE status = 'Active' ORDER BY registration_no");
$routes   = db_all('SELECT route_id, route_name FROM routes ORDER BY route_name');
$crew     = db_all("SELECT d.driver_id, d.role, d.licence_expiry, COALESCE(CONCAT(s.first_name, ' ', s.last_name), d.licence_no) AS name
                      FROM drivers d LEFT JOIN staff s ON s.staff_id = d.staff_id
                     WHERE d.is_active = 1 ORDER BY name");
$drivers    = array_filter($crew, fn($c) => $c['role'] !== 'Attendant');
$attendants = array_filter($crew, fn($c) => $c['role'] === 'Attendant');

// ---- search + paging ----
$q = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where = "WHERE (r.route_name LIKE ? OR v.registration_no LIKE ? OR CONCAT(COALESCE(sd.first_name, ''), ' ', COALESCE(sd.last_name, ''), ' ', d.licence_no) LIKE ?)";
    $params = [$like, $like, $like];
}
$from = "FROM vehicle_assignments a
         JOIN vehicles v ON v.vehicle_id = a.vehicle_id
         JOIN routes r   ON r.route_id   = a.route_id
         JOIN terms t    ON t.term_id    = a.term_id
         JOIN drivers d  ON d.driver_id  = a.driver_id
         LEFT JOIN staff sd ON sd.staff_id = d.staff_id
         LEFT JOIN drivers ad ON ad.driver_id = a.attendant_id
         LEFT JOIN staff sa ON sa.staff_id = ad.staff_id";
$pg = paginate((int)db_val("SELECT COUNT(*) $from $where", $params));
$list = db_all("SELECT a.assignment_id, a.is_active, v.registration_no, v.seating_capacity, r.route_name, t.term_name, t.academic_year,
                       COALESCE(CONCAT(sd.first_name, ' ', sd.last_name), d.licence_no) AS driver_name,
                       COALESCE(CONCAT(sa.first_name, ' ', sa.last_name), ad.licence_no) AS attendant_name
                $from $where ORDER BY t.start_date DESC, r.route_name
                LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Assignments';
$active    = 'assignments';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Assignments</h1><p class="sub">Link a vehicle, driver and attendant to a route for the current term. Trips are started from these.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>New assignment<?= $term ? ' &middot; ' . e($term['term_name'] . ' ' . $term['academic_year']) : '' ?></h2>
  <?php if (!$term): ?>
    <p class="empty">No term exists yet. Add one under Administration &gt; Terms first.</p>
  <?php else: ?>
  <form method="post" action="assignments.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="form-grid">
      <div class="field"><label>Vehicle</label>
        <select name="vehicle_id" required><option value="">-- Choose vehicle --</option>
          <?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['vehicle_id'] ?>"><?= e($v['registration_no']) ?> (<?= (int)$v['seating_capacity'] ?> seats)</option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Route</label>
        <select name="route_id" required><option value="">-- Choose route --</option>
          <?php foreach ($routes as $r): ?><option value="<?= (int)$r['route_id'] ?>"><?= e($r['route_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Driver</label>
        <select name="driver_id" required><option value="">-- Choose driver --</option>
          <?php foreach ($drivers as $d): ?><option value="<?= (int)$d['driver_id'] ?>"><?= e($d['name']) ?><?= $d['licence_expiry'] && $d['licence_expiry'] < $today ? ' (permit expired)' : '' ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Attendant (optional)</label>
        <select name="attendant_id"><option value="0">-- None --</option>
          <?php foreach ($attendants as $d): ?><option value="<?= (int)$d['driver_id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save assignment</button></div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <h2>All assignments</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search route, vehicle or driver">
    <button class="btn btn-outline" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline" href="assignments.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$list): ?><p class="empty">No assignments found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Term</th><th>Route</th><th>Vehicle</th><th class="num">Seats</th><th>Driver</th><th>Attendant</th><th>Status</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($list as $a): ?>
      <tr>
        <td class="nowrap"><?= e($a['term_name'] . ' ' . $a['academic_year']) ?></td>
        <td><strong><?= e($a['route_name']) ?></strong></td>
        <td><?= e($a['registration_no']) ?></td>
        <td class="num"><?= (int)$a['seating_capacity'] ?></td>
        <td><?= e($a['driver_name']) ?></td>
        <td><?= e($a['attendant_name'] ?: '-') ?></td>
        <td><span class="badge <?= $a['is_active'] ? 'badge-green' : 'badge-grey' ?>"><?= $a['is_active'] ? 'Active' : 'Inactive' ?></span></td>
        <?php if ($canEdit): ?><td>
          <form method="post" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle"><input type="hidden" name="assignment_id" value="<?= (int)$a['assignment_id'] ?>">
            <button class="btn btn-outline btn-sm" type="submit"><?= $a['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
        </td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
