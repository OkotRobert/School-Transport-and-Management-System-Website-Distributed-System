<?php
// manage_routes.php
require_once __DIR__ . '/inc/bootstrap.php';
require_view('routes');
$canEdit = can_edit('routes');
$termId  = (int)(current_term()['term_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('routes');
    csrf_check();
    $name     = trim($_POST['route_name'] ?? '');
    $start    = trim($_POST['start_point'] ?? '');
    $end      = trim($_POST['end_point'] ?? '');
    $distance = ($_POST['distance_km'] ?? '') !== '' ? (float)$_POST['distance_km'] : null;
    $fee      = ($_POST['termly_fee'] ?? '') !== '' ? (float)$_POST['termly_fee'] : null;
    $morning  = ($_POST['morning_departure'] ?? '') !== '' ? $_POST['morning_departure'] : null;
    $evening  = ($_POST['evening_departure'] ?? '') !== '' ? $_POST['evening_departure'] : null;

    if ($name === '' || $start === '' || $end === '') {
        flash('error', 'Route name, starting point and end point are required.');
    } elseif (($distance !== null && $distance < 0) || ($fee !== null && $fee < 0)) {
        flash('error', 'Distance and fee cannot be negative.');
    } else {
        try {
            db_run('INSERT INTO routes (route_name, start_point, end_point, distance_km, morning_departure, evening_departure, termly_fee)
                    VALUES (?, ?, ?, ?, ?, ?, ?)', [$name, $start, $end, $distance, $morning, $evening, $fee]);
            audit('CREATE', 'routes', (string)$pdo->lastInsertId(), $name);
            flash('success', 'Route "' . $name . '" added.');
        } catch (PDOException $ex) {
            flash('error', $ex->getCode() === '23000' ? 'A route with that name already exists.' : 'Could not save the route.');
        }
    }
    redirect('manage_routes.php');
}

// ---- search + paging ----
$q = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where = 'WHERE r.route_name LIKE ? OR r.start_point LIKE ? OR r.end_point LIKE ?';
    $params = [$like, $like, $like];
}
$pg = paginate((int)db_val("SELECT COUNT(*) FROM routes r $where", $params));
$routes = db_all("SELECT r.*,
        (SELECT COUNT(*) FROM route_stops s WHERE s.route_id = r.route_id) AS stops,
        (SELECT COUNT(*) FROM student_transport st WHERE st.route_id = r.route_id AND st.term_id = ?) AS learners
    FROM routes r $where ORDER BY r.route_name
    LIMIT {$pg['per']} OFFSET {$pg['offset']}", array_merge([$termId], $params));

$pageTitle = 'Routes';
$active    = 'routes';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Routes</h1><p class="sub">The bus routes the school runs, with their fees and departure times.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Add a route</h2>
  <form method="post" action="manage_routes.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Route name</label><input name="route_name" placeholder="e.g. Pece - Laroo Loop" required></div>
      <div class="field"><label>Starting point</label><input name="start_point" placeholder="Starting hub terminal" required></div>
      <div class="field"><label>End point</label><input name="end_point" placeholder="Terminal turning point" required></div>
      <div class="field"><label>Distance (km)</label><input type="number" step="0.01" min="0" name="distance_km"></div>
      <div class="field"><label>Fee per term (<?= e(CURRENCY) ?>)</label><input type="number" step="1" min="0" name="termly_fee"></div>
      <div class="field"><label>Morning departure</label><input type="time" name="morning_departure"></div>
      <div class="field"><label>Evening departure</label><input type="time" name="evening_departure"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save route</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2>All routes</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by route name, start or end point">
    <button class="btn btn-outline" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline" href="manage_routes.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$routes): ?>
    <p class="empty"><?= $q !== '' ? 'No routes match your search.' : 'No routes yet.' ?></p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Route</th><th>Path</th><th class="num">Distance</th><th class="num">Fee / term</th><th>Departs</th><th class="num">Stops</th><th class="num">Learners</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($routes as $r): ?>
      <tr>
        <td><strong><?= e($r['route_name']) ?></strong></td>
        <td><?= e($r['start_point']) ?> &rarr; <?= e($r['end_point']) ?></td>
        <td class="num"><?= $r['distance_km'] !== null ? e($r['distance_km']) . ' km' : '-' ?></td>
        <td class="num"><?= $r['termly_fee'] !== null ? e(number_format($r['termly_fee'])) : '-' ?></td>
        <td class="nowrap"><?= $r['morning_departure'] ? e(substr($r['morning_departure'], 0, 5)) : '-' ?> / <?= $r['evening_departure'] ? e(substr($r['evening_departure'], 0, 5)) : '-' ?></td>
        <td class="num"><?= (int)$r['stops'] ?></td>
        <td class="num"><?= (int)$r['learners'] ?></td>
        <?php if ($canEdit): ?><td><a class="link-strong" href="edit_route.php?id=<?= (int)$r['route_id'] ?>">Edit</a></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
