<?php
session_start();
ob_start();

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['admin_id'])) {
  header('Location: ../login.php');
  exit;
}

$deptIcons = [
  'Photography'        => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
  'Music'              => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
  'Decoration Design'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>',
  'Itorero'            => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h20"/><path d="M4 20V8l8-6 8 6v12"/><path d="M12 12v4"/><path d="M8 12h8"/></svg>',
  'Buffet Service'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>',
  'Master of Ceremony' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="12" y1="8" x2="12" y2="16"/><polyline points="9,11 12,8 15,11"/><line x1="8" y1="16" x2="16" y2="16"/></svg>',
];

$stmt = $pdo->prepare("SELECT id, name, email, role FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch();

if (!$user) {
  session_destroy();
  header('Location: ../login.php');
  exit;
}

$deptStmt = $pdo->prepare("SELECT department FROM staff_departments WHERE staff_id = ? AND status = 'approved' ORDER BY created_at ASC");
$deptStmt->execute([$user['id']]);
$userDepts = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

$currentDept = $_GET['dept'] ?? '';
if (!$currentDept) {
  if (!empty($userDepts)) {
    header('Location: department_dashboard.php?dept=' . urlencode($userDepts[0]));
    exit;
  }
  header('Location: ../index.php');
  exit;
}

$check = $pdo->prepare("SELECT id FROM staff_departments WHERE staff_id = ? AND department = ? AND status = 'approved'");
$check->execute([$user['id'], $currentDept]);
if (!$check->fetch()) {
  header('Location: ../index.php');
  exit;
}

// ── POST: Save shift assignments ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shifts'])) {
  $booking_id = (int)$_POST['shift_booking_id'];
  $service = $_POST['shift_service'];
  $assignments = $_POST['shift_group'] ?? [];
  $del = $pdo->prepare("DELETE FROM service_shifts WHERE booking_id = ? AND service = ?");
  $del->execute([$booking_id, $service]);
  $ins = $pdo->prepare("INSERT IGNORE INTO service_shifts (booking_id, service, event_date, group_name) VALUES (?, ?, ?, ?)");
  foreach ($assignments as $date => $group) {
    if (trim($group) !== '') {
      $ins->execute([$booking_id, $service, $date, trim($group)]);
    }
  }
  header("Location: department_dashboard.php?dept=" . urlencode($currentDept));
  exit;
}

// ── Fetch upcoming events that include this department service ──
$today = date('Y-m-d');
$bkStmt = $pdo->prepare("
  SELECT id, event_name, event_date, end_date, services, venue_name, status
  FROM bookings
  WHERE (end_date IS NULL AND event_date >= ?) OR (end_date >= ?)
    AND status IN ('paid','confirmed')
    AND event_name != ''
    AND (services LIKE ? OR services = ?)
  ORDER BY event_date ASC
  LIMIT 50
");
$likePatt = '%' . $currentDept . '%';
$bkStmt->execute([$today, $today, $likePatt, $currentDept]);
$events = $bkStmt->fetchAll(PDO::FETCH_ASSOC);
$bookingIds = array_column($events, 'id');

// ── Load this staff's service selections for these events ──
$selectionsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $selStmt = $pdo->prepare("SELECT booking_id FROM staff_service_selections WHERE staff_id = ? AND booking_id IN ($ph)");
  $selStmt->execute(array_merge([$user['id']], $bookingIds));
  while ($r = $selStmt->fetch()) {
    $selectionsMap[$r['booking_id']] = true;
  }
}

// ── Team groups for this department ──
$teamGroups = [];
$tmStmt = $pdo->prepare("SELECT group_name, GROUP_CONCAT(name ORDER BY name ASC SEPARATOR '||') AS members FROM team_members WHERE department = ? AND group_name != '' GROUP BY group_name ORDER BY group_name");
$tmStmt->execute([$currentDept]);
foreach ($tmStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
  $teamGroups[] = ['group_name' => $g['group_name'], 'members' => explode('||', $g['members'])];
}

// ── Existing shifts for these events ──
$shiftsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $shStmt = $pdo->prepare("SELECT booking_id, service, event_date, group_name FROM service_shifts WHERE booking_id IN ($ph)");
  $shStmt->execute($bookingIds);
  foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $shiftsMap[$s['booking_id']][$s['service']][$s['event_date']] = $s['group_name'];
  }
}
// ── Build shift details for inline display ──
$shiftDetails = [];
foreach ($events as $ev) {
  $bid = $ev['id'];
  if (isset($shiftsMap[$bid][$currentDept])) {
    $dates = $shiftsMap[$bid][$currentDept];
    $rows = [];
    foreach ($dates as $date => $group) {
      $members = '';
      foreach ($teamGroups as $g) {
        if ($g['group_name'] === $group) {
          $members = implode(', ', $g['members']);
          break;
        }
      }
      $rows[] = ['date' => $date, 'group' => $group, 'members' => $members];
    }
    $shiftDetails[$bid] = $rows;
  }
}
$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($currentDept) ?> — EventEase</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Poppins', sans-serif;
      background: #1a1a2e;
      display: flex;
      min-height: 100vh;
      color: #1B1730;
    }
    .sidebar {
      width: 220px;
      background: #1a1a2e;
      padding: 24px 16px;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }
    .sidebar .brand { color: #fff; font-size: 16px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 8px; }
    .sidebar .brand span { color: #8E6CFF; }
    .sidebar .nav-label { color: #555; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; margin-top: 8px; }
    .nav-group { margin-bottom: 6px; }
    .nav-toggle { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; color: #aaa; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.2s; cursor: pointer; }
    .nav-toggle:hover { background: #2a2a4a; color: #fff; }
    .nav-toggle.active { background: #6D4AFF; color: #fff; }
    .nav-toggle .arrow { margin-left: auto; transition: transform 0.2s; }
    .nav-toggle.active .arrow { transform: rotate(90deg); }
    .nav-sub { display: none; padding-left: 0; margin-top: 2px; margin-bottom: 4px; }
    .nav-sub-item {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 12px 10px 36px; border-radius: 8px;
      color: #888; text-decoration: none;
      font-size: 13px; font-weight: 500;
      transition: all 0.15s; margin-bottom: 2px;
    }
    .nav-sub-item:hover { background: #2a2a4a; color: #ccc; }
    .sidebar .nav-sub-item.active { background: #f0ebff; color: #6D4AFF; }
    .nav-sub-item svg { width: 18px; height: 18px; flex-shrink: 0; }
    .sidebar a {
      display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px;
      color: #aaa; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.2s; margin-bottom: 6px;
    }
    .sidebar a:hover { background: #2a2a4a; color: #fff; }
    .sidebar a.active { background: #6D4AFF; color: #fff; }
    .sidebar .spacer { flex:1; }
    .sidebar .logout { color: #666; font-size: 12px; margin-top: 16px; }
    .sidebar .logout:hover { color: #f44336; background: transparent; }
    .main {
      flex: 1;
      background: #f5f3ff;
      padding: 32px;
      display: flex;
      flex-direction: column;
    }
    .main .header-row {
      display: flex; align-items: center; justify-content: space-between;
      padding-bottom: 18px; border-bottom: 1px solid #eee; margin-bottom: 20px;
    }
    .main .header-left { display: flex; align-items: center; gap: 14px; }
    .main .header-left .back-link {
      display: inline-flex; align-items: center; justify-content: center;
      width: 32px; height: 32px; border-radius: 8px; border: 1px solid #eee;
      color: #999; text-decoration: none; font-size: 14px; transition: all 0.2s;
    }
    .main .header-left .back-link:hover { border-color: #6D4AFF; color: #6D4AFF; background: #f5f3ff; }
    .main .header-left .page-title { display: flex; align-items: center; gap: 10px; font-size: 20px; font-weight: 700; color: #1B1730; }
    .main .header-left .page-title .icon { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #f0ebff; color: #6D4AFF; }
    .main .header-row .user-badge {
      display: flex; align-items: center; gap: 10px; background: #fff; padding: 6px 16px 6px 10px;
      border-radius: 30px; border: 1px solid #eee; box-shadow: 0 2px 8px rgba(0,0,0,0.04); cursor: default;
    }
    .main .header-row .user-badge:hover { border-color: #d0c8f0; }
    .main .header-row .user-badge .avatar { width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #8E6CFF, #4C6FEF); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; }
    .main .header-row .user-badge .user-info { display: flex; flex-direction: column; min-width: 120px; }
    .main .header-row .user-badge .uname { font-size: 13px; font-weight: 600; color: #1B1730; line-height: 1.3; }
    .main .header-row .user-badge .udept { font-size: 10px; color: #999; font-weight: 500; line-height: 1.3; }
    .main .content {
      background: #fff;
      border-radius: 14px;
      padding: 28px 32px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      flex: 1;
    }
    .main .content h2 {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 16px;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .main .content h2 svg { color: #6D4AFF; }

    /* ── Event cards ── */
    .event-list { display: flex; flex-direction: column; gap: 10px; }
    .event-card {
      display: flex; align-items: center; gap: 16px;
      background: #faf8ff; border: 1px solid #eee; border-radius: 12px;
      padding: 14px 18px; transition: all 0.15s;
    }
    .event-card:hover { border-color: #d0c8f0; background: #f5f3ff; }
    .event-card .ec-date {
      text-align: center; min-width: 60px; flex-shrink: 0;
    }
    .event-card .ec-date .ec-month { font-size: 10px; font-weight: 700; color: #6D4AFF; text-transform: uppercase; }
    .event-card .ec-date .ec-day { font-size: 22px; font-weight: 700; color: #1B1730; line-height: 1.1; }
    .event-card .ec-date .ec-range { font-size: 9px; color: #bbb; }
    .event-card .ec-info { flex: 1; min-width: 0; }
    .event-card .ec-info .ec-name { font-size: 14px; font-weight: 600; color: #1B1730; }
    .event-card .ec-info .ec-meta { font-size: 11px; color: #999; margin-top: 2px; display: flex; align-items: center; gap: 10px; }
    .event-card .ec-info .ec-meta svg { width: 12px; height: 12px; vertical-align: middle; }
    .event-card .ec-action { flex-shrink: 0; }
    .event-card .ec-action .org-btn {
      background: #6D4AFF; color: #fff; border: none; border-radius: 8px;
      padding: 8px 16px; font-size: 12px; font-weight: 600; cursor: pointer; transition: background 0.15s;
    }
    .event-card .ec-action .org-btn:hover { background: #5a3ddb; }
    .event-card .ec-action .org-btn:disabled { background: #ddd; color: #999; cursor: not-allowed; }
    .ec-empty { text-align: center; color: #bbb; font-size: 13px; padding: 40px 16px; }

    /* ── Expandable shift details ── */
    .event-card { cursor: pointer; flex-wrap: wrap; }
    .event-card .ec-top { display: flex; align-items: center; gap: 16px; width: 100%; }
    .event-card .ec-toggle { color: #ccc; font-size: 12px; transition: transform 0.2s; flex-shrink: 0; }
    .event-card .ec-toggle.open { transform: rotate(90deg); }
    .event-card .ec-details {
      width: 100%; margin-top: 10px; padding-top: 10px; border-top: 1px solid #eee;
      display: none;
    }
    .event-card .ec-details.open { display: block; }
    .event-card .ec-details table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .event-card .ec-details th {
      text-align: left; font-weight: 600; color: #999; font-size: 10px;
      text-transform: uppercase; letter-spacing: 0.5px; padding: 4px 8px;
      border-bottom: 1px solid #f0f0f0;
    }
    .event-card .ec-details td { padding: 6px 8px; border-bottom: 1px solid #f8f8f8; color: #555; }
    .event-card .ec-details td:first-child { font-weight: 600; color: #1B1730; }
    .event-card .ec-details .ec-group { color: #6D4AFF; font-weight: 600; }
    .event-card .ec-details .ec-members { color: #888; }
    .event-card .ec-details .ec-no-shift { color: #ccc; font-style: italic; }

    /* ── Shift Grid Modal ── */
    .shift-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,0.3);
      z-index: 199; display: none;
    }
    .shift-overlay.active { display: block; }
    .shift-popup {
      position: fixed; top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      background: #fff; border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      z-index: 200; max-width: 700px; width: 90%;
      display: none; max-height: 85vh; overflow-y: auto;
    }
    .shift-popup.active { display: block; }
    .shift-popup .shift-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      padding: 24px 28px 16px; border-bottom: 1px solid #eee;
    }
    .shift-popup .shift-header h3 { font-size: 16px; font-weight: 700; color: #1B1730; margin: 0; }
    .shift-popup .shift-header .shift-subtitle { font-size: 12px; color: #999; margin-top: 2px; display: flex; align-items: center; gap: 6px; }
    .shift-popup .shift-header .shift-subtitle svg { width: 14px; height: 14px; }
    .shift-popup .shift-close { background: none; border: none; font-size: 22px; color: #bbb; cursor: pointer; padding: 0 4px; line-height: 1; }
    .shift-popup .shift-close:hover { color: #666; }
    .shift-popup .shift-body { padding: 16px 28px 20px; }
    .shift-popup .shift-footer {
      display: flex; gap: 10px; padding: 16px 28px 24px; border-top: 1px solid #eee;
    }
    .shift-popup .shift-footer button {
      flex: 1; padding: 10px; border: none; border-radius: 10px;
      font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.15s;
    }
    .shift-popup .shift-footer .btn-save { background: #6D4AFF; color: #fff; }
    .shift-popup .shift-footer .btn-save:hover { background: #5a3ddb; }
    .shift-popup .shift-footer .btn-cancel { background: #f0f0f0; color: #666; }
    .shift-popup .shift-footer .btn-cancel:hover { background: #e5e5e5; }

    .shift-grid { width: 100%; border-collapse: separate; border-spacing: 0 6px; }
    .shift-grid th {
      text-align: left; font-size: 11px; font-weight: 600; color: #999;
      text-transform: uppercase; letter-spacing: 0.5px;
      padding: 4px 10px; border-bottom: 1px solid #eee;
    }
    .shift-grid th:first-child { width: 110px; }
    .shift-grid th:last-child { width: 100px; }
    .shift-grid td { padding: 6px 10px; font-size: 13px; vertical-align: middle; }
    .shift-grid .sg-date { font-weight: 600; color: #1B1730; }
    .shift-grid select {
      width: 100%; padding: 7px 10px; border: 1px solid #ddd; border-radius: 8px;
      font-size: 12px; font-family: 'Poppins', sans-serif; color: #333;
      background: #fff; cursor: pointer; outline: none; transition: border-color 0.15s;
    }
    .shift-grid select:focus { border-color: #6D4AFF; }
    .shift-grid .sg-members { font-size: 11px; color: #999; }
    .shift-grid .sg-members strong { color: #555; }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="brand">Event<span>Ease</span></div>
    <a href="department_dashboard.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="team_members.php?dept=<?= urlencode($currentDept) ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Team Member</span>
    </a>
    <a href="calendar.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <span>Calendar</span>
    </a>
    <a href="#">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      <span>Settings</span>
    </a>
    <div class="nav-label" style="margin-top:16px">Departments</div>
    <?php foreach ($userDepts as $d): ?>
    <?php if ($d === 'Buffet Service'): ?>
    <div class="nav-group">
      <a href="#" class="nav-toggle<?= ($d === $currentDept && basename($_SERVER['PHP_SELF']) === 'department_dashboard.php') || basename($_SERVER['PHP_SELF']) === 'menu.php' ? ' active' : '' ?>" onclick="toggleDept(event)">
        <?= $deptIcons[$d] ?? '' ?> <span><?= htmlspecialchars($d) ?></span>
        <svg class="arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
      </a>
      <div class="nav-sub"<?= ($d === $currentDept) || basename($_SERVER['PHP_SELF']) === 'menu.php' ? " style='display:block'" : '' ?>>
        <a href="department_dashboard.php?dept=<?= urlencode($d) ?>" class="nav-sub-item<?= $d === $currentDept && basename($_SERVER['PHP_SELF']) !== 'menu.php' ? ' active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <span>Up Coming Job</span>
        </a>
        <a href="menu.php" class="nav-sub-item<?= basename($_SERVER['PHP_SELF']) === 'menu.php' ? ' active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
          <span>Add Menu</span>
        </a>
      </div>
    </div>
    <?php else: ?>
    <a href="department_dashboard.php?dept=<?= urlencode($d) ?>" class="<?= $d === $currentDept ? 'active' : '' ?>">
      <?= $deptIcons[$d] ?? '' ?> <span><?= htmlspecialchars($d) ?></span>
    </a>
    <?php endif; ?>
    <?php endforeach; ?>
    <div class="spacer"></div>
    <a href="index.php?logout=1" class="logout">Sign Out</a>
  </div>

  <div class="main">
    <div class="header-row">
      <div class="header-left">
        <a href="department_dashboard.php?dept=<?= urlencode($userDepts[0] ?? '') ?>" class="back-link">←</a>
        <div class="page-title">
          <span class="icon"><?= $deptIcons[$currentDept] ?? '' ?></span>
          <?= htmlspecialchars($currentDept) ?>
        </div>
      </div>
      <div class="user-badge">
        <span class="avatar"><?= $initials ?></span>
        <div class="user-info">
          <span class="uname"><?= htmlspecialchars($user['name']) ?></span>
          <span class="udept">Staff Manager</span>
        </div>
      </div>
    </div>

    <div class="content">
      <h2>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        Upcoming Jobs — <?= htmlspecialchars($currentDept) ?>
      </h2>

      <?php if (empty($events)): ?>
        <div class="ec-empty">No upcoming events require <?= htmlspecialchars($currentDept) ?> services.</div>
      <?php else: ?>
        <div class="event-list">
          <?php foreach ($events as $ev):
            $start = $ev['event_date'];
            $end = $ev['end_date'] ?: $start;
            $startTs = strtotime($start);
            $monthLabel = date('M', $startTs);
            $dayLabel = date('j', $startTs);
            $dateRange = $start === $end ? date('M j', $startTs) : date('M j', $startTs) . ' — ' . date('M j', strtotime($end));
            $services = array_filter(array_map('trim', explode(',', $ev['services'] ?? '')));
            $hasDept = in_array($currentDept, $services);
            $isSelected = isset($selectionsMap[$ev['id']]);
          ?>
          <?php
          $hasShift = isset($shiftsMap[$ev['id']][$currentDept]);
          $shiftRows = $shiftDetails[$ev['id']] ?? [];
          ?>
          <div class="event-card" onclick="toggleDetails(this)">
            <div class="ec-top">
              <span class="ec-toggle">▶</span>
              <div class="ec-date">
                <div class="ec-month"><?= $monthLabel ?></div>
                <div class="ec-day"><?= $dayLabel ?></div>
                <?php if ($ev['end_date'] && $ev['end_date'] !== $ev['event_date']): ?>
                  <div class="ec-range"><?= date('j', strtotime($ev['end_date'])) ?> ends</div>
                <?php endif; ?>
              </div>
              <div class="ec-info">
                <div class="ec-name"><?= htmlspecialchars($ev['event_name']) ?></div>
                <div class="ec-meta">
                  <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> <?= $dateRange ?></span>
                  <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> <?= htmlspecialchars($ev['venue_name'] ?: '—') ?></span>
                  <span style="color:<?= $ev['status']==='confirmed'?'#6D4AFF':'#f5a623' ?>;font-weight:600"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg> <?= ucfirst($ev['status']) ?></span>
                </div>
              </div>
              <div class="ec-action" onclick="event.stopPropagation()">
                <button class="org-btn" onclick="openShiftGrid(<?= $ev['id'] ?>, '<?= htmlspecialchars($currentDept, ENT_QUOTES) ?>');event.stopPropagation()"
                  <?= !$hasDept || !$isSelected ? 'disabled' : '' ?>>
                  <?php if (!$isSelected): ?>
                    Not Assigned
                  <?php else: ?>
                    <?= $hasShift ? 'Edit Shifts' : 'Organize Team' ?>
                  <?php endif; ?>
                </button>
              </div>
            </div>
            <?php if ($isSelected && $hasDept): ?>
            <div class="ec-details">
              <?php if (empty($shiftRows)): ?>
                <div class="ec-no-shift">No shifts assigned yet. Click "Organize Team" to assign groups.</div>
              <?php else: ?>
                <table>
                  <tr><th>Date</th><th>Group</th><th>Members</th></tr>
                  <?php foreach ($shiftRows as $sr):
                    $pd = strtotime($sr['date']);
                    $label = date('M j, D', $pd);
                  ?>
                  <tr>
                    <td><?= $label ?></td>
                    <td class="ec-group"><?= htmlspecialchars($sr['group']) ?></td>
                    <td class="ec-members"><?= htmlspecialchars($sr['members']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </table>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="shift-overlay" id="shiftOverlay"></div>
  <div class="shift-popup" id="shiftPopup">
    <form method="POST" action="department_dashboard.php?dept=<?= urlencode($currentDept) ?>" id="shiftForm">
      <input type="hidden" name="save_shifts" value="1">
      <input type="hidden" name="shift_booking_id" id="shiftBookingId" value="">
      <input type="hidden" name="shift_service" id="shiftService" value="">
      <div class="shift-header">
        <div>
          <h3 id="shiftTitle"></h3>
          <div class="shift-subtitle" id="shiftSubtitle"></div>
        </div>
        <button type="button" class="shift-close" onclick="closeShiftGrid()">×</button>
      </div>
      <div class="shift-body" id="shiftBody"></div>
      <div class="shift-footer">
        <button type="submit" class="btn-save">Save Shifts</button>
        <button type="button" class="btn-cancel" onclick="closeShiftGrid()">Cancel</button>
      </div>
    </form>
  </div>

  <script>
    var events = <?= json_encode($events) ?>;
    var teamGroups = <?= json_encode($teamGroups) ?>;
    var shiftsMap = <?= json_encode($shiftsMap) ?>;
    var currentDept = <?= json_encode($currentDept) ?>;

    var shiftPopup = document.getElementById('shiftPopup');
    var shiftOverlay = document.getElementById('shiftOverlay');

    function parseDate(s) { var p = s.split('-'); return new Date(+p[0], +p[1]-1, +p[2]); }
    function fmtDate(d) { return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); }

    function openShiftGrid(bookingId, service) {
      var ev = events.find(function(e) { return e.id === bookingId; });
      if (!ev) return;
      var start = ev.event_date;
      var end = ev.end_date || start;
      var dates = [];
      var d = parseDate(start);
      var endD = parseDate(end);
      while (d <= endD) {
        dates.push(fmtDate(d));
        d.setDate(d.getDate() + 1);
      }

      document.getElementById('shiftBookingId').value = bookingId;
      document.getElementById('shiftService').value = service;
      document.getElementById('shiftTitle').textContent = service + ' — ' + ev.event_name;
      document.getElementById('shiftSubtitle').innerHTML =
        '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> ' +
        start + (end !== start ? ' — ' + end : '');

      var existing = (shiftsMap[bookingId] && shiftsMap[bookingId][service]) || {};

      var html = '<table class="shift-grid">' +
        '<tr><th>Date</th><th>Assigned Group</th><th>Members</th></tr>';
      dates.forEach(function(dateStr) {
        var pd = parseDate(dateStr);
        var dayName = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][pd.getDay()];
        var monthName = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][pd.getMonth()];
        var label = monthName + ' ' + pd.getDate() + ', ' + dayName;
        var saved = existing[dateStr] || '';
        html += '<tr>' +
          '<td class="sg-date">' + label + '</td>' +
          '<td><select name="shift_group[' + dateStr + ']">' +
          '<option value="">—</option>';
        teamGroups.forEach(function(g) {
          var sel = g.group_name === saved ? ' selected' : '';
          html += '<option value="' + g.group_name.replace(/"/g,'&quot;') + '"' + sel + '>' + g.group_name + '</option>';
        });
        html += '</select></td>' +
          '<td class="sg-members" id="sgMembers_' + dateStr.replace(/-/g,'_') + '">' + getMemberNames(saved) + '</td>' +
          '</tr>';
      });
      html += '</table>';
      document.getElementById('shiftBody').innerHTML = html;

      dates.forEach(function(dateStr) {
        var sel = document.querySelector('select[name="shift_group[' + dateStr + ']"]');
        if (sel) {
          sel.addEventListener('change', function() {
            var mid = 'sgMembers_' + dateStr.replace(/-/g,'_');
            document.getElementById(mid).innerHTML = getMemberNames(this.value);
          });
        }
      });

      shiftPopup.classList.add('active');
      shiftOverlay.classList.add('active');
    }

    function getMemberNames(groupName) {
      if (!groupName) return '';
      var found = teamGroups.find(function(g) { return g.group_name === groupName; });
      return found ? '<strong>' + found.members.join(', ') + '</strong>' : '';
    }

    function closeShiftGrid() {
      shiftPopup.classList.remove('active');
      shiftOverlay.classList.remove('active');
    }
    shiftOverlay.addEventListener('click', closeShiftGrid);
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && shiftPopup.classList.contains('active')) closeShiftGrid();
    });

    function toggleDept(e) {
      e.preventDefault();
      var toggle = e.currentTarget;
      toggle.classList.toggle('active');
      var sub = toggle.nextElementSibling;
      if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
    }

    function toggleDetails(card) {
      var details = card.querySelector('.ec-details');
      var toggle = card.querySelector('.ec-toggle');
      if (details) {
        details.classList.toggle('open');
        toggle.classList.toggle('open');
      }
    }
  </script>
</body>
</html>
<?php ob_end_flush(); ?>
