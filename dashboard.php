<?php
// dashboard.php
require_once __DIR__ . '/inc/bootstrap.php';
require_view('dashboard');

$u      = current_user();
$term   = current_term();
$termId = (int)($term['term_id'] ?? 0);

// ---- headline numbers ----
$stats = [
    'vehicles' => (int)db_val("SELECT COUNT(*) FROM vehicles WHERE status = 'Active'"),
    'drivers'  => (int)db_val('SELECT COUNT(*) FROM drivers WHERE is_active = 1'),
    'routes'   => (int)db_val('SELECT COUNT(*) FROM routes'),
    'learners' => (int)db_val('SELECT COUNT(*) FROM student_transport WHERE term_id = ?', [$termId]),
];

$showFees = can_view('payments');
$billed = $collected = 0.0;
if ($showFees) {
    $billed    = (float)db_val('SELECT COALESCE(SUM(fee_amount), 0) FROM student_transport WHERE term_id = ?', [$termId]);
    $collected = (float)db_val('SELECT COALESCE(SUM(p.amount_paid), 0) FROM fee_payments p
                                JOIN student_transport st ON st.transport_id = p.transport_id
                                WHERE st.term_id = ?', [$termId]);
}
$outstanding = max(0, $billed - $collected);
$rate = $billed > 0 ? min(100, round($collected / $billed * 100)) : 0;

// ---- expiring or expired documents (next 30 days) ----
$expiring = db_all("
    SELECT 'Vehicle' AS kind, registration_no AS name, 'Insurance' AS item, insurance_expiry AS expiry,
           DATEDIFF(insurance_expiry, CURDATE()) AS days_left
      FROM vehicles
     WHERE status <> 'Disposed' AND insurance_expiry IS NOT NULL
       AND insurance_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL
    SELECT 'Vehicle', registration_no, 'Road licence', licence_expiry, DATEDIFF(licence_expiry, CURDATE())
      FROM vehicles
     WHERE status <> 'Disposed' AND licence_expiry IS NOT NULL
       AND licence_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    UNION ALL
    SELECT 'Driver', COALESCE(CONCAT(s.first_name, ' ', s.last_name), d.licence_no), 'Driving permit', d.licence_expiry,
           DATEDIFF(d.licence_expiry, CURDATE())
      FROM drivers d LEFT JOIN staff s ON s.staff_id = d.staff_id
     WHERE d.is_active = 1 AND d.licence_expiry IS NOT NULL
       AND d.licence_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY expiry ASC");

// ---- routes that are full or nearly full this term ----
$crowded = $termId ? db_all("
    SELECT r.route_name, cap.total_seats, COALESCE(l.learners, 0) AS learners
      FROM (SELECT va.route_id, va.term_id, SUM(v.seating_capacity) AS total_seats
              FROM vehicle_assignments va JOIN vehicles v ON v.vehicle_id = va.vehicle_id
             WHERE va.is_active = 1 GROUP BY va.route_id, va.term_id) cap
      JOIN routes r ON r.route_id = cap.route_id
      LEFT JOIN (SELECT route_id, term_id, COUNT(*) AS learners FROM student_transport GROUP BY route_id, term_id) l
             ON l.route_id = cap.route_id AND l.term_id = cap.term_id
     WHERE cap.term_id = ? AND COALESCE(l.learners, 0) >= cap.total_seats * 0.9
     ORDER BY learners DESC", [$termId]) : [];

// ---- today's trips and safety check ----
$showOps = can_view('trips');
$trips = $notAlighted = [];
if ($showOps) {
    $trips = db_all("
        SELECT t.trip_id, t.trip_type, t.departure_time, t.arrival_time, t.learners_carried,
               v.registration_no, r.route_name,
               COALESCE(CONCAT(s.first_name, ' ', s.last_name), d.licence_no) AS driver_name,
               (SELECT COUNT(*) FROM boarding_records b WHERE b.trip_id = t.trip_id AND b.boarded = 1) AS boarded
          FROM trip_logs t
          JOIN vehicle_assignments va ON va.assignment_id = t.assignment_id
          JOIN vehicles v ON v.vehicle_id = va.vehicle_id
          JOIN routes r   ON r.route_id   = va.route_id
          JOIN drivers d  ON d.driver_id  = va.driver_id
          LEFT JOIN staff s ON s.staff_id = d.staff_id
         WHERE t.trip_date = CURDATE()
         ORDER BY t.departure_time, t.trip_id");

    $notAlighted = db_all("
        SELECT st.first_name, st.last_name, st.admission_no, r.route_name, t.trip_type, t.trip_id
          FROM boarding_records b
          JOIN trip_logs t ON t.trip_id = b.trip_id
          JOIN vehicle_assignments va ON va.assignment_id = t.assignment_id
          JOIN routes r ON r.route_id = va.route_id
          JOIN students st ON st.student_id = b.student_id
         WHERE t.trip_date = CURDATE() AND t.arrival_time IS NOT NULL AND b.boarded = 1 AND b.alighted = 0
         ORDER BY r.route_name, st.last_name LIMIT 20");
}

function days_badge(int $days): string
{
    if ($days < 0)  return '<span class="badge badge-red">Expired ' . abs($days) . ' day(s) ago</span>';
    if ($days == 0) return '<span class="badge badge-red">Expires today</span>';
    if ($days <= 7) return '<span class="badge badge-amber">' . $days . ' day(s) left</span>';
    return '<span class="badge badge-grey">' . $days . ' days left</span>';
}

$pageTitle = 'Dashboard';
$active    = 'dashboard';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head">
  <h1>Welcome, <?= e($u['full_name']) ?></h1>
  <p class="sub"><?= e(date('l, j F Y')) ?> &middot;
    <?= $term ? e($term['term_name'] . ', ' . $term['academic_year']) : '<strong>No term set up yet</strong>' ?></p>
</div>

<?php if (!$term): ?>
  <div class="alert alert-error">No term exists yet, so learner and fee figures show zero.
    <?php if (can_view('terms')): ?><a href="terms.php">Add a term</a>.<?php endif; ?></div>
<?php endif; ?>

<section class="stats">
  <div class="stat"><span class="stat-num"><?= $stats['vehicles'] ?></span><span class="stat-label">Active vehicles</span></div>
  <div class="stat"><span class="stat-num"><?= $stats['drivers'] ?></span><span class="stat-label">Active drivers and attendants</span></div>
  <div class="stat"><span class="stat-num"><?= $stats['routes'] ?></span><span class="stat-label">Routes</span></div>
  <div class="stat"><span class="stat-num"><?= $stats['learners'] ?></span><span class="stat-label">Learners registered this term</span></div>
  <?php if ($showFees): ?>
  <div class="stat warn"><span class="stat-num"><?= e(number_format($outstanding)) ?></span>
    <span class="stat-label">Fees outstanding (<?= e(CURRENCY) ?>)</span></div>
  <?php endif; ?>
</section>

<?php if ($showFees && $billed > 0): ?>
<div class="card">
  <div class="card-head"><h2 style="margin:0">Fee collection this term</h2>
    <span class="muted"><?= e(money($collected)) ?> of <?= e(money($billed)) ?> collected (<?= $rate ?>%)</span></div>
  <div class="progress" role="progressbar" aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $rate ?>%"></span></div>
</div>
<?php endif; ?>

<div class="grid-2">
  <section class="card">
    <h2>Expiring or expired documents</h2>
    <p class="muted small">Insurance, road licences and driving permits due within 30 days.</p>
    <?php if (!$expiring): ?>
      <p class="empty">All documents are up to date.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Type</th><th>Name</th><th>Document</th><th>Expiry</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($expiring as $row): ?>
        <tr>
          <td><?= e($row['kind']) ?></td><td><?= e($row['name']) ?></td><td><?= e($row['item']) ?></td>
          <td class="nowrap"><?= e(date('d M Y', strtotime($row['expiry']))) ?></td>
          <td><?= days_badge((int)$row['days_left']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Routes near or over capacity</h2>
    <p class="muted small">Registered learners compared with assigned seats (90% or more).</p>
    <?php if (!$crowded): ?>
      <p class="empty">No route is close to its seat limit.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Route</th><th class="num">Learners</th><th class="num">Seats</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($crowded as $row): $over = $row['learners'] > $row['total_seats']; ?>
        <tr>
          <td><?= e($row['route_name']) ?></td>
          <td class="num"><?= (int)$row['learners'] ?></td>
          <td class="num"><?= (int)$row['total_seats'] ?></td>
          <td><span class="badge <?= $over ? 'badge-red' : 'badge-amber' ?>"><?= $over ? 'Over capacity' : 'Nearly full' ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<?php if ($showOps): ?>
<section class="card">
  <h2>Today's trips</h2>
  <?php if (!$trips): ?>
    <p class="empty">No trips have been logged today.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Trip</th><th>Route</th><th>Vehicle</th><th>Driver</th><th>Departed</th><th>Arrived</th><th class="num">Boarded</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($trips as $t): ?>
      <tr>
        <td><?= e($t['trip_type']) ?></td>
        <td><?= e($t['route_name']) ?></td>
        <td><?= e($t['registration_no']) ?></td>
        <td><?= e($t['driver_name']) ?></td>
        <td><?= $t['departure_time'] ? e(substr($t['departure_time'], 0, 5)) : '-' ?></td>
        <td><?= $t['arrival_time'] ? e(substr($t['arrival_time'], 0, 5)) : '<span class="badge badge-amber">On the road</span>' ?></td>
        <td class="num"><?= (int)$t['boarded'] ?></td>
        <td><a class="link-strong" href="trip_logs.php?trip=<?= (int)$t['trip_id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="card <?= $notAlighted ? 'card-danger' : '' ?>">
  <h2>Safety check: not marked as dropped off</h2>
  <p class="muted small">Learners who boarded a completed trip today but have no drop-off record.</p>
  <?php if (!$notAlighted): ?>
    <p class="empty">No open boarding records on completed trips.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Learner</th><th>Admission no.</th><th>Route</th><th>Trip</th></tr></thead>
    <tbody>
    <?php foreach ($notAlighted as $n): ?>
      <tr>
        <td><?= e($n['first_name'] . ' ' . $n['last_name']) ?></td><td><?= e($n['admission_no']) ?></td>
        <td><?= e($n['route_name']) ?></td>
        <td><a class="link-strong" href="trip_logs.php?trip=<?= (int)$n['trip_id'] ?>"><?= e($n['trip_type']) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
