<?php
session_start();
ob_start();

require_once __DIR__ . '/../config/db.php';

// Logout
if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: login.php');
  exit;
}

// Auth guard — must be logged in to access admin panel
if (!isset($_SESSION['admin_id'])) {
  header('Location: login.php');
  exit;
}

// Verify admin still exists in DB
$stmt = $pdo->prepare("SELECT id, name, email, role FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin) {
  session_destroy();
  header('Location: login.php');
  exit;
}

$_SESSION['admin_name'] = $admin['name'];
$_SESSION['admin_role'] = $admin['role'];

// ── Staff user flow ──
if ($admin['role'] === 'staff') {
  $adminName = $admin['name'];
  $roleLabel = 'Staff';
  $adminId   = $admin['id'];

  // Fetch department assignments
  $deptStmt = $pdo->prepare("SELECT department, status FROM staff_departments WHERE staff_id = ? ORDER BY created_at ASC");
  $deptStmt->execute([$adminId]);
  $deptAssignments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);

  $pendingDepts  = array_filter($deptAssignments, fn($d) => $d['status'] === 'pending');
  $approvedDepts = array_filter($deptAssignments, fn($d) => $d['status'] === 'approved');

  if (empty($deptAssignments)) {
    // No departments chosen yet
    include 'staff/choose_department.php';
  } elseif (!empty($pendingDepts) && empty($approvedDepts)) {
    // All departments pending
    include 'staff/staff_pending.php';
  } else {
    // At least one approved department → go directly to department dashboard
    $firstDept = $approvedDepts[0]['department'];
    header('Location: staff/index.php/dashboard?dept=' . urlencode($firstDept));
    exit;
  }
  ob_end_flush();
  exit;
}

$allowed = ['dashboard'];
$page = isset($_GET['page']) && in_array($_GET['page'], $allowed) ? $_GET['page'] : 'dashboard';

include 'dashboard.php';
ob_end_flush();