<?php
session_start();
ob_start();

require_once __DIR__ . '/../../config/db.php';

// Auth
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

$deptEmojis = [
  'Photography'        => '📸',
  'Music'              => '🎵',
  'Decoration Design'  => '🎨',
  'Itorero'            => '🎭',
  'Buffet Service'     => '🍽️',
  'Master of Ceremony' => '🎤',
];

$deptIcons = [
  'Photography'        => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
  'Music'              => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
  'Decoration Design'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>',
  'Itorero'            => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h20"/><path d="M4 20V8l8-6 8 6v12"/><path d="M12 12v4"/><path d="M8 12h8"/></svg>',
  'Buffet Service'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>',
  'Master of Ceremony' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="12" y1="8" x2="12" y2="16"/><polyline points="9,11 12,8 15,11"/><line x1="8" y1="16" x2="16" y2="16"/></svg>',
];

// Get all approved departments
$deptStmt = $pdo->prepare("SELECT department FROM staff_departments WHERE staff_id = ? AND status = 'approved' ORDER BY created_at ASC");
$deptStmt->execute([$user['id']]);
$userDepts = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

$currentDept = $_GET['dept'] ?? ($userDepts[0] ?? '');
if (!$currentDept || !in_array($currentDept, $userDepts)) {
  $currentDept = $userDepts[0] ?? '';
}

// Handle POST: Add / Edit / Delete team member
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['add_team_member'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $duty = trim($_POST['duty'] ?? '');
    $group = trim($_POST['group_name'] ?? '');
    $dept = trim($_POST['department'] ?? $currentDept);
    if ($name) {
      $ins = $pdo->prepare("INSERT INTO team_members (name, email, phone, duty, group_name, department) VALUES (?,?,?,?,?,?)");
      $ins->execute([$name, $email, $phone, $duty, $group, $dept]);
      $_SESSION['flash_msg'] = 'Team member added.';
    }
  } elseif (isset($_POST['edit_team_member'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $duty = trim($_POST['duty'] ?? '');
    $group = trim($_POST['group_name'] ?? '');
    $dept = trim($_POST['department'] ?? '');
    if ($id && $name) {
      $upd = $pdo->prepare("UPDATE team_members SET name=?, email=?, phone=?, duty=?, group_name=?, department=? WHERE id=?");
      $upd->execute([$name, $email, $phone, $duty, $group, $dept, $id]);
      $_SESSION['flash_msg'] = 'Team member updated.';
    }
  } elseif (isset($_POST['delete_team_member'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      $pdo->prepare("DELETE FROM team_members WHERE id=?")->execute([$id]);
      $_SESSION['flash_msg'] = 'Team member removed.';
    }
  }
  header('Location: team_members.php?dept=' . urlencode($currentDept));
  exit;
}

// Fetch team members for current department
$members = $pdo->prepare("SELECT * FROM team_members WHERE department = ? ORDER BY group_name ASC, name ASC");
$members->execute([$currentDept]);
$members = $members->fetchAll(PDO::FETCH_ASSOC);

// Get distinct groups for this department
$groups = $pdo->prepare("SELECT DISTINCT group_name FROM team_members WHERE department = ? AND group_name != '' ORDER BY group_name ASC");
$groups->execute([$currentDept]);
$groups = $groups->fetchAll(PDO::FETCH_COLUMN);

$flash = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Team Members — EventEase</title>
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
    .sidebar .brand {
      color: #fff;
      font-size: 16px;
      font-weight: 700;
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .sidebar .brand span { color: #8E6CFF; }
    .sidebar .nav-label {
      color: #555;
      font-size: 10px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 10px;
      margin-top: 8px;
    }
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
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 8px;
      color: #aaa;
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      transition: all 0.2s;
      margin-bottom: 6px;
    }
    .sidebar a:hover { background: #2a2a4a; color: #fff; }
    .sidebar a.active { background: #6D4AFF; color: #fff; }
    .sidebar .spacer { flex:1; }
    .sidebar .logout {
      color: #666;
      font-size: 12px;
    }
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
    .main .header-left {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .main .header-left .back-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px; height: 32px;
      border-radius: 8px;
      border: 1px solid #eee;
      color: #999;
      text-decoration: none;
      font-size: 14px;
      transition: all 0.2s;
    }
    .main .header-left .back-link:hover {
      border-color: #6D4AFF;
      color: #6D4AFF;
      background: #f5f3ff;
    }
    .main .header-left .page-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 20px;
      font-weight: 700;
      color: #1B1730;
    }
    .main .header-left .page-title .icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 36px; height: 36px;
      border-radius: 10px;
      background: #f0ebff;
      color: #6D4AFF;
    }
    .main .header-row .user-badge {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #fff;
      padding: 6px 16px 6px 10px;
      border-radius: 30px;
      border: 1px solid #eee;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      transition: border-color 0.2s;
      cursor: default;
    }
    .main .header-row .user-badge:hover { border-color: #d0c8f0; }
    .main .header-row .user-badge .avatar {
      width: 32px; height: 32px;
      border-radius: 50%;
      background: linear-gradient(135deg, #8E6CFF, #4C6FEF);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
    }
    .main .header-row .user-badge .user-info { display: flex; flex-direction: column; min-width: 120px; }
    .main .header-row .user-badge .uname { font-size: 13px; font-weight: 600; color: #1B1730; line-height: 1.3; }
    .main .header-row .user-badge .udept { font-size: 10px; color: #999; font-weight: 500; line-height: 1.3; }
    .toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 18px;
      gap: 12px;
    }
    .toolbar .btn-add {
      background: #6D4AFF;
      color: #fff;
      border: none;
      padding: 10px 22px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .toolbar .btn-add:hover { background: #5a3ddb; }
    .toolbar .filter-group {
      display: flex;
      gap: 8px;
      align-items: center;
    }
    .toolbar .filter-group select {
      padding: 8px 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 12px;
      font-family: inherit;
      background: #fff;
      color: #333;
    }
    .card {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      flex: 1;
      overflow: hidden;
    }
    .card table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }
    .card thead th {
      text-align: left;
      padding: 14px 18px;
      font-size: 11px;
      font-weight: 600;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid #eee;
      background: #fafafa;
    }
    .card tbody td {
      padding: 12px 18px;
      border-bottom: 1px solid #f5f5f5;
      color: #444;
    }
    .card tbody tr:hover { background: #faf9ff; }
    .card .empty {
      text-align: center;
      padding: 50px 20px;
      color: #bbb;
      font-size: 14px;
    }
    .badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 10px;
      border-radius: 12px;
      background: #f0ebff;
      color: #6D4AFF;
    }
    .badge-group {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 10px;
      border-radius: 12px;
      background: #e8f5e9;
      color: #4caf50;
    }
    .action-btn {
      background: none;
      border: 1px solid #eee;
      border-radius: 8px;
      padding: 5px 10px;
      font-size: 12px;
      cursor: pointer;
      color: #999;
      transition: all 0.2s;
    }
    .action-btn:hover { border-color: #6D4AFF; color: #6D4AFF; }
    .action-btn.danger:hover { border-color: #f44336; color: #f44336; }

    /* Modal */
    .dialog-overlay {
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.4);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 100;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.25s;
    }
    .dialog-overlay.active { opacity: 1; pointer-events: auto; }
    .dialog-box {
      background: #fff;
      border-radius: 16px;
      width: 100%;
      max-width: 460px;
      max-height: 90vh;
      overflow-y: auto;
      padding: 32px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    }
    .dialog-box h2 {
      font-size: 17px;
      font-weight: 700;
      margin-bottom: 20px;
      color: #1B1730;
    }
    .dialog-box label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: #666;
      margin-bottom: 4px;
    }
    .dialog-box input, .dialog-box textarea, .dialog-box select {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid #ddd;
      border-radius: 10px;
      font-size: 13px;
      font-family: inherit;
      margin-bottom: 14px;
      outline: none;
      transition: border-color 0.2s;
    }
    .dialog-box input:focus, .dialog-box textarea:focus, .dialog-box select:focus {
      border-color: #6D4AFF;
    }
    .dialog-box .dialog-actions {
      display: flex;
      gap: 10px;
      margin-top: 6px;
    }
    .dialog-box .dialog-actions button {
      flex: 1;
      padding: 10px;
      border: none;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }
    .dialog-box .dialog-actions .btn-cancel { background: #eee; color: #666; }
    .dialog-box .dialog-actions .btn-cancel:hover { background: #ddd; }
    .dialog-box .dialog-actions .btn-save { background: #6D4AFF; color: #fff; }
    .dialog-box .dialog-actions .btn-save:hover { background: #5a3ddb; }

    .flash {
      background: #e8f5e9;
      color: #2e7d32;
      padding: 10px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 16px;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="brand">Event<span>Ease</span></div>
    <a href="department_dashboard.php?dept=<?= urlencode($currentDept) ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="team_members.php?dept=<?= urlencode($currentDept) ?>" class="active">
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
    <a href="../index.php?logout=1" class="logout">Sign Out</a>
  </div>

  <div class="main">
    <div class="header-row">
      <div class="header-left">
        <a href="department_dashboard.php?dept=<?= urlencode($currentDept) ?>" class="back-link">←</a>
        <div class="page-title">
          <span class="icon"><?= $deptIcons[$currentDept] ?? '' ?></span>
          Team Members — <?= htmlspecialchars($currentDept) ?>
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

    <?php if ($flash): ?><div class="flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <div class="toolbar">
      <button class="btn-add" onclick="openAddModal()">+ Add Member</button>
      <div class="filter-group">
        <select onchange="if(this.value) window.location='team_members.php?dept=<?= urlencode($currentDept) ?>&group='+this.value">
          <option value="">All Groups</option>
          <?php foreach ($groups as $g): ?>
          <option value="<?= htmlspecialchars($g) ?>" <?= ($_GET['group'] ?? '') === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
          <?php endforeach; ?>
        </select>
        <select onchange="if(this.value) window.location='team_members.php?dept='+this.value">
          <?php foreach ($userDepts as $d): ?>
          <option value="<?= htmlspecialchars($d) ?>" <?= $d === $currentDept ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Email / Phone</th>
            <th>Duty</th>
            <th>Group</th>
            <th>Department</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php
          $groupFilter = $_GET['group'] ?? '';
          $filtered = $groupFilter ? array_filter($members, fn($m) => $m['group_name'] === $groupFilter) : $members;
          if (count($filtered) === 0): ?>
          <tr><td colspan="6" class="empty">No team members yet. Click "+ Add Member" to get started.</td></tr>
          <?php else:
          foreach ($filtered as $m): ?>
          <tr>
            <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
            <td>
              <?= $m['email'] ? htmlspecialchars($m['email']) : '' ?>
              <?= $m['phone'] ? '<br><span style="color:#999;font-size:12px">'.htmlspecialchars($m['phone']).'</span>' : '' ?>
            </td>
            <td><?php
              $dutyColors = ['Leader' => '#6D4AFF', 'Partner' => '#4caf50', 'Assistant' => '#f5a623'];
              $dc = $dutyColors[$m['duty']] ?? '#999';
              echo $m['duty'] ? '<span style="display:inline-block;font-size:11px;font-weight:600;padding:3px 10px;border-radius:12px;background:'.$dc.'15;color:'.$dc.'">'.htmlspecialchars($m['duty']).'</span>' : '—';
            ?></td>
            <td><?= $m['group_name'] ? '<span class="badge-group">'.htmlspecialchars($m['group_name']).'</span>' : '—' ?></td>
            <td><span class="badge"><?= htmlspecialchars($m['department']) ?></span></td>
            <td>
              <button class="action-btn" onclick="openEditModal(<?= $m['id'] ?>)">✎</button>
              <form method="post" style="display:inline" onsubmit="return confirm('Remove this member?')">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button type="submit" name="delete_team_member" class="action-btn danger">✕</button>
              </form>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Modal -->
  <div class="dialog-overlay" id="addModal">
    <div class="dialog-box">
      <h2>Add Team Member</h2>
      <form method="post">
        <label>Full Name *</label>
        <input type="text" name="name" required>
        <label>Email</label>
        <input type="email" name="email">
        <label>Phone</label>
        <input type="text" name="phone">
        <label>Duty / Role</label>
        <select name="duty">
          <option value="Leader">Leader</option>
          <option value="Partner">Partner</option>
          <option value="Assistant">Assistant</option>
        </select>
        <label>Group</label>
        <input type="text" name="group_name" placeholder="e.g. Event Setup, Sound Team">
        <label>Department</label>
        <select name="department">
          <?php foreach ($userDepts as $d): ?>
          <option value="<?= htmlspecialchars($d) ?>" <?= $d === $currentDept ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="dialog-actions">
          <button type="button" class="btn-cancel" onclick="closeAddModal()">Cancel</button>
          <button type="submit" name="add_team_member" class="btn-save">Add Member</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Edit Modal -->
  <div class="dialog-overlay" id="editModal">
    <div class="dialog-box">
      <h2>Edit Team Member</h2>
      <form method="post">
        <input type="hidden" name="id" id="edit_id">
        <label>Full Name *</label>
        <input type="text" name="name" id="edit_name" required>
        <label>Email</label>
        <input type="email" name="email" id="edit_email">
        <label>Phone</label>
        <input type="text" name="phone" id="edit_phone">
        <label>Duty / Role</label>
        <select name="duty" id="edit_duty">
          <option value="Leader">Leader</option>
          <option value="Partner">Partner</option>
          <option value="Assistant">Assistant</option>
        </select>
        <label>Group</label>
        <input type="text" name="group_name" id="edit_group" placeholder="e.g. Event Setup, Sound Team">
        <label>Department</label>
        <select name="department" id="edit_dept">
          <?php foreach ($userDepts as $d): ?>
          <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="dialog-actions">
          <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
          <button type="submit" name="edit_team_member" class="btn-save">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    var members = <?= json_encode($members) ?>;

    function openAddModal() { document.getElementById('addModal').classList.add('active'); }
    function closeAddModal() { document.getElementById('addModal').classList.remove('active'); }
    document.getElementById('addModal').addEventListener('click', function(e) { if (e.target === this) closeAddModal(); });

    function openEditModal(id) {
      var m = members.find(function(x) { return x.id == id; });
      if (!m) return;
      document.getElementById('edit_id').value = m.id;
      document.getElementById('edit_name').value = m.name;
      document.getElementById('edit_email').value = m.email || '';
      document.getElementById('edit_phone').value = m.phone || '';
      document.getElementById('edit_duty').value = m.duty || '';
      document.getElementById('edit_group').value = m.group_name || '';
      document.getElementById('edit_dept').value = m.department;
      document.getElementById('editModal').classList.add('active');
    }
    function closeEditModal() { document.getElementById('editModal').classList.remove('active'); }
    document.getElementById('editModal').addEventListener('click', function(e) { if (e.target === this) closeEditModal(); });
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') { closeAddModal(); closeEditModal(); } });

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