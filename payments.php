<?php
// payments.php - record transport fee payments and see who owes what this term.
require_once __DIR__ . '/inc/bootstrap.php';
require_view('payments');
$canEdit = can_edit('payments');
$term    = current_term();
$termId  = (int)($term['term_id'] ?? 0);
$methods = ['Cash', 'Mobile Money', 'Bank Deposit', 'Cheque'];
$paidExpr = '(SELECT COALESCE(SUM(p.amount_paid), 0) FROM fee_payments p WHERE p.transport_id = st.transport_id)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('payments');
    csrf_check();

    $tid    = (int)($_POST['transport_id'] ?? 0);
    $amount = (float)($_POST['amount_paid'] ?? 0);
    $date   = $_POST['payment_date'] ?? '';
    $method = $_POST['method'] ?? '';
    $ref    = trim($_POST['reference_no'] ?? '');
    $notes  = trim($_POST['notes'] ?? '');

    $reg = db_one("SELECT st.transport_id, st.fee_amount, $paidExpr AS paid, s.first_name, s.last_name
                     FROM student_transport st JOIN students s ON s.student_id = st.student_id
                    WHERE st.transport_id = ?", [$tid]);
    $d = DateTime::createFromFormat('Y-m-d', $date);

    if (!$reg) {
        flash('error', 'Choose a learner.');
    } elseif ($amount <= 0) {
        flash('error', 'Enter an amount greater than zero.');
    } elseif (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
        flash('error', 'Enter a valid payment date that is not in the future.');
    } elseif (!in_array($method, $methods, true)) {
        flash('error', 'Choose a payment method.');
    } else {
        $balance = (float)$reg['fee_amount'] - (float)$reg['paid'];
        if ($amount > $balance + 0.001) {
            flash('error', 'That is more than the balance. ' . $reg['first_name'] . ' ' . $reg['last_name'] . ' owes ' . money($balance) . '.');
        } else {
            try {
                db_run('INSERT INTO fee_payments (transport_id, amount_paid, payment_date, method, reference_no, notes, received_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                       [$tid, $amount, $date, $method, $ref !== '' ? $ref : null, $notes !== '' ? $notes : null, $_SESSION['user_id']]);
                $newPaid = (float)$reg['paid'] + $amount;
                db_run('UPDATE student_transport SET fee_paid = ?, updated_at = NOW() WHERE transport_id = ?',
                       [($newPaid >= (float)$reg['fee_amount'] - 0.001) ? 1 : 0, $tid]);
                audit('CREATE', 'fee_payments', (string)$pdo->lastInsertId(), money($amount) . ' from ' . $reg['first_name'] . ' ' . $reg['last_name']);
                flash('success', 'Payment of ' . money($amount) . ' recorded for ' . $reg['first_name'] . ' ' . $reg['last_name'] . '. Balance now ' . money(max(0, $balance - $amount)) . '.');
            } catch (PDOException $ex) {
                flash('error', 'Could not save the payment. If this keeps happening, check that the fee_payments table exists.');
            }
        }
    }
    redirect('payments.php');
}

// ---- term summary ----
$billed = $collected = 0.0;
$payError = false;
try {
    $billed    = (float)db_val('SELECT COALESCE(SUM(fee_amount), 0) FROM student_transport WHERE term_id = ?', [$termId]);
    $collected = (float)db_val('SELECT COALESCE(SUM(p.amount_paid), 0) FROM fee_payments p JOIN student_transport st ON st.transport_id = p.transport_id WHERE st.term_id = ?', [$termId]);
} catch (PDOException $ex) {
    $payError = true;
}
$outstanding = max(0, $billed - $collected);
$rate = $billed > 0 ? min(100, round($collected / $billed * 100)) : 0;

// ---- learners with a balance (for the payment form) ----
$owing = [];
$prefill = (int)($_GET['pay'] ?? 0);
if (!$payError && $canEdit) {
    $owing = db_all("SELECT st.transport_id, s.first_name, s.last_name, s.admission_no, st.fee_amount, $paidExpr AS paid
                       FROM student_transport st JOIN students s ON s.student_id = st.student_id
                      WHERE st.term_id = ? AND st.fee_amount > $paidExpr ORDER BY s.last_name, s.first_name", [$termId]);
}

// ---- fee ledger: search + filter + paging ----
$q   = trim($_GET['q'] ?? '');
$st_ = $_GET['status'] ?? '';
$conds  = ['st.term_id = ?'];
$params = [$termId];
if ($q !== '') {
    $like = '%' . $q . '%';
    $conds[] = "(s.admission_no LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR r.route_name LIKE ?)";
    array_push($params, $like, $like, $like);
}
if ($st_ === 'unpaid')  $conds[] = "$paidExpr <= 0 AND st.fee_amount > 0";
if ($st_ === 'partial') $conds[] = "$paidExpr > 0 AND $paidExpr < st.fee_amount";
if ($st_ === 'paid')    $conds[] = "st.fee_amount > 0 AND $paidExpr >= st.fee_amount";
$where = 'WHERE ' . implode(' AND ', $conds);
$from  = 'FROM student_transport st JOIN students s ON s.student_id = st.student_id JOIN routes r ON r.route_id = st.route_id';

$ledger = [];
$pg = paginate(0);
if (!$payError) {
    $pg = paginate((int)db_val("SELECT COUNT(*) $from $where", $params));
    $ledger = db_all("SELECT st.transport_id, s.admission_no, s.first_name, s.last_name, r.route_name, st.fee_amount, st.guardian_phone, $paidExpr AS paid
                      $from $where ORDER BY s.last_name, s.first_name
                      LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
}

$recent = $payError ? [] : db_all("SELECT p.payment_date, p.amount_paid, p.method, p.reference_no, s.first_name, s.last_name, u.full_name AS received_by
                       FROM fee_payments p
                       JOIN student_transport st ON st.transport_id = p.transport_id
                       JOIN students s ON s.student_id = st.student_id
                       LEFT JOIN users u ON u.user_id = p.received_by
                      ORDER BY p.payment_id DESC LIMIT 8");

$pageTitle = 'Fee payments';
$active    = 'payments';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Fee payments</h1>
  <p class="sub"><?= $term ? e($term['term_name'] . ', ' . $term['academic_year']) : 'No term set up yet' ?> &middot; transport fees billed, collected and outstanding.</p></div>

<?php if ($payError): ?>
  <div class="alert alert-error">The fee_payments table could not be created automatically. Check that your MySQL user may create tables, then reload this page.</div>
<?php endif; ?>

<section class="stats">
  <div class="stat"><span class="stat-num"><?= e(number_format($billed)) ?></span><span class="stat-label">Billed this term (<?= e(CURRENCY) ?>)</span></div>
  <div class="stat"><span class="stat-num"><?= e(number_format($collected)) ?></span><span class="stat-label">Collected (<?= e(CURRENCY) ?>)</span></div>
  <div class="stat warn"><span class="stat-num"><?= e(number_format($outstanding)) ?></span><span class="stat-label">Outstanding (<?= e(CURRENCY) ?>)</span></div>
  <div class="stat"><span class="stat-num"><?= $rate ?>%</span><span class="stat-label">Collection rate
    <span class="progress"><span style="width:<?= $rate ?>%"></span></span></span></div>
</section>

<?php if ($canEdit && !$payError): ?>
<div class="card" id="form">
  <h2>Record a payment</h2>
  <?php if (!$owing): ?>
    <p class="empty">No learner has an outstanding balance this term.</p>
  <?php else: ?>
  <form method="post" action="payments.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Learner</label>
        <select name="transport_id" id="transport_id" required><option value="">-- Choose learner --</option>
          <?php foreach ($owing as $o): $bal = (float)$o['fee_amount'] - (float)$o['paid']; ?>
            <option value="<?= (int)$o['transport_id'] ?>" data-balance="<?= e($bal) ?>"<?= $prefill === (int)$o['transport_id'] ? ' selected' : '' ?>>
              <?= e($o['first_name'] . ' ' . $o['last_name'] . ' (' . $o['admission_no'] . ') - owes ' . number_format($bal)) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="field"><label>Amount (<?= e(CURRENCY) ?>)</label><input type="number" name="amount_paid" id="amount_paid" min="1" step="1" required>
        <div class="hint" id="balHint">Cannot be more than the balance.</div></div>
      <div class="field"><label>Payment date</label><input type="date" name="payment_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label>Method</label><select name="method"><?php foreach ($methods as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Reference / receipt no.</label><input name="reference_no" maxlength="60"></div>
      <div class="field"><label>Notes</label><input name="notes" maxlength="200"></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Save payment</button>
      <button class="btn btn-outline" type="button" id="payFull">Pay full balance</button>
    </div>
  </form>
  <script>
    (function () {
      var sel = document.getElementById('transport_id'), amt = document.getElementById('amount_paid'), hint = document.getElementById('balHint');
      function bal() { var o = sel.options[sel.selectedIndex]; return o && o.dataset.balance ? parseFloat(o.dataset.balance) : 0; }
      function refresh() { var b = bal(); amt.max = b > 0 ? b : ''; hint.textContent = b > 0 ? 'Balance: ' + Math.round(b).toLocaleString() : 'Cannot be more than the balance.'; }
      sel.addEventListener('change', refresh);
      document.getElementById('payFull').addEventListener('click', function () { if (bal() > 0) amt.value = Math.round(bal()); });
      refresh();
    })();
  </script>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <h2>Fee ledger</h2>
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search learner, admission no. or route">
    <select name="status"><option value="">All statuses</option>
      <option value="unpaid"<?= $st_ === 'unpaid' ? ' selected' : '' ?>>Unpaid</option>
      <option value="partial"<?= $st_ === 'partial' ? ' selected' : '' ?>>Part paid</option>
      <option value="paid"<?= $st_ === 'paid' ? ' selected' : '' ?>>Fully paid</option>
    </select>
    <button class="btn btn-outline" type="submit">Filter</button>
    <?php if ($q !== '' || $st_ !== ''): ?><a class="btn btn-outline" href="payments.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$ledger): ?><p class="empty">No records found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Adm. no.</th><th>Learner</th><th>Route</th><th>Guardian</th><th class="num">Fee</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($ledger as $l):
        $fee = (float)$l['fee_amount']; $paid = (float)$l['paid']; $bal = max(0, $fee - $paid);
        if ($fee <= 0)         { $badge = '<span class="badge badge-grey">No fee</span>'; }
        elseif ($paid >= $fee) { $badge = '<span class="badge badge-green">Paid</span>'; }
        elseif ($paid > 0)     { $badge = '<span class="badge badge-amber">Part paid</span>'; }
        else                   { $badge = '<span class="badge badge-red">Unpaid</span>'; } ?>
      <tr>
        <td><strong><?= e($l['admission_no']) ?></strong></td>
        <td><?= e($l['first_name'] . ' ' . $l['last_name']) ?></td>
        <td><?= e($l['route_name']) ?></td>
        <td class="nowrap"><?= e($l['guardian_phone'] ?: '-') ?></td>
        <td class="num"><?= e(number_format($fee)) ?></td>
        <td class="num"><?= e(number_format($paid)) ?></td>
        <td class="num"><?= e(number_format($bal)) ?></td>
        <td><?= $badge ?></td>
        <?php if ($canEdit): ?><td><?php if ($bal > 0): ?><a class="link-strong" href="payments.php?pay=<?= (int)$l['transport_id'] ?>#form">Record payment</a><?php endif; ?></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager($pg) ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Recent payments</h2>
  <?php if (!$recent): ?><p class="empty">No payments recorded yet.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Learner</th><th class="num">Amount</th><th>Method</th><th>Reference</th><th>Received by</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $p): ?>
      <tr>
        <td class="nowrap"><?= e(date('d M Y', strtotime($p['payment_date']))) ?></td>
        <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
        <td class="num"><?= e(number_format($p['amount_paid'])) ?></td>
        <td><?= e($p['method']) ?></td>
        <td><?= e($p['reference_no'] ?: '-') ?></td>
        <td><?= e($p['received_by'] ?: '-') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
