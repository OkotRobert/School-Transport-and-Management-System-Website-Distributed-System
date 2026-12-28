<?php
// edit_route.php
require_once __DIR__ . '/inc/bootstrap.php';
require_edit('routes');

$id = (int)($_GET['id'] ?? $_POST['route_id'] ?? 0);
$route = db_one('SELECT * FROM routes WHERE route_id = ?', [$id]);
if (!$route) {
    flash('error', 'That route does not exist.');
    redirect('manage_routes.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            db_run('UPDATE routes SET route_name = ?, start_point = ?, end_point = ?, distance_km = ?,
                    morning_departure = ?, evening_departure = ?, termly_fee = ?, updated_at = NOW() WHERE route_id = ?',
                   [$name, $start, $end, $distance, $morning, $evening, $fee, $id]);
            audit('UPDATE', 'routes', (string)$id, $name);
            flash('success', 'Route updated.');
            redirect('manage_routes.php');
        } catch (PDOException $ex) {
            flash('error', $ex->getCode() === '23000' ? 'Another route already uses that name.' : 'Could not update the route.');
        }
    }
    redirect('edit_route.php?id=' . $id);
}

$pageTitle = 'Edit route';
$active    = 'routes';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Edit route</h1><p class="sub"><?= e($route['route_name']) ?></p></div>
<div class="card">
  <form method="post" action="edit_route.php?id=<?= (int)$id ?>">
    <?= csrf_field() ?><input type="hidden" name="route_id" value="<?= (int)$id ?>">
    <div class="form-grid">
      <div class="field"><label>Route name</label><input name="route_name" value="<?= e($route['route_name']) ?>" required></div>
      <div class="field"><label>Starting point</label><input name="start_point" value="<?= e($route['start_point']) ?>" required></div>
      <div class="field"><label>End point</label><input name="end_point" value="<?= e($route['end_point']) ?>" required></div>
      <div class="field"><label>Distance (km)</label><input type="number" step="0.01" min="0" name="distance_km" value="<?= e($route['distance_km']) ?>"></div>
      <div class="field"><label>Fee per term (<?= e(CURRENCY) ?>)</label><input type="number" step="1" min="0" name="termly_fee" value="<?= e($route['termly_fee']) ?>"></div>
      <div class="field"><label>Morning departure</label><input type="time" name="morning_departure" value="<?= e($route['morning_departure'] ? substr($route['morning_departure'], 0, 5) : '') ?>"></div>
      <div class="field"><label>Evening departure</label><input type="time" name="evening_departure" value="<?= e($route['evening_departure'] ? substr($route['evening_departure'], 0, 5) : '') ?>"></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Save changes</button>
      <a class="btn btn-outline" href="manage_routes.php">Cancel</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
