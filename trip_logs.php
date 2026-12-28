<?php
// trip_logs.php - start trips, tick learners on and off the bus, complete trips.
require_once __DIR__ . '/inc/bootstrap.php';
require_view('trips');
$canEdit = can_edit('trips');
$term    = current_term();
$termId  = (int)($term['term_id'] ?? 0);

$assignments = $termId ? db_all("SELECT a.assignment_id, r.route_name, v.registration_no
                                   FROM vehicle_assignments a
                                   JOIN routes r ON r.route_id = a.route_id
                                   JOIN vehicles v ON v.vehicle_id = a.vehicle_id
                                  WHERE a.is_active = 1 AND a.term_id = ? ORDER BY r.route_name", [$termId]) : [];

// ---- which trip to show: ?trip=ID, else the newest unfinished trip, else the newest trip ----
$tripId = (int)($_GET['trip'] ?? 0);
if ($tripId === 0) $tripId = (int)db_val('SELECT trip_id FROM trip_logs WHERE arrival_time IS NULL ORDER BY trip_date DESC, trip_id DESC LIMIT 1');
if ($tripId === 0) $tripId = (int)db_val('SELECT trip_id FROM trip_logs ORDER BY trip_id DESC LIMIT 1');

$trip = $tripId ? db_one("SELECT t.*, r.route_name, v.registration_no,
                                 COALESCE(CONCAT(s.first_name, ' ', s.last_name), d.licence_no) AS driver_name
                            FROM trip_logs t
                            JOIN vehicle_assignments a ON a.assignment_id = t.assignment_id
                            JOIN routes r ON r.route_id = a.route_id
                            JOIN vehicles v ON v.vehicle_id = a.vehicle_id
                            JOIN drivers d ON d.driver_id = a.driver_id
                            LEFT JOIN staff s ON s.staff_id = d.staff_id
                           WHERE t.trip_id = ?", [$tripId]) : null;

$manifest = [];
$boardedCount = $alightedCount = 0;
if ($trip) {
    $manifest = db_all('SELECT b.boarding_id, b.boarded, b.alighted, b.board_time, s.first_name, s.last_name, s.admission_no, st.stop_name
                          FROM boarding_records b
                          JOIN students s ON s.student_id = b.student_id
                          LEFT JOIN route_stops st ON st.stop_id = b.stop_id
                         WHERE b.trip_id = ? ORDER BY st.sequence_no, s.last_name', [$trip['trip_id']]);
    foreach ($manifest as $m) {
        $boardedCount  += $m['boarded'] ? 1 : 0;
        $alightedCount += $m['alighted'] ? 1 : 0;
    }
}
$isOpen = $trip && $trip['arrival_time'] === null;

// ---- trip history: search by route or vehicle, filter by date, paging ----
$q    = trim($_GET['q'] ?? '');
$date = $_GET['date'] ?? '';
$conds = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $conds[] = '(r.route_name LIKE ? OR v.registration_no LIKE ?)';
    array_push($params, $like, $like);
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $conds[] = 't.trip_date = ?';
    $params[] = $date;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$from = 'FROM trip_logs t
         JOIN vehicle_assignments a ON a.assignment_id = t.assignment_id
         JOIN routes r ON r.route_id = a.route_id
         JOIN vehicles v ON v.vehicle_id = a.vehicle_id';
$pg = paginate((int)db_val("SELECT COUNT(*) $from $where", $params));
$history = db_all("SELECT t.trip_id, t.trip_date, t.trip_type, t.departure_time, t.arrival_time, t.learners_carried, r.route_name, v.registration_no
                   $from $where ORDER BY t.trip_date DESC, t.trip_id DESC
                   LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Trip logs';
$active    = 'trips';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Trip logs</h1><p class="sub">Start a run, tick learners as they board and are dropped off, then complete the trip.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Start a trip</h2>
  <?php if (!$assignments): ?>
    <p class="empty">No active assignments for the current term. Create one under Transport &gt; Assignments first.</p>
  <?php else: ?>
  <form method="post" action="trip_process.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="start_trip">
    <div class="form-grid">
      <div class="field"><label>Route and bus</label>
        <select name="assignment_id" required><option value="">-- Choose --</option>
          <?php foreach ($assignments as $a): ?><option value="<?= (int)$a['assignment_id'] ?>"><?= e($a['route_name'] . ' [' . $a['registration_no'] . ']') ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Date</label><input type="date" name="trip_date" value="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label>Trip</label><select name="trip_type"><option value="Morning">Morning collection</option><option value="Evening">Evening drop-off</option><option value="Special">Special trip</option></select></div>
      <div class="field"><label>Departure time</label><input type="time" name="departure_time" value="<?= e(date('H:i')) ?>"></div>
      <div class="field"><label>Starting mileage (km)</label><input type="number" name="start_mileage" min="0"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Start trip</button></div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($trip): ?>
<div class="card">
  <div class="card-head">
    <h2 style="margin:0">Manifest: <?= e($trip['route_name']) ?> (<?= e($trip['trip_type']) ?>)</h2>
    <span class="badge <?= $isOpen ? 'badge-amber' : 'badge-green' ?>"><?= $isOpen ? 'In progress' : 'Completed' ?></span>
  </div>
  <p class="muted">Bus <strong><?= e($trip['registration_no']) ?></strong> &middot; Driver <?= e($trip['driver_name']) ?> &middot;
     <?= e(date('d M Y', strtotime($trip['trip_date']))) ?> &middot; Boarded <strong><?= $boardedCount ?></strong> of <?= count($manifest) ?> &middot; Dropped off <strong><?= $alightedCount ?></strong></p>

  <?php if (!$manifest): ?><p class="empty">No learners are registered on this route for the term.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Adm. no.</th><th>Learner</th><th>Stop</th><th>Boarded</th><th>Time</th><th>Dropped off</th></tr></thead>
    <tbody>
    <?php foreach ($manifest as $m): ?>
      <tr>
        <td><strong><?= e($m['admission_no']) ?></strong></td>
        <td><?= e($m['first_name'] . ' ' . $m['last_name']) ?></td>
        <td><?= e($m['stop_name'] ?: 'Main terminal') ?></td>
        <td>
          <?php if ($canEdit && $isOpen): ?>
          <form method="post" action="trip_process.php" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_board"><input type="hidden" name="record_id" value="<?= (int)$m['boarding_id'] ?>">
            <button class="btn btn-sm <?= $m['boarded'] ? '' : 'btn-outline' ?>" type="submit"><?= $m['boarded'] ? 'Boarded' : 'Mark boarded' ?></button></form>
          <?php else: ?><span class="badge <?= $m['boarded'] ? 'badge-green' : 'badge-grey' ?>"><?= $m['boarded'] ? 'Boarded' : 'Did not board' ?></span><?php endif; ?>
        </td>
        <td class="nowrap"><?= $m['board_time'] ? e(substr($m['board_time'], 0, 5)) : '-' ?></td>
        <td>
          <?php if ($canEdit && $isOpen && $m['boarded']): ?>
          <form method="post" action="trip_process.php" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_alight"><input type="hidden" name="record_id" value="<?= (int)$m['boarding_id'] ?>">
            <button class="btn btn-sm <?= $m['alighted'] ? '' : 'btn-outline' ?>" type="submit"><?= $m['alighted'] ? 'Dropped off' : 'Mark dropped off' ?></button></form>
          <?php elseif ($m['boarded']): ?><span class="badge <?= $m['alighted'] ? 'badge-green' : 'badge-red' ?>"><?= $m['alighted'] ? 'Dropped off' : 'Not dropped off' ?></span>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>

  <?php if ($canEdit && $isOpen): ?>
  <form method="post" action="trip_process.php" style="margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="end_trip"><input type="hidden" name="trip_id" value="<?= (int)$trip['trip_id'] ?>">
    <div class="form-grid">
      <div class="field"><label>Arrival time</label><input type="time" name="arrival_time" value="<?= e(date('H:i')) ?>"></div>
      <div class="field"><label>Closing mileage (km)</label><input type="number" name="end_mileage" min="0" placeholder="<?= $trip['start_mileage'] !== null ? 'Start was ' . (int)$trip['start_mileage'] : '' ?>"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Complete trip</button></div>
  </form>
  <?php elseif (!$isOpen): ?>
    <p class="muted small">Arrived <?= e(substr($trip['arrival_time'], 0, 5)) ?>
      <?= $trip['end_mileage'] !== null ? ' &middot; ' . e(number_format((int)$trip['end_mileage'] - (int)($trip['start_mileage'] ?? $trip['end_mileage']))) . ' km driven' : '' ?>
      &middot; <?= (int)$trip['learners_carried'] ?> learner(s) carried</p>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <h2>Trip history</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search route or vehicle">
    <input type="date" name="date" value="<?= e($date) ?>">
    <button class="btn btn-outline" type="submit">Filter</button>
    <?php if ($q !== '' || $date !== ''): ?><a class="btn btn-outline" href="trip_logs.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$history): ?><p class="empty">No trips found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Trip</th><th>Route</th><th>Vehicle</th><th>Departed</th><th>Arrived</th><th class="num">Carried</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($history as $h): ?>
      <tr>
        <td class="nowrap"><?= e(date('d M Y', strtotime($h['trip_date']))) ?></td>
        <td><?= e($h['trip_type']) ?></td>
        <td><?= e($h['route_name']) ?></td>
        <td><?= e($h['registration_no']) ?></td>
        <td><?= $h['departure_time'] ? e(substr($h['departure_time'], 0, 5)) : '-' ?></td>
        <td><?= $h['arrival_time'] ? e(substr($h['arrival_time'], 0, 5)) : '<span class="badge badge-amber">Open</span>' ?></td>
        <td class="num"><?= $h['learners_carried'] !== null ? (int)$h['learners_carried'] : '-' ?></td>
        <td><a class="link-strong" href="trip_logs.php?trip=<?= (int)$h['trip_id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
