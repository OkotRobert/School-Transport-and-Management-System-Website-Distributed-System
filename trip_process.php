<?php
// trip_process.php - handles trip actions (POST only). The page you see is trip_logs.php.
require_once __DIR__ . '/inc/bootstrap.php';
require_edit('trips');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('trip_logs.php');
}
csrf_check();
$action = $_POST['action'] ?? '';

// ---------- start a trip: build the boarding checklist from the route roster ----------
if ($action === 'start_trip') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $tripDate     = $_POST['trip_date'] ?? '';
    $tripType     = $_POST['trip_type'] ?? '';
    $departure    = ($_POST['departure_time'] ?? '') !== '' ? $_POST['departure_time'] : null;
    $startMileage = ($_POST['start_mileage'] ?? '') !== '' ? (int)$_POST['start_mileage'] : null;

    $a = db_one('SELECT a.*, v.seating_capacity FROM vehicle_assignments a JOIN vehicles v ON v.vehicle_id = a.vehicle_id
                 WHERE a.assignment_id = ? AND a.is_active = 1', [$assignmentId]);

    if (!$a || !in_array($tripType, ['Morning', 'Evening', 'Special'], true) || $tripDate === '') {
        flash('error', 'Choose an active assignment, a date and a trip type.');
    } elseif ($startMileage !== null && $startMileage < 0) {
        flash('error', 'Mileage cannot be negative.');
    } elseif (db_val('SELECT 1 FROM trip_logs WHERE assignment_id = ? AND trip_date = ? AND trip_type = ?', [$assignmentId, $tripDate, $tripType])) {
        flash('error', 'That trip has already been started for this date.');
    } else {
        try {
            $pdo->beginTransaction();
            db_run('INSERT INTO trip_logs (assignment_id, trip_date, trip_type, departure_time, start_mileage) VALUES (?, ?, ?, ?, ?)',
                   [$assignmentId, $tripDate, $tripType, $departure, $startMileage]);
            $tripId = (int)$pdo->lastInsertId();

            $roster = db_all('SELECT student_id, pickup_stop_id, dropoff_stop_id FROM student_transport WHERE route_id = ? AND term_id = ?',
                             [$a['route_id'], $a['term_id']]);
            $ins = $pdo->prepare('INSERT INTO boarding_records (trip_id, student_id, stop_id, boarded, alighted) VALUES (?, ?, ?, 0, 0)');
            foreach ($roster as $row) {
                $stop = ($tripType === 'Evening') ? ($row['dropoff_stop_id'] ?: $row['pickup_stop_id']) : $row['pickup_stop_id'];
                $ins->execute([$tripId, $row['student_id'], $stop]);
            }
            $pdo->commit();
            audit('CREATE', 'trip_logs', (string)$tripId, $tripType . ' trip, ' . count($roster) . ' learners');

            $note = '';
            if (count($roster) > (int)$a['seating_capacity']) {
                $note = ' Warning: ' . count($roster) . ' learners are registered but this vehicle has ' . (int)$a['seating_capacity'] . ' seats.';
            }
            flash($note ? 'info' : 'success', 'Trip started with ' . count($roster) . ' learners on the checklist.' . $note);
            redirect('trip_logs.php?trip=' . $tripId);
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Could not start the trip. Please try again.');
        }
    }
    redirect('trip_logs.php');
}

// ---------- tick a learner as boarded / dropped off ----------
if ($action === 'toggle_board' || $action === 'toggle_alight') {
    $recordId = (int)($_POST['record_id'] ?? 0);
    $rec = db_one('SELECT b.*, t.arrival_time FROM boarding_records b JOIN trip_logs t ON t.trip_id = b.trip_id WHERE b.boarding_id = ?', [$recordId]);
    if (!$rec) {
        flash('error', 'Record not found.');
        redirect('trip_logs.php');
    }
    $tripId = (int)$rec['trip_id'];
    if ($rec['arrival_time'] !== null) {
        flash('error', 'This trip is already completed and can no longer be changed.');
    } elseif ($action === 'toggle_board') {
        if ($rec['boarded']) {
            db_run('UPDATE boarding_records SET boarded = 0, alighted = 0, board_time = NULL WHERE boarding_id = ?', [$recordId]);
        } else {
            db_run('UPDATE boarding_records SET boarded = 1, board_time = ? WHERE boarding_id = ?', [date('H:i:s'), $recordId]);
        }
    } else {
        if (!$rec['boarded']) {
            flash('error', 'A learner must be marked as boarded before being dropped off.');
        } else {
            db_run('UPDATE boarding_records SET alighted = 1 - alighted WHERE boarding_id = ?', [$recordId]);
        }
    }
    redirect('trip_logs.php?trip=' . $tripId);
}

// ---------- complete a trip ----------
if ($action === 'end_trip') {
    $tripId     = (int)($_POST['trip_id'] ?? 0);
    $arrival    = ($_POST['arrival_time'] ?? '') !== '' ? $_POST['arrival_time'] : date('H:i');
    $endMileage = ($_POST['end_mileage'] ?? '') !== '' ? (int)$_POST['end_mileage'] : null;

    $trip = db_one('SELECT * FROM trip_logs WHERE trip_id = ?', [$tripId]);
    if (!$trip) {
        flash('error', 'Trip not found.');
        redirect('trip_logs.php');
    }
    $open = (int)db_val('SELECT COUNT(*) FROM boarding_records WHERE trip_id = ? AND boarded = 1 AND alighted = 0', [$tripId]);

    if ($trip['arrival_time'] !== null) {
        flash('error', 'This trip is already completed.');
    } elseif ($open > 0) {
        flash('error', $open . ' learner(s) boarded but are not yet marked as dropped off. Mark them before completing the trip.');
    } elseif ($endMileage !== null && $trip['start_mileage'] !== null && $endMileage < (int)$trip['start_mileage']) {
        flash('error', 'The closing mileage cannot be less than the starting mileage (' . (int)$trip['start_mileage'] . ').');
    } else {
        $carried = (int)db_val('SELECT COUNT(*) FROM boarding_records WHERE trip_id = ? AND boarded = 1', [$tripId]);
        db_run('UPDATE trip_logs SET arrival_time = ?, end_mileage = ?, learners_carried = ?, updated_at = NOW() WHERE trip_id = ?',
               [$arrival, $endMileage, $carried, $tripId]);
        if ($endMileage !== null) {
            db_run('UPDATE vehicles v JOIN vehicle_assignments a ON a.vehicle_id = v.vehicle_id
                    SET v.current_mileage = GREATEST(COALESCE(v.current_mileage, 0), ?) WHERE a.assignment_id = ?',
                   [$endMileage, $trip['assignment_id']]);
        }
        audit('UPDATE', 'trip_logs', (string)$tripId, 'Trip completed, ' . $carried . ' learners carried');
        flash('success', 'Trip completed. ' . $carried . ' learner(s) carried.');
    }
    redirect('trip_logs.php?trip=' . $tripId);
}

redirect('trip_logs.php');
