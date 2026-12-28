<?php
// inc/header.php - sidebar, top bar and flash messages.
// Pages set $pageTitle and $active (the module key) before including this file.
$u = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$active    = $active ?? '';

$initials = '';
if ($u) {
    foreach (preg_split('/\s+/', trim($u['full_name'])) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($initials) >= 2) break;
    }
}

// [file, label, icon, module]
$nav = [
    'Overview'       => [['dashboard.php', 'Dashboard', 'home', 'dashboard']],
    'Transport'      => [['manage_routes.php', 'Routes', 'map', 'routes'],
                         ['manage_stops.php', 'Stops', 'pin', 'stops'],
                         ['manage_vehicles.php', 'Vehicles', 'truck', 'vehicles'],
                         ['assignments.php', 'Assignments', 'link', 'assignments']],
    'Learners'       => [['manage_students.php', 'Student registry', 'users', 'students'],
                         ['trip_logs.php', 'Trip logs', 'clipboard', 'trips']],
    'Finance'        => [['payments.php', 'Fee payments', 'card', 'payments']],
    'Administration' => [['terms.php', 'Terms', 'calendar', 'terms'],
                         ['register.php', 'Users', 'userplus', 'users']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(APP_SHORT) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a class="sb-brand" href="dashboard.php">
      <span class="brand-mark">S</span>
      <span><?= e(APP_SHORT) ?><small>School transport</small></span>
    </a>
    <nav aria-label="Main">
<?php foreach ($nav as $section => $items):
        $visible = array_filter($items, fn($i) => can_view($i[3]));
        if (!$visible) continue; ?>
      <div class="sb-section"><?= e($section) ?></div>
<?php   foreach ($visible as $i): ?>
      <a class="sb-link<?= $active === $i[3] ? ' is-active' : '' ?>" href="<?= e($i[0]) ?>"><?= icon($i[2]) ?><span><?= e($i[1]) ?></span></a>
<?php   endforeach;
      endforeach; ?>
    </nav>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Open menu"><?= icon('menu') ?></button>
      <div class="topbar-title"><?= e($pageTitle) ?></div>
<?php if ($u): ?>
      <div class="user-chip">
        <span class="avatar"><?= e($initials) ?></span>
        <span class="user-meta"><strong><?= e($u['full_name']) ?></strong><small><?= e($u['role']) ?></small></span>
        <form method="post" action="logout.php">
          <?= csrf_field() ?>
          <button class="btn btn-outline btn-sm" type="submit"><?= icon('logout') ?> Log out</button>
        </form>
      </div>
<?php endif; ?>
    </header>
    <main class="content">
<?php foreach (flash_all() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
