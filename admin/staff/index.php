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

$page = ltrim($_SERVER['PATH_INFO'] ?? '', '/');
if (!$page) $page = $_GET['page'] ?? '';

$allowed = ['dashboard', 'budget', 'team_members', 'calendar', 'menu', 'department'];
if (!in_array($page, $allowed)) {
  $page = 'dashboard';
}

$preFile = __DIR__ . "/pages/{$page}_pre.php";
if (file_exists($preFile)) {
  require $preFile;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — Staff Panel</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <base href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') ?>/">
  <link rel="stylesheet" href="css/staff.css">
</head>
<body>
  <?php require __DIR__ . '/SideBar.php'; ?>
  <div class="main">
    <?php require __DIR__ . "/pages/{$page}.php"; ?>
  </div>
</body>
</html>
<?php ob_end_flush(); ?>
