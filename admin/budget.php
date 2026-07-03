<?php
session_start();
ob_start();

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
  header('Location: login.php');
  exit;
}

$stmt = $pdo->prepare("SELECT id, name, email, role FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin) {
  session_destroy();
  header('Location: login.php');
  exit;
}

$adminName = $_SESSION['admin_name'] ?? $admin['name'];
$adminRole = $_SESSION['admin_role'] ?? $admin['role'];
$roleLabel = $adminRole === 'admin' ? 'Administrator' : 'Staff';
$initials = strtoupper(substr($adminName, 0, 1));

$validDepts = ['Photography','Music','Decoration Design','Itorero','Buffet Service','Master of Ceremony'];
$colors = ['#6D4AFF','#4C6FEF','#1FA366','#F0A93E','#F1495B','#D4A843'];

$tab = $_GET['tab'] ?? 'departments';

$redirectTab = $tab;

// ── POST: Save department budget ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_budget'])) {
  $booking_id = (int)$_POST['booking_id'];
  $dept_percentages = $_POST['dept_pct'] ?? [];

  $pdo->prepare("DELETE FROM budget_allocations WHERE booking_id = ?")->execute([$booking_id]);

  $ins = $pdo->prepare("INSERT INTO budget_allocations (booking_id, department, percentage) VALUES (?, ?, ?)");
  foreach ($dept_percentages as $dept => $pct) {
    $pct = (float)$pct;
    if ($pct > 0) {
      $ins->execute([$booking_id, $dept, $pct]);
    }
  }
  $_SESSION['budget_msg'] = 'Budget allocations saved.';
  header('Location: budget.php?tab=' . urlencode($redirectTab));
  exit;
}

// ── POST: Save team allocation ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_team_allocation'])) {
  $allocation_id = (int)$_POST['allocation_id'];
  $team_pcts = $_POST['team_pct'] ?? [];
  $team_names = $_POST['team_name'] ?? [];

  $pdo->prepare("DELETE FROM team_budget_allocations WHERE allocation_id = ?")->execute([$allocation_id]);

  $ins = $pdo->prepare("INSERT INTO team_budget_allocations (allocation_id, team_name, percentage) VALUES (?, ?, ?)");
  foreach ($team_names as $i => $name) {
    $name = trim($name);
    $pct = (float)($team_pcts[$i] ?? 0);
    if ($name && $pct > 0) {
      $ins->execute([$allocation_id, $name, $pct]);
    }
  }
  $_SESSION['budget_msg'] = 'Team allocations saved.';
  header('Location: budget.php?tab=' . urlencode($redirectTab));
  exit;
}

// ── POST: Save venue costs ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_venue_costs'])) {
  $venue_id = (int)$_POST['venue_id'];
  $rent = (float)($_POST['rent'] ?? 0);
  $electricity = (float)($_POST['electricity'] ?? 0);
  $cleaners = (float)($_POST['cleaners'] ?? 0);
  $capacity = (int)($_POST['capacity'] ?? 0);
  $description = $_POST['description'] ?? '';

  $upd = $pdo->prepare("UPDATE venues SET rent = ?, electricity = ?, cleaners = ?, capacity = ?, description = ? WHERE id = ?");
  $upd->execute([$rent, $electricity, $cleaners, $capacity, $description, $venue_id]);
  $_SESSION['budget_msg'] = 'Venue costs updated.';
  header('Location: budget.php?tab=' . urlencode($redirectTab));
  exit;
}

$flashMsg = $_SESSION['budget_msg'] ?? '';
unset($_SESSION['budget_msg']);

// ── Common data ──
$bookings = $pdo->query("
  SELECT b.*, u.name AS user_name
  FROM bookings b JOIN users u ON b.user_id = u.id
  WHERE b.total_amount > 0
  ORDER BY b.created_at DESC
  LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

$allAllocs = $pdo->query("
  SELECT ba.*, b.total_amount, b.event_name
  FROM budget_allocations ba
  JOIN bookings b ON ba.booking_id = b.id
  ORDER BY ba.booking_id, ba.department
")->fetchAll(PDO::FETCH_ASSOC);

$allocMap = [];
foreach ($allAllocs as $a) {
  $allocMap[$a['booking_id']][] = $a;
}

$allTeamAllocs = $pdo->query("
  SELECT tba.*, ba.department, ba.booking_id
  FROM team_budget_allocations tba
  JOIN budget_allocations ba ON tba.allocation_id = ba.id
  ORDER BY ba.booking_id, ba.department, tba.team_name
")->fetchAll(PDO::FETCH_ASSOC);

$teamAllocMap = [];
foreach ($allTeamAllocs as $t) {
  $teamAllocMap[$t['allocation_id']][] = $t;
}

// ── Learn from admin's past choices ──
$deptAverages = $pdo->query("
  SELECT ba.department,
         ROUND(AVG(ba.percentage), 1) AS avg_pct,
         COUNT(*) AS sample_count
  FROM budget_allocations ba
  JOIN bookings b ON ba.booking_id = b.id
  WHERE b.status IN ('paid','confirmed')
  GROUP BY ba.department
  ORDER BY ba.department
")->fetchAll(PDO::FETCH_ASSOC);

$suggestions = [];
$totalSuggestPct = 0;
foreach ($deptAverages as $d) {
  $suggestions[$d['department']] = [
    'avg_pct' => (float)$d['avg_pct'],
    'count'   => (int)$d['sample_count'],
  ];
  $totalSuggestPct += (float)$d['avg_pct'];
}

$deptsWithData = array_keys($suggestions);
$deptsWithoutData = array_diff($validDepts, $deptsWithData);
if (!empty($deptsWithoutData) && count($deptsWithData) > 0) {
  $remainingPct = max(0, 100 - $totalSuggestPct);
  $equalShare = round($remainingPct / count($deptsWithoutData), 1);
  foreach ($deptsWithoutData as $dept) {
    $suggestions[$dept] = [
      'avg_pct' => $equalShare,
      'count'   => 0,
    ];
  }
}

$teamGroups = [];
$tgStmt = $pdo->query("SELECT DISTINCT department, group_name FROM team_members WHERE group_name != '' ORDER BY department, group_name");
foreach ($tgStmt->fetchAll(PDO::FETCH_ASSOC) as $tg) {
  $teamGroups[$tg['department']][] = $tg['group_name'];
}

// ── Venues data ──
$venues = $pdo->query("SELECT * FROM venues ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// ── Coordination Panel data ──
$coordEvents = $pdo->query("
  SELECT b.*, u.name AS user_name
  FROM bookings b
  JOIN users u ON b.user_id = u.id
  WHERE b.total_amount > 0
  ORDER BY b.event_date ASC
  LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

$today = new DateTime();
$todayStr = $today->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Budget Management — EventEase</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admin.css">
  <style>
    /* ── Budget-specific ── */
    .sub-nav { display: flex; gap: 4px; margin-bottom: 24px; background: var(--card); border-radius: var(--radius-md); padding: 6px; border: 1px solid var(--border); }
    .sub-nav a { flex: 1; text-align: center; padding: 10px 16px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; color: var(--muted); text-decoration: none; transition: all 0.15s; }
    .sub-nav a:hover { color: var(--text); background: var(--bg); }
    .sub-nav a.active { background: var(--accent); color: #fff; box-shadow: 0 4px 12px -4px rgba(109, 74, 255, 0.4); }

    .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
    .stat-box { padding: 20px 22px; }
    .stat-box .label { font-size: 12px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 6px; }
    .stat-box .value { font-size: 24px; font-weight: 700; }
    .stat-box .sub { font-size: 12px; color: var(--muted); margin-top: 2px; }

    .auto-notice { display: flex; align-items: center; gap: 10px; padding: 12px 20px; background: var(--accent-soft); border-radius: var(--radius-sm); margin-bottom: 20px; font-size: 13px; color: var(--text); border: 1px solid #DCD0FF; }
    .auto-notice strong { color: var(--accent); }

    .booking-budget { padding: 24px; margin-bottom: 20px; }
    .booking-budget .bb-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .booking-budget .bb-header h3 { margin: 0; font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .booking-budget .bb-header .bb-total { font-size: 20px; font-weight: 800; color: var(--accent); }
    .booking-budget .bb-header .bb-client { font-size: 13px; color: var(--muted); font-weight: 500; }
    .bb-toggle { background: none; border: 1px solid var(--border); border-radius: 8px; padding: 6px 14px; font-size: 12px; font-weight: 600; color: var(--accent); cursor: pointer; transition: all 0.15s; font-family: inherit; }
    .bb-toggle:hover { background: var(--accent-soft); border-color: var(--accent); }
    .bb-body { display: none; }
    .bb-body.open { display: block; }

    .dept-grid { display: flex; flex-direction: column; gap: 12px; margin-top: 12px; }
    .dept-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; background: #faf9ff; border-radius: var(--radius-sm); border: 1px solid var(--border); }
    .dept-row .dept-name { width: 160px; font-weight: 600; font-size: 13px; flex-shrink: 0; }
    .dept-row .dept-pct { width: 80px; position: relative; }
    .dept-row .dept-pct input { width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-weight: 600; text-align: center; font-family: inherit; outline: none; transition: border-color 0.15s; }
    .dept-row .dept-pct input:focus { border-color: var(--accent); }
    .dept-row .dept-pct input.autofilled { border-color: var(--accent); background: #f0ebff; }
    .dept-row .dept-pct .sug-hint { font-size: 10px; color: var(--accent); text-align: center; margin-top: 3px; cursor: pointer; font-weight: 500; opacity: 0.7; transition: opacity 0.15s; }
    .dept-row .dept-pct .sug-hint:hover { opacity: 1; text-decoration: underline; }
    .dept-row .dept-amount { width: 120px; font-size: 14px; font-weight: 700; color: var(--accent); text-align: right; }
    .dept-row .dept-bar-wrap { flex: 1; min-width: 100px; }
    .dept-row .dept-bar { height: 8px; border-radius: 4px; background: var(--border); overflow: hidden; position: relative; }
    .dept-row .dept-bar .fill { height: 100%; border-radius: 4px; transition: width 0.3s ease; }
    .dept-row .dept-team-btn { background: none; border: 1px solid var(--border); border-radius: 8px; padding: 6px 12px; font-size: 11px; font-weight: 600; color: var(--accent); cursor: pointer; transition: all 0.15s; white-space: nowrap; }
    .dept-row .dept-team-btn:hover { background: var(--accent-soft); }
    .dept-row .dept-team-btn.has-teams { background: var(--accent-soft); border-color: var(--accent); }

    .profit-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; background: var(--gold-soft); border-radius: var(--radius-sm); border: 1px solid #E8D5AA; }
    .profit-row .dept-name { width: 160px; font-weight: 700; font-size: 13px; color: #8B6914; flex-shrink: 0; }
    .profit-row .dept-pct { width: 80px; font-size: 14px; font-weight: 700; text-align: center; color: #8B6914; }
    .profit-row .dept-amount { width: 120px; font-size: 14px; font-weight: 700; color: #8B6914; text-align: right; }
    .profit-row .dept-bar-wrap { flex: 1; min-width: 100px; }
    .profit-row .dept-bar { height: 8px; border-radius: 4px; background: #E8D5AA; overflow: hidden; }
    .profit-row .dept-bar .fill { height: 100%; border-radius: 4px; background: #D4A843; }

    .bb-summary { display: flex; justify-content: flex-end; gap: 40px; margin-top: 16px; padding-top: 14px; border-top: 2px solid var(--border); font-size: 14px; }
    .bb-summary .sum-item { display: flex; gap: 8px; align-items: center; }
    .bb-summary .sum-item .sum-label { color: var(--muted); font-weight: 500; }
    .bb-summary .sum-item .sum-value { font-weight: 700; }
    .bb-summary .sum-item .sum-value.over { color: var(--danger); }
    .bb-summary .sum-item .sum-value.under { color: var(--success); }
    .bb-summary .sum-item .sum-value.exact { color: var(--accent); }

    .bb-actions { display: flex; gap: 10px; margin-top: 16px; justify-content: flex-end; }
    .bb-actions .btn-save { background: var(--accent); color: #fff; border: none; border-radius: 10px; padding: 10px 24px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: background 0.15s; }
    .bb-actions .btn-save:hover { background: #5a3ddb; }
    .bb-actions .btn-clear { background: #fff; color: var(--muted); border: 1px solid var(--border); border-radius: 10px; padding: 10px 24px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: all 0.15s; }
    .bb-actions .btn-clear:hover { border-color: var(--danger); color: var(--danger); }

    .modal-overlay { position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,.45); display: none; align-items: center; justify-content: center; padding: 30px; }
    .modal-overlay.open { display: flex; }
    .modal-box { background: #fff; border-radius: var(--radius-lg); max-width: 560px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 30px 80px rgba(0,0,0,.35); padding: 32px; position: relative; animation: fade .2s ease; }
    .modal-close { position: absolute; top: 16px; right: 18px; background: none; border: none; font-size: 22px; cursor: pointer; color: var(--muted); line-height: 1; }
    .modal-close:hover { color: var(--text); }
    .modal-box h2 { margin: 0 0 4px; font-size: 18px; }
    .modal-box .sub { color: var(--muted); font-size: 13px; margin-bottom: 20px; }
    .modal-box .modal-info { background: var(--accent-soft); padding: 12px 16px; border-radius: var(--radius-sm); margin-bottom: 20px; font-size: 13px; }
    .modal-box .modal-info strong { color: var(--accent); }

    .team-row { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); margin-bottom: 8px; background: #faf9ff; }
    .team-row .team-name { flex: 1; }
    .team-row .team-name input { width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-family: inherit; outline: none; }
    .team-row .team-name input:focus { border-color: var(--accent); }
    .team-row .team-pct { width: 80px; }
    .team-row .team-pct input { width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-weight: 600; text-align: center; font-family: inherit; outline: none; }
    .team-row .team-pct input:focus { border-color: var(--accent); }
    .team-row .team-amount { width: 100px; font-size: 13px; font-weight: 700; color: var(--accent); text-align: right; }
    .team-row .team-remove { background: none; border: none; color: var(--danger); font-size: 18px; cursor: pointer; padding: 0 4px; line-height: 1; }
    .team-row .team-remove:hover { opacity: .7; }
    .team-row .team-bar-wrap { width: 60px; }
    .team-row .team-bar { height: 6px; border-radius: 3px; background: var(--border); overflow: hidden; }
    .team-row .team-bar .fill { height: 100%; border-radius: 3px; background: var(--accent); transition: width .2s; }

    .add-team-btn { background: none; border: 1px dashed var(--accent); border-radius: 8px; padding: 10px; width: 100%; font-size: 13px; font-weight: 600; color: var(--accent); cursor: pointer; transition: all 0.15s; font-family: inherit; }
    .add-team-btn:hover { background: var(--accent-soft); }

    .modal-team-total { display: flex; justify-content: flex-end; gap: 12px; padding: 12px 0; margin-top: 8px; border-top: 2px solid var(--border); font-size: 14px; font-weight: 700; }
    .modal-team-total .tt-label { color: var(--muted); }
    .modal-team-total .tt-value.exact { color: var(--success); }
    .modal-team-total .tt-value.over { color: var(--danger); }
    .modal-team-total .tt-value.under { color: var(--warning); }

    .modal-actions { display: flex; gap: 10px; margin-top: 16px; justify-content: flex-end; }
    .modal-actions .btn-save-teams { background: var(--accent); color: #fff; border: none; border-radius: 10px; padding: 10px 24px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
    .modal-actions .btn-save-teams:hover { background: #5a3ddb; }
    .modal-actions .btn-cancel-teams { background: #fff; color: var(--muted); border: 1px solid var(--border); border-radius: 10px; padding: 10px 24px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
    .modal-actions .btn-cancel-teams:hover { background: #f5f5f5; }

    .empty-state { text-align: center; padding: 60px 20px; color: var(--muted); }
    .empty-state .big-icon { font-size: 48px; margin-bottom: 12px; opacity: .3; }
    .empty-state h3 { font-size: 18px; color: var(--text); margin-bottom: 6px; }
    .empty-state p { font-size: 13px; }

    .tag { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 12px; background: var(--accent-soft); color: var(--accent); margin: 1px; }

    .vc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
    .vc-card { padding: 24px; }
    .vc-card .vc-name { font-size: 18px; font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
    .vc-card .vc-capacity { font-size: 12px; color: var(--muted); margin-bottom: 18px; }
    .vc-card .vc-cost-row { display: flex; align-items: center; gap: 14px; padding: 10px 0; border-bottom: 1px solid var(--border); }
    .vc-card .vc-cost-row:last-of-type { border-bottom: none; }
    .vc-card .vc-cost-row label { font-weight: 600; font-size: 13px; min-width: 100px; color: var(--text); }
    .vc-card .vc-cost-row input { flex: 1; padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-weight: 600; font-family: inherit; outline: none; background: #faf9ff; text-align: right; }
    .vc-card .vc-cost-row input:focus { border-color: var(--accent); background: #fff; }
    .vc-card .vc-cost-row .vc-dollar { font-size: 13px; color: var(--muted); font-weight: 600; }
    .vc-card .vc-total { display: flex; align-items: center; justify-content: space-between; padding: 12px 0 4px; margin-top: 6px; border-top: 2px solid var(--accent); }
    .vc-card .vc-total .vc-total-label { font-weight: 700; font-size: 14px; color: var(--accent); }
    .vc-card .vc-total .vc-total-value { font-size: 20px; font-weight: 800; color: var(--accent); }
    .vc-card .vc-save-btn { width: 100%; margin-top: 14px; background: var(--accent); color: #fff; border: none; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; transition: background 0.15s; }
    .vc-card .vc-save-btn:hover { background: #5a3ddb; }
    .vc-card .vc-desc-input { width: 100%; padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 12px; font-family: inherit; outline: none; background: #faf9ff; resize: vertical; min-height: 36px; margin-bottom: 10px; }
    .vc-card .vc-desc-input:focus { border-color: var(--accent); background: #fff; }
    .vc-card .vc-cap-input { width: 80px; padding: 6px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 12px; font-weight: 600; font-family: inherit; outline: none; background: #faf9ff; text-align: center; }

    .cp-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
    .cp-stat-box { padding: 18px 22px; }
    .cp-stat-box .cps-label { font-size: 11px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px; }
    .cp-stat-box .cps-value { font-size: 22px; font-weight: 700; }
    .cp-stat-box .cps-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }

    .cp-event-grid { display: flex; flex-direction: column; gap: 16px; }
    .cp-event-card { padding: 20px 24px; }
    .cp-event-card .cpe-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; flex-wrap: wrap; gap: 8px; }
    .cp-event-card .cpe-header .cpe-left { display: flex; align-items: center; gap: 12px; }
    .cp-event-card .cpe-header .cpe-left h3 { margin: 0; font-size: 15px; font-weight: 700; }
    .cp-event-card .cpe-header .cpe-left .cpe-meta { font-size: 12px; color: var(--muted); }
    .cp-event-card .cpe-header .cpe-right { display: flex; align-items: center; gap: 12px; }
    .cp-event-card .cpe-header .cpe-total { font-size: 18px; font-weight: 800; color: var(--accent); }

    .cp-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .cp-badge.waiting { background: var(--accent-blue-soft); color: var(--accent-blue); }
    .cp-badge.ongoing { background: var(--success-soft); color: var(--success); }
    .cp-badge.happened { background: #F0F0F5; color: #999; }

    .cp-income-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px; }
    .cp-inc-card { padding: 14px 16px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: #faf9ff; }
    .cp-inc-card .cp-inc-title { font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 4px; }
    .cp-inc-card .cp-inc-amount { font-size: 16px; font-weight: 700; }
    .cp-inc-card .cp-inc-pct { font-size: 11px; color: var(--muted); }

    .cp-team-list { margin-top: 6px; }
    .cp-team-item { display: flex; align-items: center; gap: 8px; padding: 4px 0; font-size: 12px; }
    .cp-team-item .cti-name { color: var(--muted); }
    .cp-team-item .cti-amt { font-weight: 600; margin-left: auto; }
    .cp-team-item .cti-bar { width: 40px; height: 4px; border-radius: 2px; background: var(--border); overflow: hidden; }
    .cp-team-item .cti-bar .cti-fill { height: 100%; border-radius: 2px; }

    .cp-profit-row { display: flex; align-items: center; gap: 16px; margin-top: 10px; padding: 12px 16px; background: var(--gold-soft); border-radius: var(--radius-sm); border: 1px solid #E8D5AA; }
    .cp-profit-row .cpp-label { font-weight: 600; font-size: 13px; color: #8B6914; }
    .cp-profit-row .cpp-value { font-size: 15px; font-weight: 700; color: #8B6914; margin-left: auto; }
    .cp-profit-row .cpp-sub { font-size: 11px; color: #B8964A; }

    @media(max-width:1100px) {
      .stats-row, .cp-stats { grid-template-columns: repeat(2, 1fr); }
      .cp-income-grid { grid-template-columns: 1fr; }
    }
    @media(max-width:820px) {
      .stats-row, .cp-stats { grid-template-columns: 1fr; }
      .dept-row { flex-wrap: wrap; }
      .dept-row .dept-name { width: 100%; }
      .dept-row .dept-bar-wrap { width: 100%; order: 10; }
      .sub-nav { flex-direction: column; }
      .vc-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="app">
    <div class="sidebar">
      <div class="brand"><span class="dot">✦</span> EventEase</div>
      <a href="index.php?page=dashboard" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
        Dashboard
      </a>
      <a href="index.php?page=dashboard&tab=request" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Request
      </a>
      <a href="index.php?page=dashboard&tab=service" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Service
      </a>
      <a href="index.php?page=dashboard&tab=departments" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Departments
      </a>
      <a href="budget.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        Budget
      </a>
      <a href="index.php?page=dashboard&tab=invoice" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
        Invoice
      </a>
      <a href="index.php?page=dashboard&tab=report" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
        Report
      </a>
      <div class="sidebar-footer">
        <b><?= htmlspecialchars($adminName) ?></b>
        <?= htmlspecialchars($roleLabel) ?>
        <div style="margin-top:10px"><a href="index.php?logout=1" style="color:var(--danger);font-size:12px;text-decoration:none;font-weight:600">Logout</a></div>
      </div>
    </div>

    <div class="main">
      <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
      <div class="topbar">
        <h1>Budget Management</h1>
        <div class="profile">
          <div class="info">
            <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
            <div class="name"><?= htmlspecialchars($adminName) ?></div>
          </div>
          <div class="avatar"><?= htmlspecialchars($initials) ?></div>
        </div>
      </div>

      <?php if ($flashMsg): ?>
      <div class="flash-msg"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> <?= htmlspecialchars($flashMsg) ?></div>
      <?php endif; ?>

      <!-- ── Sub Navigation ── -->
      <div class="sub-nav">
        <a href="budget.php?tab=departments" class="<?= $tab === 'departments' ? 'active' : '' ?>">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:4px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          Department Management
        </a>
        <a href="budget.php?tab=venues" class="<?= $tab === 'venues' ? 'active' : '' ?>">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:4px"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          Venue Costs
        </a>
        <a href="budget.php?tab=coordination" class="<?= $tab === 'coordination' ? 'active' : '' ?>">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:4px"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
          Coordination Panel
        </a>
      </div>

      <!-- ════════════════════════════════════════════════ -->
      <!-- TAB: Department Management                     -->
      <!-- ════════════════════════════════════════════════ -->
      <?php if ($tab === 'departments'): ?>

      <?php
      $totalBudget = array_sum(array_column($bookings, 'total_amount'));
      $totalAllocated = 0;
      foreach ($allAllocs as $a) { $totalAllocated += $a['percentage'] / 100 * ($a['total_amount']); }
      $eventsWithBudget = count($bookings);
      $eventsWithAlloc = count($allocMap);
      $learnedCount = count(array_filter($suggestions, fn($s) => $s['count'] > 0));
      ?>
      <div class="stats-row">
        <div class="card stat-box"><div class="label">Total Event Budget</div><div class="value">$<?= number_format($totalBudget, 2) ?></div><div class="sub">Across <?= $eventsWithBudget ?> events</div></div>
        <div class="card stat-box"><div class="label">Allocated to Departments</div><div class="value">$<?= number_format($totalAllocated, 2) ?></div><div class="sub"><?= $eventsWithAlloc ?> events have allocations</div></div>
        <div class="card stat-box"><div class="label">Unallocated</div><div class="value">$<?= number_format($totalBudget - $totalAllocated, 2) ?></div><div class="sub"><?= $eventsWithBudget - $eventsWithAlloc ?> events need setup</div></div>
        <div class="card stat-box"><div class="label">Smart Fill Active</div><div class="value"><?= $learnedCount ?>/6</div><div class="sub">Departments learned from past data</div></div>
      </div>

      <?php if ($learnedCount > 0): ?>
      <div class="auto-notice">
        <span style="font-size:20px">🧠</span>
        <span>The system has learned from your past allocations. Unfilled events will be <strong>auto-filled</strong> with typical percentages when you open them. You can adjust any value before saving.</span>
      </div>
      <?php endif; ?>

      <?php if (empty($bookings)): ?>
      <div class="card empty-state">
        <div class="big-icon">💰</div>
        <h3>No events with budget yet</h3>
        <p>Events with a total amount will appear here for budget allocation.</p>
      </div>
      <?php else: ?>
        <?php foreach ($bookings as $bk):
          $bid = $bk['id'];
          $total = (float)$bk['total_amount'];
          $existingAllocs = $allocMap[$bid] ?? [];
          $usedPct = array_sum(array_column($existingAllocs, 'percentage'));
          $profitPct = max(0, 100 - $usedPct);
          $totalAssignedPct = $usedPct + $profitPct;
          $isComplete = abs($totalAssignedPct - 100) < 0.01;
          $isEmpty = empty($existingAllocs);
        ?>
        <div class="card booking-budget" data-booking-id="<?= $bid ?>">
          <div class="bb-header">
            <div>
              <h3>
                <span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:var(--accent-soft);color:var(--accent);font-size:14px">#<?= $bid ?></span>
                <?= htmlspecialchars($bk['event_name'] ?: $bk['event_type'] ?: 'Event #'.$bid) ?>
              </h3>
              <div class="bb-client"><?= htmlspecialchars($bk['user_name']) ?> &middot; <?= $bk['event_date'] ? date('M d, Y', strtotime($bk['event_date'])) : '—' ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px">
              <div class="bb-total">$<?= number_format($total, 2) ?></div>
              <button class="bb-toggle" onclick="toggleBudget(this, <?= $isEmpty ? 'true' : 'false' ?>)"><?= $existingAllocs ? 'Edit Allocation' : 'Allocate Budget' ?></button>
            </div>
          </div>

          <?php if ($existingAllocs): ?>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
            <?php foreach ($existingAllocs as $ei => $ea): ?>
              <span class="tag" style="background:<?= $colors[$ei % count($colors)] ?>15;color:<?= $colors[$ei % count($colors)] ?>;border:1px solid<?= $colors[$ei % count($colors)] ?>30">
                <?= htmlspecialchars($ea['department']) ?>: <?= number_format($ea['percentage'], 1) ?>%
              </span>
            <?php endforeach; ?>
            <?php if ($profitPct > 0): ?>
              <span class="tag" style="background:var(--gold-soft);color:#8B6914;border:1px solid #E8D5AA">Profit: <?= number_format($profitPct, 1) ?>%</span>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <div class="bb-body">
            <form method="POST" onsubmit="return validateBudget(this)">
              <input type="hidden" name="save_budget" value="1">
              <input type="hidden" name="booking_id" value="<?= $bid ?>">

              <div class="dept-grid" data-total="<?= $total ?>">
                <?php foreach ($validDepts as $di => $dept):
                  $alloc = null;
                  foreach ($existingAllocs as $ea) {
                    if ($ea['department'] === $dept) { $alloc = $ea; break; }
                  }
                  $pct = $alloc ? (float)$alloc['percentage'] : 0;
                  $sug = $suggestions[$dept] ?? null;
                  $sugVal = $sug ? $sug['avg_pct'] : 0;
                  if ($isEmpty && $sug && $sug['count'] > 0) {
                    $pct = $sugVal;
                  }
                  $amount = $total * $pct / 100;
                  $ci = $di % count($colors);
                  $hasTeams = isset($teamAllocMap[$alloc['id'] ?? 0]) && count($teamAllocMap[$alloc['id'] ?? 0]) > 0;
                  $isPrefilled = $isEmpty && $sug && $sug['count'] > 0;
                ?>
                <div class="dept-row">
                  <div class="dept-name">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:<?= $colors[$ci] ?>;margin-right:6px"></span>
                    <?= htmlspecialchars($dept) ?>
                  </div>
                  <div class="dept-pct">
                    <input type="number" name="dept_pct[<?= htmlspecialchars($dept) ?>]" class="dept-pct-input"
                      value="<?= number_format($pct, 1) ?>" min="0" max="100" step="0.1"
                      data-color="<?= $colors[$ci] ?>"
                      data-suggest="<?= number_format($sugVal, 1) ?>"
                      oninput="updateDept(this)">
                    <?php if ($isEmpty && $sug && $sug['count'] === 0): ?>
                    <div class="sug-hint" onclick="this.parentElement.querySelector('input').value='<?= $sugVal ?>';updateDept(this.parentElement.querySelector('input'));this.style.display='none'">
                      fill <?= number_format($sugVal, 1) ?>%
                    </div>
                    <?php endif; ?>
                  </div>
                  <div class="dept-amount dept-amount-display">$<?= number_format($amount, 2) ?></div>
                  <div class="dept-bar-wrap">
                    <div class="dept-bar"><div class="fill" style="width:<?= $pct ?>%;background:<?= $colors[$ci] ?>"></div></div>
                  </div>
                  <?php if ($alloc): ?>
                  <button type="button" class="dept-team-btn<?= $hasTeams ? ' has-teams' : '' ?>" onclick="openTeamModal(<?= $alloc['id'] ?>, '<?= htmlspecialchars($dept, ENT_QUOTES) ?>', <?= $total ?>, <?= $pct ?>)">
                    Teams <?= $hasTeams ? '(' . count($teamAllocMap[$alloc['id']]) . ')' : '' ?>
                  </button>
                  <?php else: ?>
                  <button type="button" class="dept-team-btn" disabled style="opacity:0.4">Teams</button>
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <div class="profit-row">
                  <div class="dept-name">🏢 Company Profit</div>
                  <div class="dept-pct" id="profit-pct-<?= $bid ?>"><?= number_format($profitPct, 1) ?>%</div>
                  <div class="dept-amount" id="profit-amount-<?= $bid ?>">$<?= number_format($total * $profitPct / 100, 2) ?></div>
                  <div class="dept-bar-wrap">
                    <div class="dept-bar"><div class="fill" style="width:<?= $profitPct ?>%"></div></div>
                  </div>
                  <div style="width:70px"></div>
                </div>
              </div>

              <div class="bb-summary">
                <div class="sum-item">
                  <span class="sum-label">Allocated:</span>
                  <span class="sum-value" id="allocated-sum-<?= $bid ?>">$<?= number_format($total * $usedPct / 100, 2) ?></span>
                </div>
                <div class="sum-item">
                  <span class="sum-label">Profit:</span>
                  <span class="sum-value" id="profit-sum-<?= $bid ?>">$<?= number_format($total * $profitPct / 100, 2) ?></span>
                </div>
                <div class="sum-item">
                  <span class="sum-label">Total:</span>
                  <span class="sum-value <?= $isComplete ? 'exact' : ($totalAssignedPct > 100 ? 'over' : 'under') ?>" id="total-sum-<?= $bid ?>">
                    <?= number_format($totalAssignedPct, 1) ?>% / 100%
                  </span>
                </div>
              </div>

              <div class="bb-actions">
                <button type="button" class="btn-clear" onclick="clearForm(this)">Clear</button>
                <button type="submit" class="btn-save">Save Allocations</button>
              </div>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <!-- ════════════════════════════════════════════════ -->
      <!-- TAB: Venue Costs                               -->
      <!-- ════════════════════════════════════════════════ -->
      <?php elseif ($tab === 'venues'): ?>

      <div style="margin-bottom:16px">
        <p style="font-size:13px;color:var(--muted)">Set the cost breakdown for each venue. Clients will see these costs when making a booking.</p>
      </div>

      <div class="vc-grid">
        <?php if (empty($venues)): ?>
        <div class="card empty-state" style="grid-column:1/-1">
          <div class="big-icon">🏛️</div>
          <h3>No venues found</h3>
          <p>Venues will appear here once added to the database.</p>
        </div>
        <?php else: ?>
          <?php foreach ($venues as $v):
            $vId = $v['id'];
            $vRent = (float)$v['rent'];
            $vElec = (float)$v['electricity'];
            $vClean = (float)$v['cleaners'];
            $vTotal = $vRent + $vElec + $vClean;
          ?>
          <div class="card vc-card">
            <form method="POST">
              <input type="hidden" name="save_venue_costs" value="1">
              <input type="hidden" name="venue_id" value="<?= $vId ?>">

              <div class="vc-name">
                <span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;background:var(--accent-soft);color:var(--accent);font-size:16px">#<?= $vId ?></span>
                <?= htmlspecialchars($v['name']) ?>
              </div>

              <div class="vc-capacity">
                Capacity:
                <input type="number" name="capacity" value="<?= (int)$v['capacity'] ?>" min="0" class="vc-cap-input">
                guests
              </div>

              <textarea name="description" class="vc-desc-input" placeholder="Venue description…"><?= htmlspecialchars($v['description'] ?? '') ?></textarea>

              <div class="vc-cost-row">
                <label>🏢 Rent</label>
                <span class="vc-dollar">$</span>
                <input type="number" name="rent" value="<?= number_format($vRent, 2) ?>" min="0" step="0.01" class="vc-cost-input" data-target="total-<?= $vId ?>">
              </div>

              <div class="vc-cost-row">
                <label>⚡ Electricity</label>
                <span class="vc-dollar">$</span>
                <input type="number" name="electricity" value="<?= number_format($vElec, 2) ?>" min="0" step="0.01" class="vc-cost-input" data-target="total-<?= $vId ?>">
              </div>

              <div class="vc-cost-row">
                <label>🧹 Cleaners</label>
                <span class="vc-dollar">$</span>
                <input type="number" name="cleaners" value="<?= number_format($vClean, 2) ?>" min="0" step="0.01" class="vc-cost-input" data-target="total-<?= $vId ?>">
              </div>

              <div class="vc-total">
                <span class="vc-total-label">Total Venue Price</span>
                <span class="vc-total-value" id="total-<?= $vId ?>">$<?= number_format($vTotal, 2) ?></span>
              </div>

              <button type="submit" class="vc-save-btn">Save Venue Costs</button>
            </form>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- ════════════════════════════════════════════════ -->
      <!-- TAB: Coordination Panel                         -->
      <!-- ════════════════════════════════════════════════ -->
      <?php elseif ($tab === 'coordination'): ?>

      <?php
      $cpTotalBudget = 0;
      $cpTotalDeptIncome = 0;
      $cpTotalProfit = 0;
      $cpEventStatuses = ['waiting' => 0, 'ongoing' => 0, 'happened' => 0];

      foreach ($coordEvents as $ev) {
        $total = (float)$ev['total_amount'];
        $cpTotalBudget += $total;
        $eAllocs = $allocMap[$ev['id']] ?? [];
        $usedPct = array_sum(array_column($eAllocs, 'percentage'));
        $profitPct = max(0, 100 - $usedPct);
        $deptIncome = $total * $usedPct / 100;
        $profitAmt = $total * $profitPct / 100;
        $cpTotalDeptIncome += $deptIncome;
        $cpTotalProfit += $profitAmt;

        $ed = $ev['event_date'];
        $endD = $ev['end_date'] ?? $ed;
        if ($todayStr > $endD) {
          $cpEventStatuses['happened']++;
        } elseif ($todayStr >= $ed && $todayStr <= $endD) {
          $cpEventStatuses['ongoing']++;
        } else {
          $cpEventStatuses['waiting']++;
        }
      }
      ?>

      <div class="cp-stats">
        <div class="card cp-stat-box"><div class="cps-label">Total Budget</div><div class="cps-value">$<?= number_format($cpTotalBudget, 2) ?></div><div class="cps-sub">All events</div></div>
        <div class="card cp-stat-box"><div class="cps-label">Dept Income</div><div class="cps-value">$<?= number_format($cpTotalDeptIncome, 2) ?></div><div class="cps-sub">Allocated to departments</div></div>
        <div class="card cp-stat-box"><div class="cps-label">Company Profit</div><div class="cps-value" style="color:var(--success)">$<?= number_format($cpTotalProfit, 2) ?></div><div class="cps-sub">Net company revenue</div></div>
      </div>

      <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap">
        <span class="cp-badge waiting">⏳ Waiting: <?= $cpEventStatuses['waiting'] ?></span>
        <span class="cp-badge ongoing">▶ On Going: <?= $cpEventStatuses['ongoing'] ?></span>
        <span class="cp-badge happened">✓ Happened: <?= $cpEventStatuses['happened'] ?></span>
      </div>

      <div class="cp-event-grid">
        <?php if (empty($coordEvents)): ?>
        <div class="card empty-state">
          <div class="big-icon">📊</div>
          <h3>No events to coordinate</h3>
          <p>Events with a total amount will appear here with their income breakdown.</p>
        </div>
        <?php else: ?>
          <?php foreach ($coordEvents as $ev):
            $total = (float)$ev['total_amount'];
            $eAllocs = $allocMap[$ev['id']] ?? [];
            $usedPct = array_sum(array_column($eAllocs, 'percentage'));
            $profitPct = max(0, 100 - $usedPct);
            $profitAmt = $total * $profitPct / 100;
            $netProfit = $profitAmt;

            $ed = $ev['event_date'];
            $endD = $ev['end_date'] ?? $ed;
            if ($todayStr > $endD) {
              $status = 'happened';
              $statusLabel = '✓ Happened';
            } elseif ($todayStr >= $ed && $todayStr <= $endD) {
              $status = 'ongoing';
              $statusLabel = '▶ On Going';
            } else {
              $status = 'waiting';
              $statusLabel = '⏳ Waiting';
            }
          ?>
          <div class="card cp-event-card">
            <div class="cpe-header">
              <div class="cpe-left">
                <span class="cp-badge <?= $status ?>"><?= $statusLabel ?></span>
                <div>
                  <h3><?= htmlspecialchars($ev['event_name'] ?: $ev['event_type'] ?: 'Event #'.$ev['id']) ?></h3>
                  <div class="cpe-meta">
                    <?= htmlspecialchars($ev['user_name']) ?> &middot;
                    <?= $ev['venue_name'] ? htmlspecialchars($ev['venue_name']) . ' &middot; ' : '' ?>
                    <?= date('M d, Y', strtotime($ev['event_date'])) ?>
                    <?= $ev['end_date'] && $ev['end_date'] !== $ev['event_date'] ? ' — ' . date('M d, Y', strtotime($ev['end_date'])) : '' ?>
                  </div>
                </div>
              </div>
              <div class="cpe-right">
                <div class="cpe-total">$<?= number_format($total, 2) ?></div>
              </div>
            </div>

            <div class="cp-income-grid">
              <?php foreach ($eAllocs as $ei => $ea):
                $deptAmt = $total * (float)$ea['percentage'] / 100;
                $ci = $ei % count($colors);
              ?>
              <div class="cp-inc-card" style="border-left-color:<?= $colors[$ci] ?>;border-left-width:3px">
                <div class="cp-inc-title" style="color:<?= $colors[$ci] ?>"><?= htmlspecialchars($ea['department']) ?></div>
                <div class="cp-inc-amount" style="color:<?= $colors[$ci] ?>">$<?= number_format($deptAmt, 2) ?></div>
                <div class="cp-inc-pct"><?= number_format((float)$ea['percentage'], 1) ?>% of budget</div>

                <?php $teams = $teamAllocMap[$ea['id']] ?? []; ?>
                <?php if (!empty($teams)): ?>
                <div class="cp-team-list">
                  <?php foreach ($teams as $t):
                    $teamAmt = $total * (float)$t['percentage'] / 100;
                  ?>
                  <div class="cp-team-item">
                    <span class="cti-name"><?= htmlspecialchars($t['team_name']) ?></span>
                    <div class="cti-bar"><div class="cti-fill" style="width:<?= $t['percentage'] ?>%;background:<?= $colors[$ci] ?>"></div></div>
                    <span class="cti-amt">$<?= number_format($teamAmt, 2) ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="cp-profit-row">
              <span class="cpp-label">🏢 Company Profit</span>
              <span class="cpp-value">$<?= number_format($profitAmt, 2) ?></span>
              <span class="cpp-sub"><?= number_format($profitPct, 1) ?>% of budget</span>
            </div>

            <div class="cp-profit-row" style="margin-top:8px">
              <span class="cpp-label">🏢 Net Company <?= $status === 'happened' ? 'Revenue' : ($status === 'ongoing' ? 'Projected' : 'Estimate') ?></span>
              <span class="cpp-value" style="<?= $netProfit >= 0 ? '' : 'color:var(--danger)' ?>">$<?= number_format($netProfit, 2) ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php endif; ?>
      <!-- ── End tab content ── -->
    </div>
  </div>

  <!-- ── Team Allocation Modal ── -->
  <div class="modal-overlay" id="teamModal">
    <div class="modal-box">
      <button class="modal-close" onclick="closeTeamModal()">×</button>
      <h2 id="teamModalTitle">Team Allocation</h2>
      <div class="sub" id="teamModalSub">Distribute the department budget among teams</div>
      <div class="modal-info" id="teamModalInfo"></div>
      <form method="POST" id="teamForm" onsubmit="return validateTeamForm()">
        <input type="hidden" name="save_team_allocation" value="1">
        <input type="hidden" name="allocation_id" id="teamAllocationId" value="">
        <div id="teamRows"></div>
        <button type="button" class="add-team-btn" onclick="addTeamRow()">+ Add Team</button>
        <div class="modal-team-total">
          <span class="tt-label">Total:</span>
          <span class="tt-value" id="teamTotalPct">0% / 100%</span>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-cancel-teams" onclick="closeTeamModal()">Cancel</button>
          <button type="submit" class="btn-save-teams">Save Team Allocations</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    var teamAllocMap = <?= json_encode($teamAllocMap) ?>;
    var teamGroups = <?= json_encode($teamGroups) ?>;
    var validDepts = <?= json_encode($validDepts) ?>;
    var suggestions = <?= json_encode($suggestions) ?>;
    var currentTab = <?= json_encode($tab) ?>;

    function toggleBudget(btn, isNew) {
      var body = btn.closest('.booking-budget').querySelector('.bb-body');
      body.classList.toggle('open');
      btn.textContent = body.classList.contains('open') ? 'Close' : (btn.textContent.includes('Edit') ? 'Edit Allocation' : 'Allocate Budget');
    }

    function updateDept(input) {
      var row = input.closest('.dept-row');
      var total = parseFloat(input.closest('.dept-grid').getAttribute('data-total')) || 0;
      var pct = parseFloat(input.value) || 0;
      var amount = total * pct / 100;
      var amountDisplay = row.querySelector('.dept-amount-display');
      var fill = row.querySelector('.dept-bar .fill');
      var color = input.getAttribute('data-color');

      amountDisplay.textContent = '$' + amount.toFixed(2);
      fill.style.width = pct + '%';
      fill.style.background = color;

      updateSummary(input);
    }

    function updateSummary(input) {
      var grid = input.closest('.dept-grid');
      var bookingCard = input.closest('.booking-budget');
      var total = parseFloat(grid.getAttribute('data-total')) || 0;
      var inputs = grid.querySelectorAll('.dept-pct-input');
      var totalPct = 0;

      inputs.forEach(function(inp) {
        totalPct += parseFloat(inp.value) || 0;
      });

      var profitPct = Math.max(0, 100 - totalPct);
      var allocatedAmount = total * totalPct / 100;
      var profitAmount = total * profitPct / 100;

      var bid = bookingCard.querySelector('input[name="booking_id"]').value;
      document.getElementById('profit-pct-' + bid).textContent = profitPct.toFixed(1) + '%';
      document.getElementById('profit-amount-' + bid).textContent = '$' + profitAmount.toFixed(2);
      document.getElementById('allocated-sum-' + bid).textContent = '$' + allocatedAmount.toFixed(2);
      document.getElementById('profit-sum-' + bid).textContent = '$' + profitAmount.toFixed(2);

      var totalEl = document.getElementById('total-sum-' + bid);
      var totalAssigned = totalPct + profitPct;
      totalEl.textContent = totalAssigned.toFixed(1) + '% / 100%';
      totalEl.className = 'sum-value';
      if (Math.abs(totalAssigned - 100) < 0.01) {
        totalEl.classList.add('exact');
      } else if (totalAssigned > 100) {
        totalEl.classList.add('over');
      } else {
        totalEl.classList.add('under');
      }

      var profitFill = bookingCard.querySelector('.profit-row .dept-bar .fill');
      if (profitFill) profitFill.style.width = profitPct + '%';
    }

    function clearForm(btn) {
      if (!confirm('Clear all department percentages?')) return;
      var form = btn.closest('form');
      var inputs = form.querySelectorAll('.dept-pct-input');
      inputs.forEach(function(inp) {
        inp.value = '0.0';
        updateDept(inp);
      });
    }

    function validateBudget(form) {
      var inputs = form.querySelectorAll('.dept-pct-input');
      var total = 0;
      inputs.forEach(function(inp) { total += parseFloat(inp.value) || 0; });
      if (total > 100) {
        alert('Department allocations exceed 100%. Please adjust the percentages.');
        return false;
      }
      return true;
    }

    var teamRowIndex = 0;
    var teamModalDeptPct = 0;

    function openTeamModal(allocationId, deptName, totalBudget, deptPct) {
      teamModalDeptPct = deptPct;
      var deptAmount = totalBudget * deptPct / 100;

      document.getElementById('teamAllocationId').value = allocationId;
      document.getElementById('teamModalTitle').textContent = deptName + ' — Team Allocation';
      document.getElementById('teamModalSub').textContent = 'Distribute ' + deptPct.toFixed(1) + '% ($' + deptAmount.toFixed(2) + ') among teams';
      document.getElementById('teamModalInfo').innerHTML =
        '<strong>$' + deptAmount.toFixed(2) + '</strong> available to allocate (' + deptPct.toFixed(1) + '% of total event budget)';

      var container = document.getElementById('teamRows');
      container.innerHTML = '';

      var existing = teamAllocMap[allocationId] || [];
      teamRowIndex = 0;

      if (existing.length > 0) {
        existing.forEach(function(t) {
          addTeamRow(t.team_name, t.percentage);
        });
      } else {
        var availGroups = teamGroups[deptName] || [];
        if (availGroups.length > 0) {
          var equalPct = (deptPct / availGroups.length).toFixed(1);
          availGroups.forEach(function(g) {
            addTeamRow(g, parseFloat(equalPct));
          });
        } else {
          addTeamRow('', 0);
        }
      }

      updateTeamTotal();
      document.getElementById('teamModal').classList.add('open');
    }

    function addTeamRow(name, pct) {
      var container = document.getElementById('teamRows');
      var row = document.createElement('div');
      row.className = 'team-row';
      row.dataset.index = teamRowIndex;
      var pctVal = pct || 0;
      row.innerHTML =
        '<div class="team-name"><input type="text" name="team_name[]" placeholder="Team name" value="' + (name ? name.replace(/"/g,'&quot;') : '') + '"></div>' +
        '<div class="team-pct"><input type="number" name="team_pct[]" class="team-pct-input" value="' + pctVal.toFixed(1) + '" min="0" step="0.1" oninput="updateTeamRow(this)"></div>' +
        '<div class="team-amount team-amount-display">$' + (pctVal > 0 ? (pctVal * (1/teamModalDeptPct) * 100).toFixed(2) : '0.00') + '</div>' +
        '<div class="team-bar-wrap"><div class="team-bar"><div class="fill" style="width:' + pctVal + '%"></div></div></div>' +
        '<button type="button" class="team-remove" onclick="removeTeamRow(this)">×</button>';
      container.appendChild(row);
      teamRowIndex++;
    }

    function updateTeamRow(input) {
      var row = input.closest('.team-row');
      var pct = parseFloat(input.value) || 0;
      var fill = row.querySelector('.team-bar .fill');
      var amtDisplay = row.querySelector('.team-amount-display');

      fill.style.width = pct + '%';

      var deptPct = teamModalDeptPct || 0;
      if (deptPct > 0) {
        var shareOfDept = (pct / deptPct) * 100;
        amtDisplay.textContent = '$' + (shareOfDept > 0 ? shareOfDept.toFixed(2) : '0.00');
      }

      updateTeamTotal();
    }

    function removeTeamRow(btn) {
      var container = document.getElementById('teamRows');
      if (container.children.length <= 1) return;
      btn.closest('.team-row').remove();
      updateTeamTotal();
    }

    function updateTeamTotal() {
      var inputs = document.querySelectorAll('.team-pct-input');
      var total = 0;
      inputs.forEach(function(inp) { total += parseFloat(inp.value) || 0; });

      var el = document.getElementById('teamTotalPct');
      el.textContent = total.toFixed(1) + '% / ' + teamModalDeptPct.toFixed(1) + '%';
      el.className = 'tt-value';
      if (Math.abs(total - teamModalDeptPct) < 0.01) {
        el.classList.add('exact');
      } else if (total > teamModalDeptPct) {
        el.classList.add('over');
      } else {
        el.classList.add('under');
      }
    }

    function validateTeamForm() {
      var inputs = document.querySelectorAll('.team-pct-input');
      var total = 0;
      var hasEmpty = false;
      inputs.forEach(function(inp) {
        total += parseFloat(inp.value) || 0;
        var row = inp.closest('.team-row');
        var nameInput = row.querySelector('input[name="team_name[]"]');
        if (nameInput && !nameInput.value.trim()) hasEmpty = true;
      });

      if (hasEmpty) {
        alert('Please fill in all team names or remove empty rows.');
        return false;
      }

      if (Math.abs(total - teamModalDeptPct) > 0.1) {
        alert('Team percentages must total ' + teamModalDeptPct.toFixed(1) + '%. Currently at ' + total.toFixed(1) + '%.');
        return false;
      }
      return true;
    }

    function closeTeamModal() {
      document.getElementById('teamModal').classList.remove('open');
    }
    document.getElementById('teamModal').addEventListener('click', function(e) {
      if (e.target === this) closeTeamModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeTeamModal();
    });

    // ── Venue Cost live total ──
    document.querySelectorAll('.vc-cost-input').forEach(function(inp) {
      inp.addEventListener('input', function() {
        var card = this.closest('.vc-card');
        var targetId = this.getAttribute('data-target');
        var rent = parseFloat(card.querySelector('input[name="rent"]').value) || 0;
        var elec = parseFloat(card.querySelector('input[name="electricity"]').value) || 0;
        var clean = parseFloat(card.querySelector('input[name="cleaners"]').value) || 0;
        var total = rent + elec + clean;
        document.getElementById(targetId).textContent = '$' + total.toFixed(2);
      });
    });
  </script>
</body>
</html>
<?php ob_end_flush(); ?>
