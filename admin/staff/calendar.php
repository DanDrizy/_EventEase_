<?php
session_start();
ob_start();

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['admin_id'])) {
  header('Location: ../login.php');
  exit;
}

$stmt = $pdo->prepare("SELECT id, name, email, role FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch();

if (!$user) {
  session_destroy();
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

$deptStmt = $pdo->prepare("SELECT department FROM staff_departments WHERE staff_id = ? AND status = 'approved' ORDER BY created_at ASC");
$deptStmt->execute([$user['id']]);
$userDepts = $deptStmt->fetchAll(PDO::FETCH_COLUMN);
$currentDept = $userDepts[0] ?? '';

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

// ── POST: Save service selections ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_services'])) {
  $booking_id = (int)$_POST['booking_id'];
  $services = $_POST['services'] ?? [];
  $del = $pdo->prepare("DELETE FROM staff_service_selections WHERE staff_id = ? AND booking_id = ?");
  $del->execute([$user['id'], $booking_id]);
  if (!empty($services)) {
    $ins = $pdo->prepare("INSERT IGNORE INTO staff_service_selections (staff_id, booking_id, service) VALUES (?, ?, ?)");
    foreach ($services as $svc) {
      $ins->execute([$user['id'], $booking_id, trim($svc)]);
    }
  }
  header("Location: calendar.php?month=$month&year=$year");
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
  header("Location: calendar.php?month=$month&year=$year");
  exit;
}

// ── Fetch bookings for this month ──
$startDate = "$year-$month-01";
$endDate   = date('Y-m-t', strtotime($startDate));

$bk = $pdo->prepare("
  SELECT id, event_name, event_date, end_date, services, venue_name, status
  FROM bookings
  WHERE (event_date BETWEEN ? AND ? OR (end_date IS NOT NULL AND end_date >= ? AND event_date <= ?))
    AND status IN ('paid','confirmed')
    AND event_name != ''
  ORDER BY event_date ASC
");
$bk->execute([$startDate, $endDate, $startDate, $endDate]);
$uniqueBookings = $bk->fetchAll(PDO::FETCH_ASSOC);

// ── Load existing selections ──
$selectionsMap = [];
$bookingIds = array_column($uniqueBookings, 'id');
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $selStmt = $pdo->prepare("SELECT booking_id, service FROM staff_service_selections WHERE staff_id = ? AND booking_id IN ($ph)");
  $selStmt->execute(array_merge([$user['id']], $bookingIds));
  foreach ($selStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $selectionsMap[$r['booking_id']][] = $r['service'];
  }
}

// ── Services taken by OTHER staff ──
$takenServicesMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $takenStmt = $pdo->prepare("SELECT booking_id, service FROM staff_service_selections WHERE staff_id != ? AND booking_id IN ($ph)");
  $takenStmt->execute(array_merge([$user['id']], $bookingIds));
  foreach ($takenStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $takenServicesMap[$r['booking_id']][] = $r['service'];
  }
}

// ── Build schedule data for right panel ──
$scheduleItems = [];
foreach ($uniqueBookings as $b) {
  $bid = $b['id'];
  if (!empty($selectionsMap[$bid])) {
    $start = $b['event_date'];
    $end = $b['end_date'] ?: $start;
    $d = new DateTime($start);
    $endD = new DateTime($end);
    while ($d <= $endD) {
      $dateKey = $d->format('Y-m-d');
      if (!isset($scheduleItems[$dateKey])) $scheduleItems[$dateKey] = [];
      $found = false;
      foreach ($scheduleItems[$dateKey] as $item) {
        if ($item['id'] === $bid) { $found = true; break; }
      }
      if (!$found) {
        $scheduleItems[$dateKey][] = [
          'id' => $bid,
          'event_name' => $b['event_name'],
          'event_date' => $b['event_date'],
          'end_date' => $b['end_date'],
          'services' => $selectionsMap[$bid]
        ];
      }
      $d->modify('+1 day');
    }
  }
}
ksort($scheduleItems);

// ── Fetch team groups per department ──
$teamByDept = [];
if (!empty($userDepts)) {
  $ph = implode(',', array_fill(0, count($userDepts), '?'));
  $tmStmt = $pdo->prepare("SELECT department, group_name, GROUP_CONCAT(name ORDER BY name ASC SEPARATOR '||') AS members FROM team_members WHERE department IN ($ph) AND group_name != '' GROUP BY department, group_name ORDER BY department, group_name");
  $tmStmt->execute($userDepts);
  foreach ($tmStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $dept = $g['department'];
    $teamByDept[$dept][] = ['group_name' => $g['group_name'], 'members' => explode('||', $g['members'])];
  }
}

// ── Fetch existing shifts for this month ──
$shiftsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $shStmt = $pdo->prepare("SELECT booking_id, service, event_date, group_name FROM service_shifts WHERE booking_id IN ($ph)");
  $shStmt->execute($bookingIds);
  foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $shiftsMap[$s['booking_id']][$s['service']][$s['event_date']] = $s['group_name'];
  }
}

// ── Group events by date ──
$eventsByDate = [];
foreach ($uniqueBookings as $b) {
  $start = $b['event_date'];
  $end = $b['end_date'] ?: $start;
  $d = new DateTime($start);
  $endD = new DateTime($end);
  while ($d <= $endD) {
    $dateKey = $d->format('Y-m-d');
    if (!isset($eventsByDate[$dateKey])) $eventsByDate[$dateKey] = [];
    $eventsByDate[$dateKey][] = $b;
    $d->modify('+1 day');
  }
}

// Calendar grid vars
$firstDay = date('N', strtotime($startDate));
$daysInMonth = (int)date('t', strtotime($startDate));
$monthName = date('F', strtotime($startDate));

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Calendar — EventEase</title>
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
    .sidebar .logout { color: #666; font-size: 12px; }
    .sidebar .logout:hover { color: #f44336; background: transparent; }
    .main {
      flex: 1;
      background: #f5f6fa;
      padding: 32px;
      display: flex;
      flex-direction: column;
    }
    .main .header-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-bottom: 18px;
      border-bottom: 1px solid #eee;
      margin-bottom: 20px;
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

    .cal-nav {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 20px;
    }
    .cal-nav .nav-btn {
      width: 36px; height: 36px;
      border-radius: 10px;
      border: 1px solid #ddd;
      background: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      color: #666;
      font-size: 16px;
      transition: all 0.2s;
      text-decoration: none;
    }
    .cal-nav .nav-btn:hover { border-color: #6D4AFF; color: #6D4AFF; }
    .cal-nav .cal-title {
      font-size: 18px;
      font-weight: 700;
      color: #1B1730;
      flex: 1;
    }
    .cal-nav .cal-title span { color: #999; font-weight: 500; }

    /* ── Calendar + Schedule side by side ── */
    .cal-content {
      display: flex;
      flex: 1;
      gap: 20px;
      min-height: 0;
    }
    .cal-grid-wrap {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }
    .cal-grid {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      overflow: hidden;
      flex: 1;
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      position: relative;
    }
    .cal-grid .cal-hdr {
      padding: 12px 8px;
      font-size: 11px;
      font-weight: 600;
      color: #999;
      text-transform: uppercase;
      text-align: center;
      border-bottom: 1px solid #eee;
      background: #fafafa;
    }
    .cal-grid .day-cell {
      min-height: 110px;
      border: 1px solid #f0f0f0;
      padding: 4px;
      position: relative;
    }
    .cal-grid .day-cell.other-month { background: #fafafa; }
    .cal-grid .day-cell.today { background: #f8f7ff; }
    .cal-grid .day-cell.has-event { background: #f5f3ff; }
    .cal-grid .day-cell.today.has-event { background: #efeaff; }
    .cal-grid .day-num {
      font-size: 13px;
      font-weight: 600;
      color: #333;
      padding: 4px 6px 2px;
      position: relative;
      z-index: 2;
    }
    .cal-grid .day-cell.today .day-num { color: #6D4AFF; }
    .cal-grid .day-num.other { color: #ccc; }
    .cal-grid .day-num.has-event {
      color: #6D4AFF;
      cursor: pointer;
    }
    .cal-grid .day-num.has-event::after {
      content: '';
      display: inline-block;
      margin-left: 4px;
      width: 5px; height: 5px;
      border-radius: 50%;
      background: #6D4AFF;
      vertical-align: middle;
    }
    .event-bar {
      z-index: 3;
      border-radius: 5px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 600;
      color: #fff;
      cursor: pointer;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      transition: opacity 0.15s, transform 0.15s;
      min-width: 8px;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .event-bar:hover { opacity: 0.85; transform: translateY(-1px); }
    .event-bar .bar-dot { width: 5px; height: 5px; border-radius: 50%; background: rgba(255,255,255,0.7); flex-shrink: 0; }

    /* ── Schedule Panel ── */
    .schedule-panel {
      width: 300px;
      flex-shrink: 0;
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    .schedule-panel .sp-header {
      padding: 16px 18px 12px;
      font-size: 14px;
      font-weight: 700;
      color: #1B1730;
      border-bottom: 1px solid #f0f0f0;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .schedule-panel .sp-header svg { color: #6D4AFF; flex-shrink: 0; }
    .schedule-panel .sp-body {
      flex: 1;
      overflow-y: auto;
      padding: 12px 16px;
    }
    .schedule-panel .sp-empty {
      text-align: center;
      color: #bbb;
      font-size: 13px;
      padding: 40px 16px;
    }
    .schedule-panel .sp-empty svg { display: block; margin: 0 auto 12px; opacity: 0.4; }
    .schedule-panel .sp-date {
      font-size: 11px;
      font-weight: 600;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin: 14px 0 6px;
      padding-bottom: 4px;
      border-bottom: 1px solid #f5f5f5;
    }
    .schedule-panel .sp-date:first-child { margin-top: 0; }
    .schedule-panel .sp-card {
      background: #f8f7ff;
      border-radius: 10px;
      padding: 10px 12px;
      margin-bottom: 6px;
      transition: background 0.15s;
    }
    .schedule-panel .sp-card:hover { background: #f0ebff; }
    .schedule-panel .sp-card .sp-event-name {
      font-size: 12px;
      font-weight: 600;
      color: #1B1730;
      margin-bottom: 4px;
    }
    .schedule-panel .sp-card .sp-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
    }
    .schedule-panel .sp-card .sp-tag {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      font-size: 10px;
      font-weight: 500;
      color: #6D4AFF;
      background: #e8e3ff;
      padding: 2px 7px;
      border-radius: 6px;
    }
    .schedule-panel .sp-card .sp-tag svg { width: 12px; height: 12px; }

    /* ── Event Popup ── */
    .event-popup {
      position: fixed;
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      background: #fff;
      border-radius: 16px;
      padding: 28px 32px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      z-index: 200;
      max-width: 460px;
      width: 90%;
      display: none;
      max-height: 85vh;
      overflow-y: auto;
    }
    .event-popup.active { display: block; }
    .event-popup h3 { font-size: 16px; font-weight: 700; margin-bottom: 12px; color: #1B1730; }
    .event-popup .row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; border-bottom: 1px solid #f5f5f5; }
    .event-popup .row .lbl { color: #999; }
    .event-popup .row .val { color: #333; font-weight: 500; text-align: right; }

    /* Service checkboxes */
    .event-popup .svc-section { margin-top: 14px; padding-top: 14px; border-top: 1px solid #eee; }
    .event-popup .svc-section .svc-label { font-size: 13px; font-weight: 600; color: #1B1730; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
    .event-popup .svc-section .svc-label svg { color: #6D4AFF; }
    .event-popup .svc-option {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 10px;
      border-radius: 8px;
      border: 1px solid #eee;
      margin-bottom: 6px;
      cursor: pointer;
      transition: all 0.15s;
    }
    .event-popup .svc-option:hover { border-color: #c8bfff; background: #faf8ff; }
    .event-popup .svc-option.checked { border-color: #6D4AFF; background: #f0ebff; }
    .event-popup .svc-option input[type="checkbox"] {
      width: 16px; height: 16px; accent-color: #6D4AFF; cursor: pointer; flex-shrink: 0;
    }
    .event-popup .svc-option .svc-icon { display: inline-flex; color: #6D4AFF; flex-shrink: 0; }
    .event-popup .svc-option .svc-name { font-size: 13px; font-weight: 500; color: #333; flex: 1; display: flex; align-items: center; gap: 6px; }
    .event-popup .svc-option.taken { background: #f5f5f5; border-color: #e8e8e8; opacity: 0.6; cursor: not-allowed; }
    .event-popup .svc-option.taken:hover { background: #f5f5f5; border-color: #e8e8e8; }
    .event-popup .svc-option.taken .svc-icon { color: #bbb; }
    .event-popup .svc-option.taken .svc-name { color: #999; }
    .event-popup .svc-option .taken-label { font-size: 10px; color: #bbb; font-weight: 400; }
    .event-popup .popup-actions {
      display: flex;
      gap: 10px;
      margin-top: 16px;
    }
    .event-popup .popup-actions button {
      flex: 1;
      padding: 10px;
      border: none;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s;
    }
    .event-popup .popup-actions .btn-save { background: #6D4AFF; color: #fff; }
    .event-popup .popup-actions .btn-save:hover { background: #5a3ddb; }
    .event-popup .popup-actions .btn-save:disabled { opacity: 0.5; cursor: not-allowed; }
    .event-popup .popup-actions .btn-cancel { background: #f0f0f0; color: #666; }
    .event-popup .popup-actions .btn-cancel:hover { background: #e5e5e5; }
    .popup-overlay, .shift-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,0.3);
      z-index: 199; display: none;
    }
    .popup-overlay.active, .shift-overlay.active { display: block; }

    /* ── Shift Grid Modal ── */
    .shift-popup {
      position: fixed;
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      z-index: 200;
      max-width: 700px;
      width: 90%;
      display: none;
      max-height: 85vh;
      overflow-y: auto;
    }
    .shift-popup.active { display: block; }
    .shift-popup .shift-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      padding: 24px 28px 16px; border-bottom: 1px solid #eee;
    }
    .shift-popup .shift-header h3 { font-size: 16px; font-weight: 700; color: #1B1730; margin: 0; }
    .shift-popup .shift-header .shift-subtitle { font-size: 12px; color: #999; margin-top: 2px; display: flex; align-items: center; gap: 6px; }
    .shift-popup .shift-header .shift-subtitle svg { width: 14px; height: 14px; }
    .shift-popup .shift-close {
      background: none; border: none; font-size: 22px; color: #bbb; cursor: pointer; padding: 0 4px; line-height: 1;
    }
    .shift-popup .shift-close:hover { color: #666; }
    .shift-popup .shift-body { padding: 16px 28px 20px; }
    .shift-popup .shift-footer {
      display: flex; gap: 10px; padding: 16px 28px 24px; border-top: 1px solid #eee;
    }
    .shift-popup .shift-footer button {
      flex: 1; padding: 10px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.15s;
    }
    .shift-popup .shift-footer .btn-save { background: #6D4AFF; color: #fff; }
    .shift-popup .shift-footer .btn-save:hover { background: #5a3ddb; }
    .shift-popup .shift-footer .btn-cancel { background: #f0f0f0; color: #666; }
    .shift-popup .shift-footer .btn-cancel:hover { background: #e5e5e5; }
    .shift-grid {
      width: 100%; border-collapse: separate; border-spacing: 0 6px;
    }
    .shift-grid th {
      text-align: left; font-size: 11px; font-weight: 600; color: #999; text-transform: uppercase; letter-spacing: 0.5px;
      padding: 4px 10px; border-bottom: 1px solid #eee;
    }
    .shift-grid th:first-child { width: 110px; }
    .shift-grid th:last-child { width: 100px; }
    .shift-grid td {
      padding: 6px 10px; font-size: 13px; vertical-align: middle;
    }
    .shift-grid .sg-date { font-weight: 600; color: #1B1730; }
    .shift-grid select {
      width: 100%; padding: 7px 10px; border: 1px solid #ddd; border-radius: 8px;
      font-size: 12px; font-family: 'Poppins', sans-serif; color: #333; background: #fff;
      cursor: pointer; outline: none; transition: border-color 0.15s;
    }
    .shift-grid select:focus { border-color: #6D4AFF; }
    .shift-grid .sg-members { font-size: 11px; color: #999; }
    .shift-grid .sg-members strong { color: #555; }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="brand">Event<span>Ease</span></div>
    <a href="department_dashboard.php?dept=<?= urlencode($currentDept) ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="team_members.php?dept=<?= urlencode($currentDept) ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Team Member</span>
    </a>
    <a href="calendar.php" class="active">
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
    <a href="../index.php?logout=1" class="logout">Sign Out</a>
  </div>

  <div class="main">
    <div class="header-row">
      <div class="header-left">
        <a href="department_dashboard.php?dept=<?= urlencode($currentDept) ?>" class="back-link">←</a>
        <div class="page-title">
          <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
          Calendar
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

    <div class="cal-nav">
      <a class="nav-btn" href="calendar.php?month=<?= $month-1 ?>&year=<?= $year ?>">‹</a>
      <div class="cal-title"><?= $monthName ?> <span><?= $year ?></span></div>
      <a class="nav-btn" href="calendar.php?month=<?= $month+1 ?>&year=<?= $year ?>">›</a>
      <a href="calendar.php" style="margin-left:auto;background:#6D4AFF;color:#fff;border:none;padding:8px 18px;border-radius:10px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer">Today</a>
    </div>

<?php
// ── Unique event colors ──
$eventColors = ['#4A90D9','#E74C3C','#2ECC71','#F39C12','#9B59B6','#1ABC9C','#E67E22','#3498DB','#E91E63','#00BCD4','#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF'];
$colorMap = [];
foreach ($uniqueBookings as $ev) {
  if (!isset($colorMap[$ev['id']])) {
    $colorMap[$ev['id']] = $eventColors[count($colorMap) % count($eventColors)];
  }
}

$today = date('Y-m-d');
$day = 1;
$startDone = false;
$gridCells = [];
for ($row = 0; $row < 6; $row++) {
  for ($col = 1; $col <= 7; $col++) {
    $cellDay = 0; $isOther = false;
    if (!$startDone) {
      if ($col < $firstDay) { $isOther = true; }
      else { $startDone = true; $cellDay = $day++; }
    } elseif ($day <= $daysInMonth) { $cellDay = $day++; }
    else { $isOther = true; }
    $gridCells[$row][$col] = $isOther ? null : sprintf('%s-%02d-%02d', $year, $month, $cellDay);
  }
  if ($day > $daysInMonth) break;
}

$eventSegments = [];
$seenEvents = [];
foreach ($uniqueBookings as $ev) {
  $eid = $ev['id'];
  if (isset($seenEvents[$eid])) continue;
  $seenEvents[$eid] = true;
  $color = $colorMap[$eid];
  $start = $ev['event_date'];
  $end = $ev['end_date'] ?: $start;
  foreach ($gridCells as $row => $cols) {
    $colStart = null; $colEnd = null;
    foreach ($cols as $col => $ds) {
      if ($ds && $ds >= $start && $ds <= $end) {
        if ($colStart === null) $colStart = $col;
        $colEnd = $col;
      }
    }
    if ($colStart !== null) {
      $eventSegments[$row][] = ['colStart' => $colStart, 'colEnd' => $colEnd, 'event' => $ev, 'color' => $color];
    }
  }
}

$rowLanes = [];
foreach ($eventSegments as $row => $segs) {
  usort($segs, fn($a, $b) => $a['colStart'] <=> $b['colStart'] ?: $b['colEnd'] <=> $a['colEnd']);
  $lanes = [];
  foreach ($segs as $seg) {
    $placed = false;
    for ($li = 0; $li < count($lanes); $li++) {
      $last = end($lanes[$li]);
      if ($last['colEnd'] < $seg['colStart']) {
        $lanes[$li][] = $seg;
        $placed = true; break;
      }
    }
    if (!$placed) {
      $lanes[] = [$seg];
    }
  }
  $rowLanes[$row] = $lanes;
}
?>
    <div class="cal-content">
      <div class="cal-grid-wrap">
        <div class="cal-grid">
          <?php for ($c = 0; $c < 7; $c++): ?>
          <div class="cal-hdr"><?= ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$c] ?></div>
          <?php endfor; ?>
          <?php foreach ($gridCells as $row => $cols): ?>
            <?php foreach ($cols as $col => $dateStr): ?>
              <?php
              $isOther = $dateStr === null;
              $isToday = $dateStr === $today;
              $hasEvent = $dateStr && isset($eventsByDate[$dateStr]);
              $classes = 'day-cell';
              if ($isOther) $classes .= ' other-month';
              if ($isToday) $classes .= ' today';
              if ($hasEvent) $classes .= ' has-event';
              ?>
              <div class="<?= $classes ?>" style="grid-row:<?= $row+2 ?>;grid-column:<?= $col ?>">
                <?php if ($dateStr): ?>
                <div class="day-num<?= $isOther ? ' other' : '' ?><?= $hasEvent ? ' has-event' : '' ?>" onclick="<?= $hasEvent ? "showDayEvents('$dateStr')" : '' ?>"><?= (int)substr($dateStr, 8, 2) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
            <?php if (isset($rowLanes[$row])): ?>
              <?php foreach ($rowLanes[$row] as $laneIdx => $lane): ?>
                <?php foreach ($lane as $seg): ?>
                  <?php
                  $ev = $seg['event'];
                  $topOffset = 28 + $laneIdx * 22;
                  ?>
                  <div class="event-bar" style="grid-row:<?= $row+2 ?>;grid-column:<?= $seg['colStart'] ?> / <?= $seg['colEnd']+1 ?>;background:<?= $seg['color'] ?>;margin-top:<?= $topOffset ?>px;height:20px" onclick="showEvent(<?= htmlspecialchars(json_encode($ev), ENT_QUOTES) ?>)">
                    <span class="bar-dot"></span><?= htmlspecialchars($ev['event_name']) ?>
                  </div>
                <?php endforeach; ?>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ── Schedule Panel ── -->
      <div class="schedule-panel">
        <div class="sp-header">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          My Service Schedule
        </div>
        <div class="sp-body">
          <?php if (empty($scheduleItems)): ?>
            <div class="sp-empty">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
              No services assigned yet.<br>Click an event to select which services you'll serve.
            </div>
          <?php else: ?>
            <?php $prevDate = ''; ?>
            <?php foreach ($scheduleItems as $dateKey => $items): ?>
              <?php
              $dispDate = date('M j, D', strtotime($dateKey));
              $isToday = $dateKey === $today;
              ?>
              <div class="sp-date"><?= $dispDate ?><?= $isToday ? ' — Today' : '' ?></div>
              <?php foreach ($items as $item): ?>
                <div class="sp-card">
                  <div class="sp-event-name"><?= htmlspecialchars($item['event_name']) ?></div>
                  <div class="sp-tags">
                    <?php foreach ($item['services'] as $svc): ?>
                      <span class="sp-tag" onclick="openShiftGrid(<?= $item['id'] ?>, '<?= htmlspecialchars($svc, ENT_QUOTES) ?>')"><?= $deptIcons[$svc] ?? '' ?><?= htmlspecialchars($svc) ?></span>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="shift-overlay" id="shiftOverlay"></div>
  <div class="shift-popup" id="shiftPopup">
    <form method="POST" action="calendar.php?month=<?= $month ?>&year=<?= $year ?>" id="shiftForm">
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
  <div class="popup-overlay" id="popupOverlay"></div>
  <div class="event-popup" id="eventPopup">
    <form method="POST" action="calendar.php?month=<?= $month ?>&year=<?= $year ?>" id="serviceForm">
      <input type="hidden" name="save_services" value="1">
      <input type="hidden" name="booking_id" id="formBookingId" value="">
      <h3 id="popupTitle"></h3>
      <div id="popupBody"></div>
      <div class="svc-section" id="svcSection">
        <div class="svc-label">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          Select services you will serve
        </div>
        <div id="svcCheckboxes"></div>
      </div>
      <div class="popup-actions">
        <button type="submit" class="btn-save" id="btnSave">Save</button>
        <button type="button" class="btn-cancel" onclick="closeEvent()">Cancel</button>
      </div>
    </form>
  </div>

  <script>
    var popup = document.getElementById('eventPopup');
    var overlay = document.getElementById('popupOverlay');
    var allEvents = <?= json_encode($uniqueBookings) ?>;
    var eventsByDate = <?= json_encode($eventsByDate) ?>;
    var userDepts = <?= json_encode($userDepts) ?>;
    var selectionsMap = <?= json_encode($selectionsMap) ?>;
    var takenServicesMap = <?= json_encode($takenServicesMap) ?>;
    var teamByDept = <?= json_encode($teamByDept) ?>;
    var shiftsMap = <?= json_encode($shiftsMap) ?>;
    var deptIcons = <?= json_encode($deptIcons) ?>;

    function showEvent(ev) {
      var svcs = (ev.services || '').split(',').map(function(s) { return s.trim(); }).filter(Boolean);
      var dateRange = ev.event_date + (ev.end_date && ev.end_date !== ev.event_date ? ' — ' + ev.end_date : '');
      document.getElementById('popupTitle').textContent = ev.event_name;
      document.getElementById('popupBody').innerHTML =
        '<div class="row"><span class="lbl">Date</span><span class="val">'+dateRange+'</span></div>' +
        '<div class="row"><span class="lbl">Venue</span><span class="val">'+(ev.venue_name||'—')+'</span></div>' +
        '<div class="row"><span class="lbl">Services</span><span class="val">'+(svcs.join(', ')||'—')+'</span></div>' +
        '<div class="row"><span class="lbl">Status</span><span class="val" style="color:'+(ev.status==='confirmed'?'#6D4AFF':'#f5a623')+'">'+(ev.status.charAt(0).toUpperCase()+ev.status.slice(1))+'</span></div>';

      // Build service checkboxes
      var available = svcs.filter(function(s) { return userDepts.indexOf(s) !== -1; });
      var selected = selectionsMap[ev.id] || [];
      var taken = takenServicesMap[ev.id] || [];
      var cbHtml = '';
      available.forEach(function(svc) {
        var checked = selected.indexOf(svc) !== -1;
        var isTaken = taken.indexOf(svc) !== -1;
        var classes = 'svc-option' + (checked ? ' checked' : '') + (isTaken ? ' taken' : '');
        var disabledAttr = isTaken ? ' disabled' : '';
        var checkedAttr = checked ? ' checked' : '';
        var label = isTaken ? ' (already assigned)' : '';
        cbHtml += '<label class="' + classes + '">' +
          '<input type="checkbox" name="services[]" value="' + svc.replace(/"/g,'&quot;') + '" onchange="this.parentElement.classList.toggle(\'checked\',this.checked)" ' + checkedAttr + disabledAttr + '>' +
          '<span class="svc-icon">' + (deptIcons[svc] || '') + '</span>' +
          '<span class="svc-name">' + svc + '<span class="taken-label">' + label + '</span></span>' +
          '</label>';
      });
      if (available.length === 0) {
        cbHtml = '<div style="font-size:12px;color:#999;padding:6px 0">No services from your departments are included in this event.</div>';
      }
      document.getElementById('svcCheckboxes').innerHTML = cbHtml;
      document.getElementById('formBookingId').value = ev.id;
      var selectableCount = available.filter(function(s) { return taken.indexOf(s) === -1; }).length;
      document.getElementById('btnSave').disabled = selectableCount === 0;

      popup.classList.add('active');
      overlay.classList.add('active');
    }

    function showDayEvents(dateStr) {
      var dayEv = eventsByDate[dateStr] || [];
      if (dayEv.length === 0) return;
      var seen = {};
      dayEv = dayEv.filter(function(e) { if (seen[e.id]) return false; seen[e.id] = true; return true; });
      document.getElementById('popupTitle').textContent = 'Events on ' + dateStr;
      var html = '';
      dayEv.forEach(function(ev, i) {
        var svcs = (ev.services || '').split(',').filter(Boolean).map(function(s) { return s.trim(); }).join(', ');
        var dateRange = ev.event_date + (ev.end_date && ev.end_date !== ev.event_date ? ' — ' + ev.end_date : '');
        var statusColor = ev.status === 'confirmed' ? '#6D4AFF' : '#f5a623';
        html += '<div style="background:#f8f7ff;border-radius:10px;padding:12px 14px;margin-bottom:8px">' +
          '<div style="font-weight:600;font-size:13px;color:#1B1730;margin-bottom:4px">' + (i+1) + '. ' + ev.event_name + '</div>' +
          '<div style="font-size:11px;color:#888;display:flex;flex-wrap:wrap;gap:8px">' +
          '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> ' + dateRange + '</span>' +
          '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> ' + (ev.venue_name||'—') + '</span>' +
          '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg> ' + (svcs||'—') + '</span>' +
          '<span style="color:'+statusColor+';font-weight:600;display:flex;align-items:center;gap:2px"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg> ' + (ev.status.charAt(0).toUpperCase()+ev.status.slice(1)) + '</span>' +
          '</div></div>';
      });
      document.getElementById('svcSection').style.display = 'none';
      document.getElementById('popupBody').innerHTML = html;
      document.getElementById('btnSave').style.display = 'none';
      document.querySelector('.btn-cancel').textContent = 'Close';
      popup.classList.add('active');
      overlay.classList.add('active');
    }

    function closeEvent() {
      popup.classList.remove('active');
      overlay.classList.remove('active');
      var f = document.getElementById('serviceForm');
      if (f) f.reset();
      document.getElementById('svcSection').style.display = '';
      document.getElementById('btnSave').style.display = '';
      document.querySelector('.btn-cancel').textContent = 'Cancel';
    }

    overlay.addEventListener('click', closeEvent);
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        if (shiftPopup.classList.contains('active')) closeShiftGrid();
        else closeEvent();
      }
    });

    /* ── Shift Grid ── */
    var shiftPopup = document.getElementById('shiftPopup');
    var shiftOverlay = document.getElementById('shiftOverlay');

    function openShiftGrid(bookingId, service) {
      var ev = allEvents.find(function(e) { return e.id === bookingId; });
      if (!ev) return;
      var dept = service;
      var groups = teamByDept[dept] || [];
      var start = ev.event_date;
      var end = ev.end_date || start;
      var dates = [];
      function parseDate(s) { var p = s.split('-'); return new Date(+p[0], +p[1]-1, +p[2]); }
      function fmtDate(d) { return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); }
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
        groups.forEach(function(g) {
          var sel = g.group_name === saved ? ' selected' : '';
          html += '<option value="' + g.group_name.replace(/"/g,'&quot;') + '"' + sel + '>' + g.group_name + '</option>';
        });
        html += '</select></td>' +
          '<td class="sg-members" id="sgMembers_' + dateStr.replace(/-/g,'_') + '">' + getMemberNames(groups, saved) + '</td>' +
          '</tr>';
      });
      html += '</table>';
      document.getElementById('shiftBody').innerHTML = html;

      // Add onchange listeners to update members column
      dates.forEach(function(dateStr) {
        var sel = document.querySelector('select[name="shift_group[' + dateStr + ']"]');
        if (sel) {
          sel.addEventListener('change', function() {
            var mid = 'sgMembers_' + dateStr.replace(/-/g,'_');
            document.getElementById(mid).innerHTML = getMemberNames(groups, this.value);
          });
        }
      });

      shiftPopup.classList.add('active');
      shiftOverlay.classList.add('active');
    }

    function getMemberNames(groups, groupName) {
      if (!groupName) return '';
      var found = groups.find(function(g) { return g.group_name === groupName; });
      return found ? '<strong>' + found.members.join(', ') + '</strong>' : '';
    }

    function closeShiftGrid() {
      shiftPopup.classList.remove('active');
      shiftOverlay.classList.remove('active');
    }
    shiftOverlay.addEventListener('click', closeShiftGrid);

    function toggleDept(e) {
      e.preventDefault();
      var toggle = e.currentTarget;
      toggle.classList.toggle('active');
      var sub = toggle.nextElementSibling;
      if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
    }
  </script>
</body>
</html>
<?php ob_end_flush(); ?>
