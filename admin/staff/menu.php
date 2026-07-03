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

// Only allow Buffet Service staff
$deptStmt = $pdo->prepare("SELECT department FROM staff_departments WHERE staff_id = ? AND status = 'approved'");
$deptStmt->execute([$user['id']]);
$userDepts = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('Buffet Service', $userDepts)) {
  header('Location: department_dashboard.php?dept=' . urlencode($userDepts[0] ?? ''));
  exit;
}

$currentDept = 'Buffet Service';

// ── Handle POST (add / edit / delete) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add' || $action === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'Mains');
    $meal_time = trim($_POST['meal_time'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $image = $_POST['existing_image'] ?? '';

    // Handle file upload
    if (!empty($_FILES['image']['name'])) {
      $targetDir = __DIR__ . '/../../uploads/menu/';
      $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
      $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
      if (in_array($ext, $allowed)) {
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . $filename)) {
          $image = 'uploads/menu/' . $filename;
        }
      }
    }

    if ($name && $meal_time && $price > 0) {
      if ($action === 'add') {
        $ins = $pdo->prepare("INSERT INTO menu_catalog (name, category, meal_time, price, image) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$name, $category, $meal_time, $price, $image]);
      } else {
        $upd = $pdo->prepare("UPDATE menu_catalog SET name=?, category=?, meal_time=?, price=?, image=? WHERE id=?");
        $upd->execute([$name, $category, $meal_time, $price, $image, $id]);
      }
    }
  } elseif ($action === 'delete' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $del = $pdo->prepare("DELETE FROM menu_catalog WHERE id = ?");
    $del->execute([$id]);
  }

  $_SESSION['menu_msg'] = $action === 'delete' ? 'Item deleted.' : 'Item saved.';
  header("Location: menu.php");
  exit;
}

$flashMsg = $_SESSION['menu_msg'] ?? '';
unset($_SESSION['menu_msg']);

// ── Fetch all menu items ──
$items = $pdo->query("SELECT * FROM menu_catalog ORDER BY meal_time, category, name")->fetchAll(PDO::FETCH_ASSOC);
$grouped = [];
foreach ($items as $item) {
  $grouped[$item['meal_time']][] = $item;
}

// Meal time tabs order
$mealTimes = ['morning', 'afternoon', 'lunch', 'evening'];
$mealLabels = ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'lunch' => 'Lunch', 'evening' => 'Evening'];

$deptIcons = [
  'Photography'        => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
  'Music'              => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
  'Decoration Design'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>',
  'Itorero'            => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h20"/><path d="M4 20V8l8-6 8 6v12"/><path d="M12 12v4"/><path d="M8 12h8"/></svg>',
  'Buffet Service'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>',
  'Master of Ceremony' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="12" y1="8" x2="12" y2="16"/><polyline points="9,11 12,8 15,11"/><line x1="8" y1="16" x2="16" y2="16"/></svg>',
];

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Management — EventEase</title>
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
    .action-bar {
      display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;
    }
    .flash-msg { background: #e8f5e9; color: #2e7d32; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 500; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
    .action-bar h2 { font-size: 16px; font-weight: 600; color: #1B1730; display: flex; align-items: center; gap: 8px; }
    .action-bar h2 svg { color: #6D4AFF; }
    .btn-add {
      background: #6D4AFF; color: #fff; border: none; border-radius: 8px;
      padding: 8px 18px; font-size: 12px; font-weight: 600; cursor: pointer; transition: background 0.15s;
      display: flex; align-items: center; gap: 6px;
    }
    .btn-add:hover { background: #5a3ddb; }
    .meal-tabs {
      display: flex; gap: 6px; margin-bottom: 16px; border-bottom: 1px solid #eee; padding-bottom: 12px;
    }
    .meal-tab {
      padding: 6px 16px; border-radius: 8px; border: 1px solid #ddd; background: #fff;
      font-size: 12px; font-weight: 500; color: #666; cursor: pointer; transition: all 0.15s;
      font-family: 'Poppins', sans-serif;
    }
    .meal-tab:hover { border-color: #c8bfff; color: #6D4AFF; }
    .meal-tab.active { background: #6D4AFF; color: #fff; border-color: #6D4AFF; }
    .menu-items { display: none; }
    .menu-items.active { display: block; }
    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 14px;
    }
    .menu-card {
      border: 1px solid #eee; border-radius: 12px; overflow: hidden;
      background: #fff; transition: all 0.15s; position: relative;
    }
    .menu-card:hover { border-color: #d0c8f0; box-shadow: 0 4px 12px rgba(109,74,255,0.08); }
    .menu-card .mc-img {
      width: 100%; height: 140px; object-fit: cover; display: block; background: #f8f8f8;
    }
    .menu-card .mc-body { padding: 10px 12px 12px; }
    .menu-card .mc-body .mc-name { font-size: 13px; font-weight: 600; color: #1B1730; }
    .menu-card .mc-body .mc-category { font-size: 10px; color: #aaa; margin-top: 1px; }
    .menu-card .mc-body .mc-price {
      font-size: 14px; font-weight: 700; color: #6D4AFF; margin-top: 6px;
    }
    .menu-card .mc-actions {
      position: absolute; top: 6px; right: 6px; display: flex; gap: 4px; opacity: 0; transition: opacity 0.15s;
    }
    .menu-card:hover .mc-actions { opacity: 1; }
    .menu-card .mc-actions button {
      width: 28px; height: 28px; border-radius: 6px; border: none;
      font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center;
      background: rgba(255,255,255,0.9); transition: all 0.15s;
    }
    .menu-card .mc-actions .btn-edit { color: #6D4AFF; }
    .menu-card .mc-actions .btn-edit:hover { background: #f0ebff; }
    .menu-card .mc-actions .btn-del { color: #e74c3c; }
    .menu-card .mc-actions .btn-del:hover { background: #ffe8e8; }
    .mc-empty {
      text-align: center; color: #ccc; font-size: 13px; padding: 40px; grid-column: 1 / -1;
    }

    /* Modal */
    .modal-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,0.3); z-index: 199; display: none;
    }
    .modal-overlay.active { display: block; }
    .modal-popup {
      position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
      background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      z-index: 200; max-width: 480px; width: 90%; display: none; max-height: 85vh; overflow-y: auto;
    }
    .modal-popup.active { display: block; }
    .modal-popup .modal-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 24px 28px 16px; border-bottom: 1px solid #eee;
    }
    .modal-popup .modal-header h3 { font-size: 16px; font-weight: 700; color: #1B1730; margin: 0; }
    .modal-popup .modal-close { background: none; border: none; font-size: 22px; color: #bbb; cursor: pointer; padding: 0 4px; line-height: 1; }
    .modal-popup .modal-close:hover { color: #666; }
    .modal-popup .modal-body { padding: 20px 28px; }
    .modal-popup .modal-body .field { margin-bottom: 14px; }
    .modal-popup .modal-body label { display: block; font-size: 12px; font-weight: 600; color: #555; margin-bottom: 4px; }
    .modal-popup .modal-body input, .modal-popup .modal-body select {
      width: 100%; padding: 9px 12px; border: 1px solid #ddd; border-radius: 8px;
      font-size: 13px; font-family: 'Poppins', sans-serif; color: #333; outline: none; transition: border-color 0.15s;
    }
    .modal-popup .modal-body input:focus, .modal-popup .modal-body select:focus { border-color: #6D4AFF; }
    .modal-popup .modal-body input[type="file"] { padding: 6px 0; border: none; }
    .modal-popup .modal-body .preview-img { max-width: 100%; max-height: 120px; border-radius: 8px; margin-top: 6px; }
    .modal-popup .modal-footer {
      display: flex; gap: 10px; padding: 16px 28px 24px; border-top: 1px solid #eee;
    }
    .modal-popup .modal-footer button {
      flex: 1; padding: 10px; border: none; border-radius: 10px;
      font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.15s;
    }
    .modal-popup .modal-footer .btn-save { background: #6D4AFF; color: #fff; }
    .modal-popup .modal-footer .btn-save:hover { background: #5a3ddb; }
    .modal-popup .modal-footer .btn-cancel { background: #f0f0f0; color: #666; }
    .modal-popup .modal-footer .btn-cancel:hover { background: #e5e5e5; }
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
      <a href="#" class="nav-toggle active" onclick="toggleDept(event)">
        <?= $deptIcons[$d] ?? '' ?> <span><?= htmlspecialchars($d) ?></span>
        <svg class="arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
      </a>
      <div class="nav-sub" style="display:block">
        <a href="department_dashboard.php?dept=<?= urlencode($d) ?>" class="nav-sub-item">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <span>Up Coming Job</span>
        </a>
        <a href="menu.php" class="nav-sub-item active">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
          <span>Add Menu</span>
        </a>
      </div>
    </div>
    <?php else: ?>
    <a href="department_dashboard.php?dept=<?= urlencode($d) ?>">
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
          <span class="icon"><?= $deptIcons['Buffet Service'] ?? '' ?></span>
          Menu Management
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
      <?php if ($flashMsg): ?>
      <div class="flash-msg"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> <?= htmlspecialchars($flashMsg) ?></div>
      <?php endif; ?>
      <div class="action-bar">
        <h2>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
          Buffet Menu Items
        </h2>
        <button class="btn-add" onclick="openModal()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Menu
        </button>
      </div>

      <div class="meal-tabs">
        <?php foreach ($mealTimes as $mt): ?>
        <button class="meal-tab <?= $mt === 'morning' ? 'active' : '' ?>" data-meal="<?= $mt ?>" onclick="switchMeal('<?= $mt ?>')"><?= $mealLabels[$mt] ?></button>
        <?php endforeach; ?>
      </div>

      <?php foreach ($mealTimes as $mt): ?>
      <div class="menu-items <?= $mt === 'morning' ? 'active' : '' ?>" id="meal-<?= $mt ?>">
        <div class="menu-grid">
          <?php if (empty($grouped[$mt])): ?>
            <div class="mc-empty">No items for <?= $mealLabels[$mt] ?>. Click "Add Menu" to create one.</div>
          <?php else: ?>
            <?php foreach ($grouped[$mt] as $item): ?>
            <div class="menu-card">
              <img class="mc-img" src="<?= $item['image'] ? '../../' . htmlspecialchars($item['image']) : 'https://placehold.co/400x280/eee/ccc?text=No+Image' ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
              <div class="mc-body">
                <div class="mc-name"><?= htmlspecialchars($item['name']) ?></div>
                <div class="mc-category"><?= htmlspecialchars($item['category']) ?></div>
                <div class="mc-price">$<?= number_format($item['price'], 2) ?></div>
              </div>
              <div class="mc-actions">
                <button class="btn-edit" onclick="editItem(<?= $item['id'] ?>)" title="Edit">✎</button>
                <button class="btn-del" onclick="deleteItem(<?= $item['id'] ?>)" title="Delete">✕</button>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Modal -->
  <div class="modal-overlay" id="modalOverlay"></div>
  <div class="modal-popup" id="modalPopup">
    <form method="POST" enctype="multipart/form-data" id="menuForm">
      <input type="hidden" name="action" id="formAction" value="add">
      <input type="hidden" name="id" id="formId" value="0">
      <input type="hidden" name="existing_image" id="fExistingImage" value="">
      <div class="modal-header">
        <h3 id="modalTitle">Add Menu Item</h3>
        <button type="button" class="modal-close" onclick="closeModal()">×</button>
      </div>
      <div class="modal-body">
        <div class="field">
          <label>Item Name</label>
          <input type="text" name="name" id="fName" required>
        </div>
        <div class="field">
          <label>Category</label>
          <select name="category" id="fCategory">
            <option value="Starters">Starters</option>
            <option value="Mains" selected>Mains</option>
            <option value="Desserts">Desserts</option>
            <option value="Drinks">Drinks</option>
          </select>
        </div>
        <div class="field">
          <label>Meal Time</label>
          <select name="meal_time" id="fMealTime" required>
            <option value="">Select meal time...</option>
            <option value="morning">Morning</option>
            <option value="afternoon">Afternoon</option>
            <option value="lunch">Lunch</option>
            <option value="evening">Evening</option>
          </select>
        </div>
        <div class="field">
          <label>Price ($)</label>
          <input type="number" name="price" id="fPrice" step="0.01" min="0.01" required>
        </div>
        <div class="field">
          <label>Image</label>
          <input type="file" name="image" id="fImage" accept="image/*">
          <img id="previewImg" class="preview-img" style="display:none">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn-save">Save</button>
        <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>

  <script>
    var allItems = <?= json_encode($items) ?>;

    function switchMeal(meal) {
      document.querySelectorAll('.meal-tab').forEach(function(t) { t.classList.remove('active'); });
      document.querySelectorAll('.menu-items').forEach(function(m) { m.classList.remove('active'); });
      document.querySelector('.meal-tab[data-meal="' + meal + '"]').classList.add('active');
      document.getElementById('meal-' + meal).classList.add('active');
    }

    function openModal() {
      document.getElementById('formAction').value = 'add';
      document.getElementById('formId').value = '0';
      document.getElementById('modalTitle').textContent = 'Add Menu Item';
      document.getElementById('fName').value = '';
      document.getElementById('fCategory').value = 'Mains';
      document.getElementById('fMealTime').value = '';
      document.getElementById('fPrice').value = '';
      document.getElementById('fExistingImage').value = '';
      document.getElementById('fImage').value = '';
      document.getElementById('previewImg').style.display = 'none';
      document.getElementById('modalPopup').classList.add('active');
      document.getElementById('modalOverlay').classList.add('active');
    }

    function editItem(id) {
      var item = allItems.find(function(i) { return i.id === id; });
      if (!item) return;
      document.getElementById('formAction').value = 'edit';
      document.getElementById('formId').value = item.id;
      document.getElementById('modalTitle').textContent = 'Edit Menu Item';
      document.getElementById('fName').value = item.name;
      document.getElementById('fCategory').value = item.category;
      document.getElementById('fMealTime').value = item.meal_time;
      document.getElementById('fPrice').value = item.price;
      document.getElementById('fExistingImage').value = item.image;
      document.getElementById('fImage').value = '';
      var preview = document.getElementById('previewImg');
      if (item.image) {
        preview.src = '../../' + item.image;
        preview.style.display = 'block';
      } else {
        preview.style.display = 'none';
      }
      document.getElementById('modalPopup').classList.add('active');
      document.getElementById('modalOverlay').classList.add('active');
    }

    function deleteItem(id) {
      if (!confirm('Delete this menu item?')) return;
      var f = document.createElement('form');
      f.method = 'POST';
      f.action = '';
      f.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
      document.body.appendChild(f);
      f.submit();
    }

    function closeModal() {
      document.getElementById('modalPopup').classList.remove('active');
      document.getElementById('modalOverlay').classList.remove('active');
    }
    document.getElementById('modalOverlay').addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });

    // Image preview
    document.getElementById('fImage').addEventListener('change', function() {
      var preview = document.getElementById('previewImg');
      if (this.files && this.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(this.files[0]);
      } else {
        preview.style.display = 'none';
      }
    });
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
