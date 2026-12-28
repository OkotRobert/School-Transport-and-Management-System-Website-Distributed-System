<?php
// edit_vehicle.php - update status, mileage and expiry dates.
require_once __DIR__ . '/inc/bootstrap.php';
require_edit('vehicles');

$id = (int)($_GET['id'] ?? $_POST['vehicle_id'] ?? 0);
$v  = db_one('SELECT * FROM vehicles WHERE vehicle_id = ?', [$id]);
if (!$v) {
    flash('error', 'That vehicle does not exist.');
    redirect('manage_vehicles.php');
}

$types   = ['Bus' => 'Heavy transport bus', 'Mini Bus' => 'Coaster mini bus', 'Van' => 'Van (e.g. HiAce)', 'Pickup' => 'Pickup', 'Other' => 'Other'];
$owners  = ['Owned' => 'School property (owned)', 'Hired' => 'Leased or contracted (hired)', 'Donated' => 'Donated'];
$statuses = ['Active', 'Under Repair', 'Grounded', 'Disposed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $reg       = strtoupper(trim($_POST['registration_no'] ?? ''));
    $model     = trim($_POST['make_model'] ?? '');
    $type      = $_POST['vehicle_type'] ?? '';
    $capacity  = (int)($_POST['seating_capacity'] ?? 0);
    $ownership = $_POST['ownership'] ?? '';
    $mileage   = ($_POST['current_mileage'] ?? '') !== '' ? (int)$_POST['current_mileage'] : 0;
    $status    = $_POST['status'] ?? '';
    $insurance = ($_POST['insurance_expiry'] ?? '') !== '' ? $_POST['insurance_expiry'] : null;
    $licence   = ($_POST['licence_expiry'] ?? '') !== '' ? $_POST['licence_expiry'] : null;

    if ($reg === '' || $model === '' || $capacity < 1 || $mileage < 0
        || !isset($types[$type]) || !isset($owners[$ownership]) || !in_array($status, $statuses, true)) {
        flash('error', 'Please check the form: registration, model, seats, type, ownership and status are required.');
    } else {
        try {
            db_run('UPDATE vehicles SET registration_no = ?, make_model = ?, vehicle_type = ?, seating_capacity = ?, ownership = ?,
                    current_mileage = ?, status = ?, insurance_expiry = ?, licence_expiry = ?, updated_at = NOW() WHERE vehicle_id = ?',
                   [$reg, $model, $type, $capacity, $ownership, $mileage, $status, $insurance, $licence, $id]);
            audit('UPDATE', 'vehicles', (string)$id, $reg);
            flash('success', 'Vehicle updated.');
            redirect('manage_vehicles.php');
        } catch (PDOException $ex) {
            flash('error', $ex->getCode() === '23000' ? 'Another vehicle already uses that registration number.' : 'Could not update the vehicle.');
        }
    }
    redirect('edit_vehicle.php?id=' . $id);
}

$pageTitle = 'Edit vehicle';
$active    = 'vehicles';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Edit vehicle</h1><p class="sub"><?= e($v['registration_no']) ?> &middot; <?= e($v['make_model']) ?></p></div>
<div class="card">
  <form method="post" action="edit_vehicle.php?id=<?= (int)$id ?>">
    <?= csrf_field() ?><input type="hidden" name="vehicle_id" value="<?= (int)$id ?>">
    <div class="form-grid">
      <div class="field"><label>Registration number</label><input name="registration_no" value="<?= e($v['registration_no']) ?>" required></div>
      <div class="field"><label>Make and model</label><input name="make_model" value="<?= e($v['make_model']) ?>" required></div>
      <div class="field"><label>Vehicle type</label><select name="vehicle_type"><?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>"<?= $v['vehicle_type'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Seating capacity</label><input type="number" name="seating_capacity" min="1" value="<?= (int)$v['seating_capacity'] ?>" required></div>
      <div class="field"><label>Ownership</label><select name="ownership"><?php foreach ($owners as $k => $l): ?><option value="<?= e($k) ?>"<?= $v['ownership'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Current mileage (km)</label><input type="number" name="current_mileage" min="0" value="<?= e($v['current_mileage']) ?>"></div>
      <div class="field"><label>Status</label><select name="status"><?php foreach ($statuses as $s): ?><option<?= $v['status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Insurance expiry</label><input type="date" name="insurance_expiry" value="<?= e($v['insurance_expiry']) ?>"></div>
      <div class="field"><label>Road licence expiry</label><input type="date" name="licence_expiry" value="<?= e($v['licence_expiry']) ?>"></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Save changes</button>
      <a class="btn btn-outline" href="manage_vehicles.php">Cancel</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
