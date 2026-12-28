<?php
// manage_vehicles.php
require_once __DIR__ . '/inc/bootstrap.php';
require_view('vehicles');
$canEdit = can_edit('vehicles');

const VEHICLE_TYPES = ['Bus' => 'Heavy transport bus', 'Mini Bus' => 'Coaster mini bus', 'Van' => 'Van (e.g. HiAce)', 'Pickup' => 'Pickup', 'Other' => 'Other'];
const OWNERSHIP     = ['Owned' => 'School property (owned)', 'Hired' => 'Leased or contracted (hired)', 'Donated' => 'Donated'];
const VEH_STATUS    = ['Active' => 'Active / on road', 'Under Repair' => 'Under repair or service', 'Grounded' => 'Grounded / out of service', 'Disposed' => 'Disposed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('vehicles');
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

    if ($reg === '' || $model === '' || $capacity < 1) {
        flash('error', 'Registration number, make and model and a seating capacity of 1 or more are required.');
    } elseif (!isset(VEHICLE_TYPES[$type]) || !isset(OWNERSHIP[$ownership]) || !isset(VEH_STATUS[$status])) {
        flash('error', 'Choose a valid type, ownership and status.');
    } elseif ($mileage < 0) {
        flash('error', 'Mileage cannot be negative.');
    } else {
        try {
            db_run('INSERT INTO vehicles (registration_no, make_model, vehicle_type, seating_capacity, ownership, current_mileage, status, insurance_expiry, licence_expiry)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$reg, $model, $type, $capacity, $ownership, $mileage, $status, $insurance, $licence]);
            audit('CREATE', 'vehicles', (string)$pdo->lastInsertId(), $reg);
            flash('success', 'Vehicle ' . $reg . ' registered.');
        } catch (PDOException $ex) {
            flash('error', $ex->getCode() === '23000' ? 'A vehicle with that registration number already exists.' : 'Could not save the vehicle.');
        }
    }
    redirect('manage_vehicles.php');
}

// ---- search + filter + paging ----
$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$conds = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $conds[] = '(registration_no LIKE ? OR make_model LIKE ?)';
    array_push($params, $like, $like);
}
if (isset(VEH_STATUS[$status])) {
    $conds[] = 'status = ?';
    $params[] = $status;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$pg = paginate((int)db_val("SELECT COUNT(*) FROM vehicles $where", $params));
$fleet = db_all("SELECT * FROM vehicles $where ORDER BY registration_no LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

function expiry_cell(?string $date): string
{
    if (!$date) return '<span class="muted">Not set</span>';
    $days = (int)floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    $cls = $days < 0 ? 'badge-red' : ($days <= 30 ? 'badge-amber' : 'badge-green');
    return '<span class="badge ' . $cls . '">' . e(date('d M Y', strtotime($date))) . '</span>';
}
function status_badge(string $s): string
{
    $cls = ['Active' => 'badge-green', 'Under Repair' => 'badge-amber', 'Grounded' => 'badge-red', 'Disposed' => 'badge-grey'][$s] ?? 'badge-grey';
    return '<span class="badge ' . $cls . '">' . e($s) . '</span>';
}

$pageTitle = 'Vehicles';
$active    = 'vehicles';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Vehicles</h1><p class="sub">The school's fleet, with insurance and licence expiry dates.</p></div>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Add a vehicle</h2>
  <form method="post" action="manage_vehicles.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Registration number</label><input name="registration_no" placeholder="e.g. UBA 123X" required></div>
      <div class="field"><label>Make and model</label><input name="make_model" placeholder="e.g. Toyota Coaster" required></div>
      <div class="field"><label>Vehicle type</label><select name="vehicle_type" required><?php foreach (VEHICLE_TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Seating capacity</label><input type="number" name="seating_capacity" min="1" placeholder="e.g. 30" required></div>
      <div class="field"><label>Ownership</label><select name="ownership" required><?php foreach (OWNERSHIP as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Current mileage (km)</label><input type="number" name="current_mileage" min="0"></div>
      <div class="field"><label>Status</label><select name="status" required><?php foreach (VEH_STATUS as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Insurance expiry</label><input type="date" name="insurance_expiry"></div>
      <div class="field"><label>Road licence expiry</label><input type="date" name="licence_expiry"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save vehicle</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h2>Fleet register</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search registration or make and model">
    <select name="status"><option value="">All statuses</option>
      <?php foreach (VEH_STATUS as $k => $v): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-outline" href="manage_vehicles.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$fleet): ?><p class="empty">No vehicles found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Registration</th><th>Make and model</th><th>Type</th><th class="num">Seats</th><th class="num">Mileage</th><th>Insurance</th><th>Road licence</th><th>Status</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($fleet as $v): ?>
      <tr>
        <td><strong><?= e($v['registration_no']) ?></strong></td>
        <td><?= e($v['make_model']) ?></td>
        <td><?= e($v['vehicle_type']) ?></td>
        <td class="num"><?= (int)$v['seating_capacity'] ?></td>
        <td class="num"><?= e(number_format((int)$v['current_mileage'])) ?> km</td>
        <td><?= expiry_cell($v['insurance_expiry']) ?></td>
        <td><?= expiry_cell($v['licence_expiry']) ?></td>
        <td><?= status_badge($v['status']) ?></td>
        <?php if ($canEdit): ?><td><a class="link-strong" href="edit_vehicle.php?id=<?= (int)$v['vehicle_id'] ?>">Edit</a></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
