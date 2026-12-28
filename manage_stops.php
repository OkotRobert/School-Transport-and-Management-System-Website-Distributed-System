<?php
// manage_stops.php
require_once __DIR__ . '/inc/bootstrap.php';
require_view('stops');
$canEdit = can_edit('stops');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('stops');
    csrf_check();
    $routeId  = (int)($_POST['route_id'] ?? 0);
    $stopName = trim($_POST['stop_name'] ?? '');
    $seq      = (int)($_POST['sequence_no'] ?? 0);
    $pickup   = ($_POST['pickup_time'] ?? '') !== '' ? $_POST['pickup_time'] : null;
    $dropoff  = ($_POST['dropoff_time'] ?? '') !== '' ? $_POST['dropoff_time'] : null;
    $landmark = trim($_POST['landmark'] ?? '');

    if ($routeId < 1 || $stopName === '' || $seq < 1) {
        flash('error', 'Choose a route and enter a stop name and a sequence number of 1 or more.');
    } else {
        try {
            db_run('INSERT INTO route_stops (route_id, stop_name, sequence_no, pickup_time, dropoff_time, landmark) VALUES (?, ?, ?, ?, ?, ?)',
                   [$routeId, $stopName, $seq, $pickup, $dropoff, $landmark !== '' ? $landmark : null]);
            audit('CREATE', 'route_stops', (string)$pdo->lastInsertId(), $stopName);
            flash('success', 'Stop "' . $stopName . '" added.');
        } catch (PDOException $ex) {
            flash('error', $ex->getCode() === '23000' ? 'That route already has a stop with sequence number ' . $seq . '. Use the next free number.' : 'Could not save the stop.');
        }
    }
    redirect('manage_stops.php');
}

$routesList = db_all('SELECT route_id, route_name FROM routes ORDER BY route_name');

// ---- search + filter + paging ----
$q       = trim($_GET['q'] ?? '');
$routeId = (int)($_GET['route'] ?? 0);
$conds = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $conds[] = '(s.stop_name LIKE ? OR s.landmark LIKE ?)';
    array_push($params, $like, $like);
}
if ($routeId > 0) {
    $conds[] = 's.route_id = ?';
    $params[] = $routeId;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$pg = paginate((int)db_val("SELECT COUNT(*) FROM route_stops s $where", $params));
$stops = db_all("SELECT s.*, r.route_name FROM route_stops s JOIN routes r ON r.route_id = s.route_id
                 $where ORDER BY r.route_name, s.sequence_no
                 LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Stops';
$active    = 'stops';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Stops</h1><p class="sub">Pick-up and drop-off stages along each route, in order.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Add a stop</h2>
  <form method="post" action="manage_stops.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Route</label>
        <select name="route_id" required>
          <option value="">-- Choose route --</option>
          <?php foreach ($routesList as $r): ?><option value="<?= (int)$r['route_id'] ?>"<?= $routeId === (int)$r['route_id'] ? ' selected' : '' ?>><?= e($r['route_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Stop name</label><input name="stop_name" placeholder="e.g. Layibi Junction Stage" required></div>
      <div class="field"><label>Sequence number</label><input type="number" name="sequence_no" min="1" placeholder="1 = first stop" required></div>
      <div class="field"><label>Landmark</label><input name="landmark" placeholder="e.g. Opposite TotalEnergies"></div>
      <div class="field"><label>Morning pick-up time</label><input type="time" name="pickup_time"></div>
      <div class="field"><label>Evening drop-off time</label><input type="time" name="dropoff_time"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save stop</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2>All stops</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search stop name or landmark">
    <select name="route"><option value="0">All routes</option>
      <?php foreach ($routesList as $r): ?><option value="<?= (int)$r['route_id'] ?>"<?= $routeId === (int)$r['route_id'] ? ' selected' : '' ?>><?= e($r['route_name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filter</button>
    <?php if ($q !== '' || $routeId > 0): ?><a class="btn btn-outline" href="manage_stops.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$stops): ?><p class="empty">No stops found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Route</th><th class="num">Seq</th><th>Stop</th><th>Landmark</th><th>AM pick-up</th><th>PM drop-off</th></tr></thead>
    <tbody>
    <?php foreach ($stops as $s): ?>
      <tr>
        <td><strong><?= e($s['route_name']) ?></strong></td>
        <td class="num"><?= (int)$s['sequence_no'] ?></td>
        <td><?= e($s['stop_name']) ?></td>
        <td><?= e($s['landmark'] ?: '-') ?></td>
        <td><?= $s['pickup_time'] ? e(substr($s['pickup_time'], 0, 5)) : '-' ?></td>
        <td><?= $s['dropoff_time'] ? e(substr($s['dropoff_time'], 0, 5)) : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
