<?php
// Auth is handled by admin/index.php, so $_SESSION and $pdo are available
if (!isset($pdo)) {
  header('Location: index.php');
  exit;
}
$adminName  = $_SESSION['admin_name'] ?? 'Admin';
$adminRole  = $_SESSION['admin_role'] ?? 'staff';
$roleLabel  = $adminRole === 'admin' ? 'Administrator' : 'Staff';
$initials   = strtoupper(substr($adminName, 0, 1) . (strpos($adminName, ' ') !== false ? substr($adminName, strpos($adminName, ' ') + 1, 1) : ''));

// ── Staff: reset password (POST) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
  $sid = (int)($_POST['staff_id'] ?? 0);
  $newPass = $_POST['new_password'] ?? '';
  if ($sid && $newPass && strlen($newPass) >= 6) {
    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$hash, $sid]);
    $_SESSION['flash_msg'] = 'Password reset successfully.';
  } else {
    $_SESSION['flash_msg'] = 'Password must be at least 6 characters.';
  }
  header('Location: index.php?page=dashboard&tab=service');
  exit;
}

// ── Staff: add new (POST) — admin only ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff']) && $adminRole === 'admin') {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? 'staff';
  if ($name && $email && $password && strlen($password) >= 6) {
    $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
      $_SESSION['flash_msg'] = 'Email already registered.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $pdo->prepare("INSERT INTO admins (name, email, password, role) VALUES (?, ?, ?, ?)")->execute([$name, $email, $hash, $role]);
      $_SESSION['flash_msg'] = 'Staff member added successfully.';
    }
  } else {
    $_SESSION['flash_msg'] = 'All fields required and password must be at least 6 characters.';
  }
  header('Location: index.php?page=dashboard&tab=service');
  exit;
}

// ── Update staff departments (POST) — admin only ──
$validDepts = ['Photography','Music','Decoration Design','Itorero','Buffet Service','Master of Ceremony'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_staff_depts']) && $adminRole === 'admin') {
  $sid = (int)($_POST['staff_id'] ?? 0);
  $selected = isset($_POST['departments']) ? (array)$_POST['departments'] : [];
  $selected = array_intersect($selected, $validDepts);
  if ($sid) {
    $pdo->prepare("DELETE FROM staff_departments WHERE staff_id = ?")->execute([$sid]);
    $ins = $pdo->prepare("INSERT INTO staff_departments (staff_id, department, status) VALUES (?, ?, 'approved')");
    foreach ($selected as $d) {
      $ins->execute([$sid, $d]);
    }
    $_SESSION['flash_msg'] = 'Staff departments updated successfully.';
  }
  header('Location: index.php?page=dashboard&tab=departments');
  exit;
}

// ── Approve staff account (POST) — admin only ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_staff_account']) && $adminRole === 'admin') {
  $sid = (int)($_POST['staff_id'] ?? 0);
  if ($sid) {
    $pdo->prepare("UPDATE admins SET status = 'approved' WHERE id = ? AND role = 'staff'")->execute([$sid]);
    $_SESSION['flash_msg'] = 'Staff account approved successfully.';
  }
  header('Location: index.php?page=dashboard&tab=departments');
  exit;
}

// ── Approve all pending departments for a staff (POST) — admin only ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_staff_depts']) && $adminRole === 'admin') {
  $sid = (int)($_POST['staff_id'] ?? 0);
  if ($sid) {
    $pdo->prepare("UPDATE staff_departments SET status = 'approved' WHERE staff_id = ? AND status = 'pending'")->execute([$sid]);
    $_SESSION['flash_msg'] = 'Staff departments approved successfully.';
  }
  header('Location: index.php?page=dashboard&tab=departments');
  exit;
}

// ── Accept / Reject actions ──
if (isset($_GET['action'], $_GET['id']) && is_numeric($_GET['id'])) {
  $aid = (int)$_GET['id'];
  if ($_GET['action'] === 'confirm') {
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND status IN ('paid', 'cancelled')");
    $stmt->execute([$aid]);
    if ($stmt->rowCount()) {
      // Send confirmation email
      $stmt2 = $pdo->prepare("SELECT b.*, u.name AS uname, u.email AS uemail FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.id = ?");
      $stmt2->execute([$aid]);
      $b = $stmt2->fetch();
      if ($b) {
        // Booking confirmed — user can check status on My Bookings page
      }
      $_SESSION['flash_msg'] = 'Booking #' . $aid . ' confirmed.';
    } else {
      $_SESSION['flash_msg'] = 'Booking #' . $aid . ' could not be confirmed (already confirmed or not found).';
    }
  } elseif ($_GET['action'] === 'reject') {
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'paid'");
    $stmt->execute([$aid]);
    if ($stmt->rowCount()) {
      $_SESSION['flash_msg'] = 'Booking #' . $aid . ' rejected and cancelled.';
    } else {
      $_SESSION['flash_msg'] = 'Booking #' . $aid . ' could not be rejected (already processed or not found).';
    }
    } elseif ($_GET['action'] === 'delete_staff' && $adminRole === 'admin') {
    if ($aid !== (int)$_SESSION['admin_id']) {
      $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$aid]);
      $_SESSION['flash_msg'] = 'Staff member removed.';
    } else {
      $_SESSION['flash_msg'] = 'You cannot remove yourself.';
    }
    header('Location: index.php?page=dashboard&tab=service');
    exit;
  } elseif ($_GET['action'] === 'approve_staff' && $adminRole === 'admin') {
    $stmt3 = $pdo->prepare("UPDATE admins SET status = 'approved' WHERE id = ? AND status = 'pending'");
    $stmt3->execute([$aid]);
    if ($stmt3->rowCount()) {
      $_SESSION['flash_msg'] = 'Staff member approved.';
    } else {
      $_SESSION['flash_msg'] = 'Could not approve staff member.';
    }
    header('Location: index.php?page=dashboard&tab=service');
    exit;
  }
  header('Location: index.php?page=dashboard');
  exit;
}

// Read and clear flash message
$actionMsg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

// ── Dashboard stats ──
$stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
$clientRequestsThisMonth = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM admins");
$activeCoworkers = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE WEEK(created_at, 1) = WEEK(CURRENT_DATE, 1) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
$venuesBookedThisWeek = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'");
$bookingsConfirmed = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
$totalServices = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status IN ('paid','confirmed')");
$clientPaymentTotal = (float)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status = 'paid'");
$pendingTotal = (float)$stmt->fetchColumn();

// ── Bookings for Request tables ──
$allBookings = $pdo->query("
  SELECT b.*, u.name AS user_name, u.email AS user_email
  FROM bookings b JOIN users u ON b.user_id = u.id
  ORDER BY b.created_at DESC
")->fetchAll();

$totalRequests = count($allBookings);

// All confirmed
$bookedRequests = array_filter($allBookings, fn($r) => $r['status'] === 'confirmed');
$bookedRequests = array_values($bookedRequests);

// Confirmed happening this week
$thisWeekRequests = array_filter($allBookings, function ($r) {
  return $r['status'] === 'confirmed'
    && $r['event_date']
    && date('o-W', strtotime($r['event_date'])) === date('o-W');
});
$thisWeekRequests = array_values($thisWeekRequests);

// Confirmed happening this month
$thisMonthRequests = array_filter($allBookings, function ($r) {
  return $r['status'] === 'confirmed'
    && $r['event_date']
    && date('Y-m', strtotime($r['event_date'])) === date('Y-m');
});
$thisMonthRequests = array_values($thisMonthRequests);

// Paid — awaiting admin confirmation
$pendingConfirmRequests = $pdo->query("
  SELECT b.*, u.name AS user_name, u.email AS user_email
  FROM bookings b JOIN users u ON b.user_id = u.id
  WHERE b.status = 'paid'
  ORDER BY b.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Rejected / cancelled — separate query (no LIMIT so all rejected are visible)
$rejectedRequests = $pdo->query("
  SELECT b.*, u.name AS user_name, u.email AS user_email
  FROM bookings b JOIN users u ON b.user_id = u.id
  WHERE b.status = 'cancelled'
  ORDER BY b.created_at DESC
")->fetchAll();

// ── Invoice stats ──
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE DATE(created_at) = CURRENT_DATE");
$paidToday = number_format((float)$stmt->fetchColumn(), 2);

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
$paidThisMonth = number_format((float)$stmt->fetchColumn(), 2);

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status = 'paid'");
$outstandingTotal = number_format((float)$stmt->fetchColumn(), 2);

// ── Invoices for table ──
$invoices = $pdo->query("
  SELECT b.*, u.name AS user_name
  FROM bookings b JOIN users u ON b.user_id = u.id
  ORDER BY b.created_at DESC
  LIMIT 20
")->fetchAll();

// ── Finance details ──
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status IN ('paid','confirmed')");
$financePaid = number_format((float)$stmt->fetchColumn(), 2);

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status = 'paid'");
$financePending = number_format((float)$stmt->fetchColumn(), 2);

// Format numbers with commas
$clientRequestsStr = number_format($clientRequestsThisMonth);
$activeCoworkersStr = number_format($activeCoworkers);
$venuesBookedStr    = number_format($venuesBookedThisWeek);
$bookingsConfirmedStr = number_format($bookingsConfirmed);
$totalServicesStr    = number_format($totalServices);

// Department emoji map (global for all pages)
$deptEmojisGlobal = [
  'Photography'      => '📸',
  'Music'           => '🎵',
  'Decoration Design'          => '🎨',
  'Itorero'             => '🎭',
  'Buffet Service'            => '🍽️',
  'Master of Ceremony'        => '🎤',
];

// ── Staff list for Service page ──
$staffList = $pdo->query("SELECT id, name, email, role, status, department, created_at FROM admins ORDER BY role DESC, name ASC")->fetchAll();

// Staff department assignments (for Departments page) — ALL staff
$staffDeptMap = [];
$allStaff = $pdo->query("
  SELECT id, name, email, status AS account_status
  FROM admins
  WHERE role = 'staff'
  ORDER BY status ASC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$deptRows = $pdo->query("
  SELECT sd.*
  FROM staff_departments sd
  JOIN admins a ON sd.staff_id = a.id
  WHERE a.role = 'staff'
  ORDER BY sd.department ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Index departments by staff_id
$deptsByStaff = [];
foreach ($deptRows as $d) {
  $deptsByStaff[$d['staff_id']][] = $d;
}

// Build map: every staff member + their departments
foreach ($allStaff as $s) {
  $sid = $s['id'];
  $staffDeptMap[$sid] = [
    'name'  => $s['name'],
    'email' => $s['email'],
    'depts' => $deptsByStaff[$sid] ?? [],
    'account_status' => $s['account_status'],
  ];
}

$pendingStaff = array_filter($staffList, fn($s) => $s['status'] === 'pending');
$approvedStaff = array_filter($staffList, fn($s) => $s['status'] === 'approved' && $s['role'] === 'staff');
$adminMembers = array_filter($staffList, fn($s) => $s['role'] === 'admin');

$stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'paid'");
$pendingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings");
$grandTotal = number_format((float)$stmt->fetchColumn(), 2);

// ── Alert message ──
if ($pendingCount > 0) {
  $verb = $pendingCount === 1 ? 'is' : 'are';
  $s    = $pendingCount === 1 ? '' : 's';
  $alertMsg = "There <b>{$verb}</b> <b>{$pendingCount}</b> paid client{$s} awaiting confirmation.";
} else {
  $alertMsg = 'All paid clients have been processed.';
}

// ── Prepare JSON for modal ──
function formatServices($services) {
  if (!$services) return [];
  return array_map('trim', explode(',', $services));
}
function formatMenuItems($items) {
  if (!$items) return [];
  $decoded = json_decode($items, true);
  return is_array($decoded) ? $decoded : [];
}
$allBookingsJson = json_encode(array_map(function ($r) {
  $services = formatServices($r['services'] ?? '');
  $menuItems = formatMenuItems($r['menu_items'] ?? '');
  return [
    'id'             => $r['id'],
    'user_name'      => $r['user_name'],
    'user_email'     => $r['user_email'],
    'event_name'     => $r['event_name'],
    'event_type'     => $r['event_type'],
    'guests'         => $r['guests'],
    'budget'         => number_format((float)$r['budget'], 2),
    'event_date'     => $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—',
    'end_date'       => $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—',
    'venue_name'     => $r['venue_name'],
    'decoration'     => $r['decoration'],
    'services'       => $services,
    'meal_time'      => $r['meal_time'],
    'menu_items'     => $menuItems,
    'menu_price'     => number_format((float)$r['menu_price'], 2),
    'venue_price'    => number_format((float)$r['venue_price'], 2),
    'decoration_price' => number_format((float)$r['decoration_price'], 2),
    'services_price' => number_format((float)$r['services_price'], 2),
    'total_amount'   => number_format((float)$r['total_amount'], 2),
    'payment_method' => $r['payment_method'],
    'status'         => $r['status'],
    'created_at'     => date('M d, Y', strtotime($r['created_at'])),
  ];
}, $allBookings));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — <?= htmlspecialchars($roleLabel) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admin.css">
  <style>
    /* ── Dashboard-specific ── */
    .grid-top { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 20px; }
    .hero-stat { padding: 26px; display: flex; flex-direction: column; gap: 14px; position: relative; overflow: hidden; }
    .hero-stat.violet { background: linear-gradient(135deg, #6D4AFF 0%, #4C34C9 100%); color: #fff; border: none; }
    .hero-stat.blue { background: linear-gradient(135deg, #4C6FEF 0%, #2E4CC4 100%); color: #fff; border: none; }
    .hero-stat .icon-badge { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.18); display: flex; align-items: center; justify-content: center; }
    .hero-stat .num { font-size: 34px; font-weight: 700; }
    .hero-stat .lbl { font-size: 13.5px; opacity: .85; font-weight: 500; }
    .hero-stat .decor { position: absolute; right: -30px; top: -30px; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,0.08); }
    .mini-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 20px; }
    .mini-card { padding: 18px 20px; display: flex; align-items: center; gap: 14px; }
    .mini-card .icon-badge { width: 40px; height: 40px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .icon-badge.purple { background: var(--accent-soft); color: var(--accent); }
    .icon-badge.blue { background: var(--accent-blue-soft); color: var(--accent-blue); }
    .icon-badge.green { background: var(--success-soft); color: var(--success); }
    .icon-badge.orange { background: var(--warning-soft); color: var(--warning); }
    .icon-badge.red { background: var(--danger-soft); color: var(--danger); }
    .mini-card .num { font-size: 20px; font-weight: 700; }
    .mini-card .lbl { font-size: 12.5px; color: var(--muted); font-weight: 500; }
    .bottom-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 20px; }
    .finance-card { padding: 22px; }
    .finance-card h3 { margin: 0 0 14px; font-size: 15px; font-weight: 600; }
    .finance-row { display: flex; align-items: center; justify-content: space-between; padding: 13px 0; border-bottom: 1px dashed var(--border); }
    .finance-row:last-child { border-bottom: none; }
    .finance-row .fname { display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600; color: var(--text); }
    .finance-row .fval { font-size: 14px; font-weight: 700; }
    .finance-row .dot { width: 8px; height: 8px; border-radius: 50%; }
    .alert-card { padding: 20px; display: flex; gap: 14px; align-items: flex-start; background: linear-gradient(135deg, #FBF7FF, #F2ECFF); border: 1px solid #E7DEFF; }
    .alert-card .icon-badge { background: #fff; color: var(--accent); box-shadow: 0 4px 10px -4px rgba(109,74,255,0.4); }
    .alert-card h4 { margin: 0 0 4px; font-size: 14px; }
    .alert-card p { margin: 0; font-size: 12.5px; color: var(--muted); line-height: 1.6; }
    .toolbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; gap: 12px; flex-wrap: wrap; }
    .search { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 10px 14px; min-width: 260px; flex: 1; max-width: 340px; }
    .search input { border: none; outline: none; font-size: 13.5px; width: 100%; font-family: inherit; background: transparent; }
    .search svg { width: 16px; height: 16px; color: var(--muted); flex-shrink: 0; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-size: 11.5px; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); font-weight: 700; padding: 14px; border-bottom: 1px solid var(--border); }
    td { padding: 14px; font-size: 13.5px; border-bottom: 1px solid var(--border); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    .table-wrap { padding: 22px; }
    .pill { padding: 5px 12px; border-radius: 20px; font-size: 11.5px; font-weight: 700; }
    .pill.paid { background: var(--success-soft); color: var(--success); }
    .pill.confirmed { background: var(--accent-blue-soft); color: var(--accent-blue); }
    .pill.cancelled { background: var(--danger-soft); color: var(--danger); }
    .pill.due { background: var(--danger-soft); color: var(--danger); }
    .pill.pending { background: var(--warning-soft); color: var(--warning); }
    .row-actions { display: flex; gap: 8px; }
    .icon-btn { width: 32px; height: 32px; border-radius: 9px; border: 1px solid var(--border); background: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--muted); }
    .icon-btn.accept { color: var(--success); border-color: #CDEFDD; }
    .icon-btn.reject { color: var(--danger); border-color: #F9D3D7; }
    .icon-btn:hover { background: var(--bg); }
    .approve-dept-btn { background: #6D4AFF; color: #fff; border: none; border-radius: 8px; padding: 7px 18px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    .approve-dept-btn:hover { background: #5a3ddb; }
    .person { display: flex; align-items: center; gap: 10px; }
    .person img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
    .person .pname { font-weight: 600; font-size: 13.5px; }
    .person .psub { font-size: 11.5px; color: var(--muted); }
    .tag-list { display: flex; gap: 6px; flex-wrap: wrap; }
    .tag { background: var(--accent-soft); color: var(--accent); padding: 3px 9px; border-radius: 7px; font-size: 11px; font-weight: 600; }
    .invoice-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px; }
    .stat-plain { padding: 20px 22px; }
    .stat-plain .lbl { font-size: 12px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 8px; }
    .stat-plain .num { font-size: 24px; font-weight: 700; }
    .form-card { padding: 26px; }
    .form-card h3 { margin: 0 0 18px; font-size: 15px; font-weight: 700; display: flex; align-items: center; justify-content: space-between; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 20px; margin-bottom: 22px; }
    .field label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 7px; }
    .field input, .field select { width: 100%; padding: 11px 13px; border-radius: 10px; border: 1px solid var(--border); font-size: 13.5px; font-family: inherit; outline: none; background: #FBFAFF; }
    .field input:focus { border-color: var(--accent); background: #fff; }
    .divider { height: 1px; background: var(--border); margin: 22px 0; }
    .total-row { display: flex; justify-content: flex-end; align-items: center; gap: 14px; padding-top: 16px; font-size: 15px; font-weight: 700; }
    .total-row .num { color: var(--accent); font-size: 19px; }
    .add-row-btn { display: flex; align-items: center; gap: 8px; color: var(--accent); font-size: 13px; font-weight: 600; cursor: pointer; margin-top: 6px; }

    .modal-overlay { position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,.45); display: none; align-items: center; justify-content: center; padding: 30px; }
    .modal-overlay.open { display: flex; }
    .modal-box { background: #fff; border-radius: var(--radius-lg); max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 30px 80px rgba(0,0,0,.35); padding: 32px; position: relative; animation: fade .2s ease; }
    .modal-close { position: absolute; top: 16px; right: 18px; background: none; border: none; font-size: 22px; cursor: pointer; color: var(--muted); line-height: 1; }
    .modal-close:hover { color: var(--text); }
    .modal-box h2 { margin: 0 0 4px; font-size: 19px; }
    .modal-box .sub { color: var(--muted); font-size: 13px; margin-bottom: 22px; }
    .modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 24px; margin-bottom: 20px; }
    .modal-field label { display: block; font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .3px; margin-bottom: 3px; }
    .modal-field .val { font-size: 14px; font-weight: 600; }
    .modal-section { margin-bottom: 20px; }
    .modal-section h3 { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; color: var(--muted); margin: 0 0 10px; padding-bottom: 6px; border-bottom: 1px solid var(--border); }
    .modal-total { display: flex; justify-content: space-between; align-items: center; padding: 16px 0 0; border-top: 2px solid var(--border); margin-top: 4px; }
    .modal-total .lbl { font-weight: 600; font-size: 15px; }
    .modal-total .num { font-size: 22px; font-weight: 800; color: var(--accent); }
    .modal-actions { display: flex; gap: 10px; margin-top: 22px; justify-content: flex-end; }
    .modal-box .tag-list { display: flex; gap: 6px; flex-wrap: wrap; }
    .modal-box .tag-list .tag { background: var(--accent-soft); color: var(--accent); padding: 3px 9px; border-radius: 7px; font-size: 11px; font-weight: 600; }
    @media(max-width:600px){ .modal-grid { grid-template-columns: 1fr; } }

    .dialog-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.65); display: flex; align-items: center; justify-content: center; z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.25s ease; }
    .dialog-overlay.active { opacity: 1; pointer-events: auto; }
    .dialog-box { background: #1a1a2e; border: 1px solid #333; border-radius: 16px; padding: 32px 40px; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.6); transform: scale(0.9); transition: transform 0.25s ease; }
    .dialog-overlay.active .dialog-box { transform: scale(1); }
    .dialog-icon { width: 48px; height: 48px; border-radius: 50%; background: #6D4AFF; color: #fff; font-size: 24px; font-weight: 700; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; }
    .dialog-text { color: #ddd; font-size: 15px; line-height: 1.5; margin: 0 0 24px; }
    .dialog-btn { background: #6D4AFF; color: #fff; border: none; border-radius: 8px; padding: 10px 36px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    .dialog-btn:hover { background: #5a3ddb; }

    @media(max-width:1100px) {
      .grid-top, .bottom-grid, .mini-grid { grid-template-columns: 1fr; }
      .invoice-stats { grid-template-columns: 1fr; }
      .form-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>

<body>
  <div class="app">

    <!-- SIDEBAR -->
    <div class="sidebar">
      <div class="brand"><span class="dot">✦</span> EventEase</div>

      <div class="nav-item active" data-page="dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="3" width="7" height="9" rx="2" />
          <rect x="14" y="3" width="7" height="5" rx="2" />
          <rect x="14" y="12" width="7" height="9" rx="2" />
          <rect x="3" y="16" width="7" height="5" rx="2" />
        </svg>
        Dashboard
      </div>
      <div class="nav-item" data-page="request">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        Request
      </div>
      <div class="nav-item" data-page="service">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="3" />
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
        </svg>
        Service
      </div>
      <div class="nav-item" data-page="departments">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        Departments
      </div>
      <a href="budget.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 1v22" />
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
        </svg>
        Budget
      </a>
      <div class="nav-item" data-page="invoice">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
          <polyline points="14 2 14 8 20 8" />
          <line x1="8" y1="13" x2="16" y2="13" />
          <line x1="8" y1="17" x2="16" y2="17" />
        </svg>
        Invoice
      </div>
      <div class="nav-item" data-page="report">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 3v18h18" />
          <path d="M18 17V9" />
          <path d="M13 17V5" />
          <path d="M8 17v-3" />
        </svg>
        Report
      </div>

      <div class="sidebar-footer">
        <b><?= htmlspecialchars($adminName) ?></b>
        <?= htmlspecialchars($roleLabel) ?>
        <div style="margin-top:10px"><a href="index.php?logout=1" style="color:var(--danger);font-size:12px;text-decoration:none;font-weight:600">Logout</a></div>
      </div>
    </div>

    <!-- MAIN -->
    <div class="main">

      <!-- shared topbar rendered per page via JS-friendly duplicate blocks -->

      <!-- DASHBOARD -->
      <div class="page active" id="page-dashboard">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Dashboard</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>

        <div class="grid-top">
          <div class="card hero-stat violet">
            <div class="decor"></div>
            <div class="icon-badge"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
              </svg></div>
            <div class="num"><?= $clientRequestsStr ?></div>
            <div class="lbl">Client Requests this month</div>
          </div>
          <div class="card hero-stat blue">
            <div class="decor"></div>
            <div class="icon-badge"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
              </svg></div>
            <div class="num"><?= $activeCoworkersStr ?></div>
            <div class="lbl">Active co-workers</div>
          </div>
        </div>

        <div class="mini-grid">
          <div class="card mini-card">
            <div class="icon-badge purple"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 10c0 7-9 12-9 12s-9-5-9-12a9 9 0 0 1 18 0z" />
                <circle cx="12" cy="10" r="3" />
              </svg></div>
            <div>
              <div class="num"><?= $venuesBookedStr ?></div>
              <div class="lbl">Venues booked this week</div>
            </div>
          </div>
          <div class="card mini-card">
            <div class="icon-badge red"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
              </svg></div>
            <div>
              <div class="num"><?= number_format($pendingCount) ?></div>
              <div class="lbl">Requests pending</div>
            </div>
          </div>
          <div class="card mini-card">
            <div class="icon-badge blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3" />
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82" />
                <path d="M4.6 9a1.65 1.65 0 0 0-.33-1.82" />
              </svg></div>
            <div>
              <div class="num"><?= $totalServicesStr ?></div>
              <div class="lbl">Total bookings</div>
            </div>
          </div>
          <div class="card mini-card">
            <div class="icon-badge orange"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 9v4" />
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg></div>
            <div>
              <div class="num"><?= $bookingsConfirmedStr ?></div>
              <div class="lbl">Confirmed bookings</div>
            </div>
          </div>
        </div>

        <div class="bottom-grid">
          <div class="card finance-card">
            <h3>Finance overview</h3>
            <div class="finance-row">
              <div class="fname"><span class="dot" style="background:var(--success)"></span>Paid / Confirmed</div>
              <div class="fval">$<?= $financePaid ?></div>
            </div>
            <div class="finance-row">
              <div class="fname"><span class="dot" style="background:var(--accent)"></span>Pending</div>
              <div class="fval">$<?= $financePending ?></div>
            </div>
            <div class="finance-row">
              <div class="fname"><span class="dot" style="background:var(--accent-blue)"></span>Grand Total</div>
              <div class="fval">$<?= $grandTotal ?></div>
            </div>
          </div>

          <div class="card alert-card">
            <div class="icon-badge"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg></div>
            <div>
              <h4>Admin Alert</h4>
              <p><?= $alertMsg ?></p>
            </div>
          </div>
        </div>
      </div>

      <!-- CLIENT REQUEST -->
      <div class="page" id="page-request">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Client Requests</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>

        <div class="toolbar">
          <div class="tabs">
            <div class="tab active" data-tab="req" data-val="booked">Booked</div>
            <div class="tab" data-tab="req" data-val="week">This Week</div>
            <div class="tab" data-tab="req" data-val="month">This Month</div>
            <div class="tab" data-tab="req" data-val="pending">Paid Clients</div>
            <div class="tab" data-tab="req" data-val="rejected">Rejected</div>
          </div>
          <div class="search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg><input placeholder="Search clients..."></div>
        </div>

        <?php if ($actionMsg): ?>
          <div class="card" style="padding:14px 20px;margin-bottom:16px;font-size:13px;font-weight:600;color:var(--success);border-left:4px solid var(--success)"><?= htmlspecialchars($actionMsg) ?></div>
        <?php endif; ?>

        <div id="request-booked" style="display:block">
          <div class="card table-wrap" style="padding:0;overflow:hidden">
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Event</th>
                    <th>Venue</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($bookedRequests) === 0): ?>
                    <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No booked clients yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($bookedRequests as $i => $r): ?>
                    <tr data-booking-id="<?= $r['id'] ?>">
                      <td style="font-weight:600"><?= $i + 1 ?></td>
                      <td>
                        <div class="person">
                          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($r['user_name'], 0, 1)) ?></span>
                          <div>
                            <div class="pname"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="psub"><?= htmlspecialchars($r['user_email']) ?></div>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($r['event_name'] ?: $r['event_type']) ?></td>
                      <td><?= htmlspecialchars($r['venue_name']) ?></td>
                      <td><?= $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—' ?> — <?= $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—' ?></td>
                      <td style="font-weight:700">$<?= number_format($r['total_amount'], 2) ?></td>
                      <td><span class="pill <?= $r['status'] ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div id="request-week" style="display:none">
          <div class="card table-wrap" style="padding:0;overflow:hidden">
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Event</th>
                    <th>Venue</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($thisWeekRequests) === 0): ?>
                    <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No bookings this week.</td></tr>
                  <?php else: ?>
                    <?php foreach ($thisWeekRequests as $i => $r): ?>
                    <tr data-booking-id="<?= $r['id'] ?>">
                      <td style="font-weight:600"><?= $i + 1 ?></td>
                      <td>
                        <div class="person">
                          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($r['user_name'], 0, 1)) ?></span>
                          <div>
                            <div class="pname"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="psub"><?= htmlspecialchars($r['user_email']) ?></div>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($r['event_name'] ?: $r['event_type']) ?></td>
                      <td><?= htmlspecialchars($r['venue_name']) ?></td>
                      <td><?= $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—' ?> — <?= $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—' ?></td>
                      <td style="font-weight:700">$<?= number_format($r['total_amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div id="request-month" style="display:none">
          <div class="card table-wrap" style="padding:0;overflow:hidden">
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Event</th>
                    <th>Venue</th>
                    <th>Date</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($thisMonthRequests) === 0): ?>
                    <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No events this month.</td></tr>
                  <?php else: ?>
                    <?php foreach ($thisMonthRequests as $i => $r): ?>
                    <tr data-booking-id="<?= $r['id'] ?>">
                      <td style="font-weight:600"><?= $i + 1 ?></td>
                      <td>
                        <div class="person">
                          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($r['user_name'], 0, 1)) ?></span>
                          <div>
                            <div class="pname"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="psub"><?= htmlspecialchars($r['user_email']) ?></div>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($r['event_name'] ?: $r['event_type']) ?></td>
                      <td><?= htmlspecialchars($r['venue_name']) ?></td>
                      <td><?= $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—' ?> — <?= $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—' ?></td>

                      <td style="font-weight:700">$<?= number_format($r['total_amount'], 2) ?></td>
                      <td><span class="pill <?= $r['status'] ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div id="request-pending" style="display:none">
          <div class="card table-wrap" style="padding:0;overflow:hidden">
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Event</th>
                    <th>Venue</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($pendingConfirmRequests) === 0): ?>
                    <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted)">No paid clients awaiting confirmation.</td></tr>
                  <?php else: ?>
                    <?php foreach ($pendingConfirmRequests as $i => $r): ?>
                    <tr data-booking-id="<?= $r['id'] ?>">
                      <td style="font-weight:600"><?= $i + 1 ?></td>
                      <td>
                        <div class="person">
                          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($r['user_name'], 0, 1)) ?></span>
                          <div>
                            <div class="pname"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="psub"><?= htmlspecialchars($r['user_email']) ?></div>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($r['event_name'] ?: $r['event_type']) ?></td>
                      <td><?= htmlspecialchars($r['venue_name']) ?></td>
                      <td><?= $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—' ?> — <?= $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—' ?></td>
                      <td style="font-weight:700">$<?= number_format($r['total_amount'], 2) ?></td>
                      <td><span class="pill <?= $r['status'] ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span></td>
                      <td>
                        <div class="row-actions">
                          <a href="index.php?page=dashboard&action=confirm&id=<?= $r['id'] ?>" class="icon-btn accept" title="Confirm & send email">✓</a>
                          <a href="index.php?page=dashboard&action=reject&id=<?= $r['id'] ?>" class="icon-btn reject" title="Reject" onclick="return confirm('Reject this booking?')">✕</a>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div id="request-rejected" style="display:none">
          <div class="card table-wrap" style="padding:0;overflow:hidden">
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Client</th>
                    <th>Event</th>
                    <th>Venue</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($rejectedRequests) === 0): ?>
                    <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted)">No rejected bookings.</td></tr>
                  <?php else: ?>
                    <?php foreach ($rejectedRequests as $i => $r): ?>
                    <tr data-booking-id="<?= $r['id'] ?>">
                      <td style="font-weight:600"><?= $i + 1 ?></td>
                      <td>
                        <div class="person">
                          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($r['user_name'], 0, 1)) ?></span>
                          <div>
                            <div class="pname"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="psub"><?= htmlspecialchars($r['user_email']) ?></div>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($r['event_name'] ?: $r['event_type']) ?></td>
                      <td><?= htmlspecialchars($r['venue_name']) ?></td>
                      <td><?= $r['event_date'] ? date('M d, Y', strtotime($r['event_date'])) : '—' ?> — <?= $r['end_date'] ? date('M d, Y', strtotime($r['end_date'])) : '—' ?></td>
                      <td style="font-weight:700">$<?= number_format($r['total_amount'], 2) ?></td>
                      <td><span class="pill <?= $r['status'] ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span></td>
                      <td>
                        <a href="index.php?page=dashboard&action=confirm&id=<?= $r['id'] ?>" class="icon-btn accept" title="Re-confirm this booking">✓</a>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- SERVICE -->
      <div class="page" id="page-service">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Services</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>

        <div class="toolbar">
          <div class="tabs">
            <div class="tab active" data-tab="svc" data-val="pending">Pending Approval</div>
            <div class="tab" data-tab="svc" data-val="staff">Staff</div>
            <div class="tab" data-tab="svc" data-val="admin">Admin</div>
          </div>
          <div style="display:flex; gap:10px;">
            <div class="search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
              </svg><input placeholder="Search team..."></div>
            <?php if ($adminRole === 'admin'): ?>
            <button class="btn btn-primary" onclick="openAddStaff()">+ Add New Staff</button>
            <?php endif; ?>
          </div>
        </div>

        <?php
        function deptDisplay($dept, $emojis) {
          if (empty($dept)) return '<span style="color:#bbb">—</span>';
          $list = array_filter(array_map('trim', explode(',', $dept)));
          $parts = [];
          foreach ($list as $d) {
            $e = $emojis[$d] ?? '📋';
            $parts[] = '<span style="display:inline-flex;align-items:center;gap:3px;font-size:11px;background:#f0ebff;padding:2px 8px;border-radius:10px;white-space:nowrap">' . $e . ' ' . htmlspecialchars($d) . '</span>';
          }
          return '<span style="display:flex;flex-wrap:wrap;gap:4px">' . implode('', $parts) . '</span>';
        }
        ?>
        <!-- Pending Approval -->
        <div id="svc-pending" class="card table-wrap" style="padding:0;overflow:hidden">
          <div style="overflow-x:auto">
            <table>
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Department</th>
                  <th>Requested</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($pendingStaff) === 0): ?>
                  <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No pending approvals.</td></tr>
                <?php else: ?>
                  <?php foreach (array_values($pendingStaff) as $i => $s): ?>
                  <tr>
                    <td><?= $i + 1 ?>.</td>
                    <td>
                      <div class="person">
                        <span style="width:34px;height:34px;border-radius:50%;background:#f5a623;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($s['name'], 0, 1)) ?></span>
                        <span class="pname"><?= htmlspecialchars($s['name']) ?></span>
                      </div>
                    </td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><span class="tag" style="background:#fff3cd;color:#856404"><?= htmlspecialchars(ucfirst($s['role'])) ?></span></td>
                    <td><?= deptDisplay($s['department'] ?? '', $deptEmojisGlobal) ?></td>
                    <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                    <td>
                      <div class="row-actions">
                        <?php if ($adminRole === 'admin'): ?>
                        <a href="index.php?page=dashboard&action=approve_staff&id=<?= $s['id'] ?>" class="icon-btn accept" title="Approve">✓</a>
                        <button class="icon-btn reject delete-staff-btn" data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>" title="Reject">✕</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Approved Staff -->
        <div id="svc-staff" class="card table-wrap" style="padding:0;overflow:hidden;display:none">
          <div style="overflow-x:auto">
            <table>
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Department</th>
                  <th>Added</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($approvedStaff) === 0): ?>
                  <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No staff members.</td></tr>
                <?php else: ?>
                  <?php foreach (array_values($approvedStaff) as $i => $s): ?>
                  <tr>
                    <td><?= $i + 1 ?>.</td>
                    <td>
                      <div class="person">
                        <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($s['name'], 0, 1)) ?></span>
                        <span class="pname"><?= htmlspecialchars($s['name']) ?></span>
                      </div>
                    </td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><span class="tag" style="background:#d5e8f5;color:#1565c0"><?= htmlspecialchars(ucfirst($s['role'])) ?></span></td>
                    <td><?= deptDisplay($s['department'] ?? '', $deptEmojisGlobal) ?></td>
                    <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                    <td>
                      <div class="row-actions">
                        <button class="icon-btn edit-staff-btn" data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>" title="Reset password">✎</button>
                        <?php if ($adminRole === 'admin' && (int)$s['id'] !== (int)$_SESSION['admin_id']): ?>
                        <button class="icon-btn reject delete-staff-btn" data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>" title="Remove staff">✕</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Admin -->
        <div id="svc-admin" class="card table-wrap" style="padding:0;overflow:hidden;display:none">
          <div style="overflow-x:auto">
            <table>
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Department</th>
                  <th>Added</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($adminMembers) === 0): ?>
                  <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No admin members.</td></tr>
                <?php else: ?>
                  <?php foreach (array_values($adminMembers) as $i => $s): ?>
                  <tr>
                    <td><?= $i + 1 ?>.</td>
                    <td>
                      <div class="person">
                        <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($s['name'], 0, 1)) ?></span>
                        <span class="pname"><?= htmlspecialchars($s['name']) ?></span>
                      </div>
                    </td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><span class="tag" style="background:#e8d5f5;color:#6a1b9a"><?= htmlspecialchars(ucfirst($s['role'])) ?></span></td>
                    <td><?= deptDisplay($s['department'] ?? '', $deptEmojisGlobal) ?></td>
                    <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                    <td>
                      <div class="row-actions">
                        <button class="icon-btn edit-staff-btn" data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>" title="Reset password">✎</button>
                        <?php if ($adminRole === 'admin' && (int)$s['id'] !== (int)$_SESSION['admin_id']): ?>
                        <button class="icon-btn reject delete-staff-btn" data-id="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>" title="Remove staff">✕</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Staff Edit Modal -->
      <div class="dialog-overlay" id="staffEditOverlay">
        <div class="dialog-box" style="max-width:380px">
          <div class="dialog-icon">✎</div>
          <div style="color:#ddd;font-size:15px;margin-bottom:4px">Reset Password</div>
          <div id="staffEditName" style="color:#999;font-size:13px;margin-bottom:20px"></div>
          <form method="post">
            <input type="hidden" name="staff_id" id="staffEditId">
            <input type="password" name="new_password" placeholder="New password (min 6 chars)" required style="width:100%;padding:12px 14px;border:1px solid #333;border-radius:8px;background:#111;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:16px">
            <div style="display:flex;gap:10px">
              <button type="button" class="dialog-btn" style="flex:1;background:#333" onclick="closeStaffEdit()">Cancel</button>
              <button type="submit" name="reset_password" class="dialog-btn" style="flex:1">Reset</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Add Staff Modal -->
      <?php if ($adminRole === 'admin'): ?>
      <div class="dialog-overlay" id="addStaffOverlay">
        <div class="dialog-box" style="max-width:380px">
          <div class="dialog-icon" style="background:#6D4AFF">+</div>
          <div style="color:#ddd;font-size:15px;margin-bottom:20px">Add New Staff</div>
          <form method="post">
            <input type="text" name="name" placeholder="Full Name" required style="width:100%;padding:12px 14px;border:1px solid #333;border-radius:8px;background:#111;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:12px">
            <input type="email" name="email" placeholder="Email" required style="width:100%;padding:12px 14px;border:1px solid #333;border-radius:8px;background:#111;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:12px">
            <input type="password" name="password" placeholder="Password (min 6 chars)" required style="width:100%;padding:12px 14px;border:1px solid #333;border-radius:8px;background:#111;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:12px">
            <select name="role" style="width:100%;padding:12px 14px;border:1px solid #333;border-radius:8px;background:#111;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:16px">
              <option value="staff">Staff</option>
              <option value="admin">Admin</option>
            </select>
            <div style="display:flex;gap:10px">
              <button type="button" class="dialog-btn" style="flex:1;background:#333" onclick="closeAddStaff()">Cancel</button>
              <button type="submit" name="add_staff" class="dialog-btn" style="flex:1">Add</button>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>

      <!-- Staff Details Modal (view + approve + manage departments) -->
      <div class="dialog-overlay" id="editDeptsOverlay">
        <div class="dialog-box" style="max-width:480px;padding:0;overflow:hidden">
          <div style="background:linear-gradient(135deg,#6D4AFF,#4C6FEF);padding:28px 32px 20px;text-align:center">
            <div id="editDeptsAvatar" style="width:52px;height:52px;border-radius:50%;background:rgba(255,255,255,0.2);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;margin-bottom:6px">JS</div>
            <div id="editDeptsStaffName" style="color:#fff;font-size:17px;font-weight:600"></div>
            <div id="editDeptsStaffEmail" style="color:rgba(255,255,255,0.6);font-size:13px;margin-top:2px"></div>
            <div id="editDeptsAccStatus" style="margin-top:10px"></div>
          </div>
          <div style="padding:20px 24px 24px">
            <form method="post" id="editDeptsForm">
              <input type="hidden" name="staff_id" id="editDeptsStaffId">
              <div style="font-size:14px;font-weight:600;color:#1B1730;margin-bottom:10px">Departments</div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px">
                <?php
$deptEmojisLocal = [
  'Photography' => '📸', 'Music' => '🎵', 'Decoration Design' => '🎨',
  'Itorero' => '🎭', 'Buffet Service' => '🍽️', 'Master of Ceremony' => '🎤',
];
                foreach ($deptEmojisLocal as $deptName => $emoji):
                ?>
                <label style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:#f5f3ff;border-radius:10px;border:2px solid #e8e4f7;cursor:pointer;font-size:13px;color:#1B1730;font-weight:500;transition:all 0.2s" class="dept-check-label" onmouseover="this.style.borderColor='#c5b8f5'" onmouseout="this.style.borderColor=this.querySelector('input').checked?'#6D4AFF':'#e8e4f7'">
                  <input type="checkbox" name="departments[]" value="<?= htmlspecialchars($deptName) ?>" style="display:none" onchange="this.closest('label').style.borderColor=this.checked?'#6D4AFF':'#e8e4f7';this.closest('label').style.background=this.checked?'#ede6ff':'#f5f3ff'">
                  <span style="font-size:18px"><?= $emoji ?></span>
                  <?= htmlspecialchars($deptName) ?>
                  <span style="margin-left:auto;font-size:11px;color:#6D4AFF;opacity:0;transition:opacity 0.2s" class="check-mark">✓</span>
                </label>
                <?php endforeach; ?>
                <script>
                  // Init labels on load (for check-mark visibility)
                  document.querySelectorAll('#editDeptsOverlay .dept-check-label').forEach(function(lbl) {
                    var cb = lbl.querySelector('input');
                    var mark = lbl.querySelector('.check-mark');
                    if (cb.checked) { lbl.style.borderColor='#6D4AFF'; lbl.style.background='#ede6ff'; mark.style.opacity='1'; }
                    cb.addEventListener('change', function() { mark.style.opacity = this.checked ? '1' : '0'; });
                  });
                </script>
              </div>
              <div id="editDeptsStatus" style="font-size:11px;color:#888;margin-bottom:14px;display:flex;flex-wrap:wrap;gap:6px;min-height:20px"></div>
              <div style="display:flex;gap:10px">
                <button type="button" class="dialog-btn" style="flex:1;background:#eee;color:#666;font-weight:500" onclick="closeEditDepts()">Cancel</button>
                <button type="submit" name="update_staff_depts" class="dialog-btn" style="flex:1;background:#6D4AFF;font-weight:600">Save Changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- DEPARTMENTS -->
      <div class="page" id="page-departments">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Staff Departments</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= $initials ?></div>
          </div>
        </div>

        <div class="tabs" style="margin-bottom:16px">
          <div class="tab active" data-tab="dept" data-val="all">All</div>
          <div class="tab" data-tab="dept" data-val="nodept">No Department</div>
          <div class="tab" data-tab="dept" data-val="pending">Pending</div>
          <div class="tab" data-tab="dept" data-val="approved">Approved</div>
        </div>

<?php
// Pre-render rows for each filter
function renderDeptRows($staffDeptMap, $filterMode = 'all') {
  global $deptEmojisGlobal;
  $counter = 0;
  $html = '';
  foreach ($staffDeptMap as $sid => $sdm):
    $as = $sdm['account_status'] ?? 'approved';
    $hasDepts = !empty($sdm['depts']);
    $hasApprovedDept = false;
    $allDeptsPending = true;
    foreach ($sdm['depts'] as $d) {
      if ($d['status'] === 'approved') $hasApprovedDept = true;
      if ($d['status'] === 'approved') $allDeptsPending = false;
    }
    // Determine display status
    $displayStatus = ($as === 'approved' && $hasApprovedDept) ? 'approved' : 'pending';
    // Filter
    if ($filterMode === 'nodept' && $hasDepts) continue;
    if ($filterMode === 'pending' && (!$hasDepts || $hasApprovedDept)) continue;
    if ($filterMode === 'approved' && !$hasApprovedDept) continue;
    $counter++;
    $accColor = $displayStatus === 'approved' ? '#4caf50' : '#f5a623';
    $accBg   = $displayStatus === 'approved' ? '#e8f5e9' : '#fff8e1';
    $deptBadges = '';
    foreach ($sdm['depts'] as $d) {
      $e = $deptEmojisGlobal[$d['department']] ?? '📋';
      $statusColor = $d['status'] === 'approved' ? '#4caf50' : '#f5a623';
      $statusLabel = $d['status'] === 'approved' ? 'Approved' : 'Pending';
      $deptBadges .= '<span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;background:#f0ebff;padding:3px 10px;border-radius:12px;white-space:nowrap;border-left:3px solid '.$statusColor.'" title="'.$statusLabel.'">'.$e.' '.htmlspecialchars($d['department']).'</span> ';
    }
    // Extra action button for pending tab
    $extraBtn = '';
    if ($filterMode === 'pending' && $allDeptsPending && $hasDepts) {
      $extraBtn = '<form method="post" style="display:inline"><input type="hidden" name="staff_id" value="'.$sid.'"><button type="submit" name="approve_staff_depts" class="approve-dept-btn">Approve</button></form>';
    }
    $html .= '<tr>
      <td>'.$counter.'</td>
      <td>
        <div class="person staff-click" data-sid="'.$sid.'" style="cursor:pointer">
          <span style="width:34px;height:34px;border-radius:50%;background:#6D4AFF;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0">'.strtoupper(substr($sdm['name'], 0, 1)).'</span>
          <span class="pname">'.htmlspecialchars($sdm['name']).'</span>
        </div>
      </td>
      <td>'.htmlspecialchars($sdm['email']).'</td>
      <td><span style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:12px;background:'.$accBg.';color:'.$accColor.'">'.ucfirst($displayStatus).'</span></td>
      <td><span style="display:flex;flex-wrap:wrap;gap:5px">'.($deptBadges ?: '<span style="color:#bbb">—</span>').'</span></td>
      <td style="text-align:right;white-space:nowrap">'.$extraBtn.'<button class="icon-btn edit-staff-depts-btn" data-sid="'.$sid.'" data-name="'.htmlspecialchars($sdm['name'], ENT_QUOTES).'" title="Manage departments" style="margin-left:4px">✎</button></td>
    </tr>';
  endforeach;
  if ($counter === 0):
    $labels = ['all'=>'', 'nodept'=>'no-department', 'pending'=>'pending', 'approved'=>'approved'];
    $label = $labels[$filterMode] ?? '';
    $html .= '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No '.$label.' staff members.</td></tr>';
  endif;
  return $html;
}
$rowsAll = renderDeptRows($staffDeptMap, 'all');
$rowsNoDept = renderDeptRows($staffDeptMap, 'nodept');
$rowsPending = renderDeptRows($staffDeptMap, 'pending');
$rowsApproved = renderDeptRows($staffDeptMap, 'approved');
?>

        <div class="card table-wrap" style="padding:0;overflow:hidden">
          <div style="overflow-x:auto">
            <table id="dept-all">
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Staff</th>
                  <th>Email</th>
                  <th>Account</th>
                  <th>Departments</th>
                  <th></th>
                </tr>
              </thead>
              <tbody><?= $rowsAll ?></tbody>
            </table>
            <table id="dept-nodept" style="display:none">
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Staff</th>
                  <th>Email</th>
                  <th>Account</th>
                  <th>Departments</th>
                  <th></th>
                </tr>
              </thead>
              <tbody><?= $rowsNoDept ?></tbody>
            </table>
            <table id="dept-pending" style="display:none">
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Staff</th>
                  <th>Email</th>
                  <th>Account</th>
                  <th>Departments</th>
                  <th></th>
                </tr>
              </thead>
              <tbody><?= $rowsPending ?></tbody>
            </table>
            <table id="dept-approved" style="display:none">
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Staff</th>
                  <th>Email</th>
                  <th>Account</th>
                  <th>Departments</th>
                  <th></th>
                </tr>
              </thead>
              <tbody><?= $rowsApproved ?></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- INVOICE / VENUE LIST -->
      <div class="page" id="page-invoice">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Venue Invoices</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>

        <div class="invoice-stats">
          <div class="card stat-plain">
            <div class="lbl">Paid today</div>
            <div class="num">$<?= $paidToday ?></div>
          </div>
          <div class="card stat-plain">
            <div class="lbl">Paid this month</div>
            <div class="num">$<?= $paidThisMonth ?></div>
          </div>
          <div class="card stat-plain">
            <div class="lbl">Outstanding</div>
            <div class="num">$<?= $outstandingTotal ?></div>
          </div>
        </div>

        <div class="toolbar">
          <div class="search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg><input placeholder="Search invoices..."></div>
          <div style="display:flex; gap:10px;">
            <button class="btn btn-ghost">⇩ Report as PDF</button>
            <button class="btn btn-primary" id="btn-add-venue">+ Add New Venue</button>
          </div>
        </div>

        <div class="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Invoice no.</th>
                <th>Team/Personnel</th>
                <th>Total</th>
                <th>Status</th>
                <th>Amount due</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($invoices) === 0): ?>
                <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No invoices yet.</td></tr>
              <?php else: ?>
                <?php foreach ($invoices as $i => $inv): ?>
                <tr>
                  <td style="font-weight:600">#<?= str_pad($inv['id'], 4, '0', STR_PAD_LEFT) ?></td>
                  <td><?= htmlspecialchars($inv['user_name']) ?></td>
                  <td style="font-weight:700">$<?= number_format($inv['total_amount'], 2) ?></td>
                  <td><span class="pill <?= $inv['status'] ?>"><?= htmlspecialchars(ucfirst($inv['status'])) ?></span></td>
                  <td><?= $inv['status'] === 'paid' ? '$0' : '$' . number_format($inv['total_amount'], 2) ?></td>
                  <td><?= date('M d, Y', strtotime($inv['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ADD VENUE (nested inside invoice flow) -->
      <div class="page" id="page-addvenue">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?> / Invoice</div>
        <div class="topbar">
          <h1>Add Venue Invoice</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>

        <div class="card form-card">
          <h3>Invoice details <span style="font-weight:500; font-size:12px; color:var(--muted);">Currency: USD</span></h3>
          <div class="form-grid">
            <div class="field"><label>Venue name</label><input placeholder="e.g. Kigali Serena Gardens"></div>
            <div class="field"><label>Invoice date</label><input type="date"></div>
            <div class="field"><label>Invoice number</label><input placeholder="INV-0148"></div>
            <div class="field"><label>Amount</label><input placeholder="$0.00"></div>
            <div class="field"><label>Booking rate</label><input placeholder="per day / per event"></div>
            <div class="field"><label>Due date</label><input type="date"></div>
          </div>

          <div class="divider"></div>

          <h3>Item details</h3>
          <table>
            <thead>
              <tr>
                <th>No.</th>
                <th>Description</th>
                <th>Qty</th>
                <th>Rate</th>
                <th>Tax</th>
                <th>Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>01</td>
                <td>Garden space</td>
                <td>1</td>
                <td>$8,070</td>
                <td>7%</td>
                <td>$8,635</td>
              </tr>
              <tr>
                <td>02</td>
                <td>Projector &amp; AV setup</td>
                <td>2</td>
                <td>$1,420</td>
                <td>7%</td>
                <td>$3,039</td>
              </tr>
              <tr>
                <td>03</td>
                <td>Catering staff</td>
                <td>4</td>
                <td>$390</td>
                <td>0%</td>
                <td>$1,560</td>
              </tr>
            </tbody>
          </table>
          <div class="add-row-btn">+ Add item row</div>

          <div class="total-row">Total &nbsp; <span class="num">$13,234</span></div>

          <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
            <button class="btn btn-ghost" id="btn-cancel-venue">Cancel</button>
            <button class="btn btn-primary">Save invoice</button>
          </div>
        </div>
      </div>

      <!-- REPORT (simple placeholder consistent with style) -->
      <div class="page" id="page-report">
        <div class="crumb"><?= htmlspecialchars($roleLabel) ?></div>
        <div class="topbar">
          <h1>Reports</h1>
          <div class="profile">
            <div class="info">
              <div class="role"><?= htmlspecialchars($roleLabel) ?></div>
              <div class="name"><?= htmlspecialchars($adminName) ?></div>
            </div>
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
          </div>
        </div>
        <div class="card" style="padding:60px; text-align:center; color:var(--muted);">
          <div style="font-size:15px; font-weight:600; color:var(--text); margin-bottom:6px;">No report generated yet</div>
          <div style="font-size:13px;">Pick a date range from the Invoice tab and export as PDF to see it here.</div>
        </div>
      </div>

    </div>
  </div>

  <!-- DETAIL MODAL -->
  <div class="modal-overlay" id="detail-modal">
    <div class="modal-box">
      <button class="modal-close" id="modal-close">&times;</button>
      <h2 id="modal-name"></h2>
      <div class="sub" id="modal-email"></div>

      <div class="modal-section">
        <h3>Event Details</h3>
        <div class="modal-grid">
          <div class="modal-field"><label>Event Name</label><div class="val" id="md-event-name"></div></div>
          <div class="modal-field"><label>Type</label><div class="val" id="md-event-type"></div></div>
          <div class="modal-field"><label>Guests</label><div class="val" id="md-guests"></div></div>
          <div class="modal-field"><label>Budget</label><div class="val" id="md-budget"></div></div>
          <div class="modal-field"><label>Date</label><div class="val" id="md-date"></div></div>
          <div class="modal-field"><label>End Date</label><div class="val" id="md-end-date"></div></div>
        </div>
      </div>

      <div class="modal-section">
        <h3>Venue &amp; Decoration</h3>
        <div class="modal-grid">
          <div class="modal-field"><label>Venue</label><div class="val" id="md-venue"></div></div>
          <div class="modal-field"><label>Decoration</label><div class="val" id="md-deco"></div></div>
        </div>
      </div>

      <div class="modal-section">
        <h3>Services</h3>
        <div id="md-services"></div>
      </div>

      <div class="modal-section" id="md-menu-section" style="display:none">
        <h3>Menu</h3>
        <div class="modal-grid">
          <div class="modal-field"><label>Meal Time</label><div class="val" id="md-mealtime"></div></div>
        </div>
        <div id="md-menu-items"></div>
      </div>

      <div class="modal-section">
        <h3>Pricing Breakdown</h3>
        <div id="md-pricing"></div>
        <div class="modal-total">
          <span class="lbl">Total</span>
          <span class="num" id="md-total"></span>
        </div>
      </div>

      <div class="modal-section">
        <h3>Payment</h3>
        <div class="modal-grid">
          <div class="modal-field"><label>Method</label><div class="val" id="md-method"></div></div>
          <div class="modal-field"><label>Status</label><div class="val" id="md-status"></div></div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn btn-ghost" onclick="printModal()">🖨 Print Invoice</button>
        <button class="btn btn-primary" id="modal-close-btn">Close</button>
          </div>
        </div>
      </div>

  <script>
    // ── Booking data from PHP ──
    const allBookings = <?= $allBookingsJson ?>;

    // ── Detail modal ──
    const modal = document.getElementById('detail-modal');
    function openBooking(id) {
      const b = allBookings.find(r => r.id === id);
      if (!b) return;

      document.getElementById('modal-name').textContent  = b.user_name;
      document.getElementById('modal-email').textContent = b.user_email;
      document.getElementById('md-event-name').textContent = b.event_name || '—';
      document.getElementById('md-event-type').textContent = b.event_type || '—';
      document.getElementById('md-guests').textContent  = b.guests ? b.guests.toLocaleString() : '—';
      document.getElementById('md-budget').textContent   = b.budget ? '$' + b.budget : '—';
      document.getElementById('md-date').textContent     = b.event_date;
      document.getElementById('md-end-date').textContent = b.end_date;
      document.getElementById('md-venue').textContent    = b.venue_name || '—';
      document.getElementById('md-deco').textContent     = b.decoration || '—';

      // Services
      const svcEl = document.getElementById('md-services');
      if (b.services && b.services.length) {
        svcEl.innerHTML = '<div class="tag-list">' + b.services.map(s => '<span class="tag">' + s + '</span>').join('') + '</div>';
      } else {
        svcEl.innerHTML = '<span style="color:var(--muted);font-size:13px">No additional services.</span>';
      }

      // Menu
      const menuSec = document.getElementById('md-menu-section');
      if (b.meal_time) {
        menuSec.style.display = 'block';
        document.getElementById('md-mealtime').textContent = b.meal_time;
        const menuEl = document.getElementById('md-menu-items');
        if (b.menu_items && b.menu_items.length) {
          menuEl.innerHTML = '<div class="tag-list">' + b.menu_items.map(m => '<span class="tag">' + (typeof m === 'object' ? (m.name || JSON.stringify(m)) : m) + '</span>').join('') + '</div>';
        } else {
          menuEl.innerHTML = '<span style="color:var(--muted);font-size:13px">No menu items selected.</span>';
        }
      } else {
        menuSec.style.display = 'none';
      }

      // Pricing
      const priceRows = [
        ['Venue', b.venue_price],
        ['Decoration', b.decoration_price],
        ['Services', b.services_price],
      ];
      if (b.meal_time) priceRows.push(['Menu', b.menu_price]);
      document.getElementById('md-pricing').innerHTML = priceRows.map(p =>
        '<div class="finance-row"><div class="fname">' + p[0] + '</div><div class="fval">$' + p[1] + '</div></div>'
      ).join('');
      document.getElementById('md-total').textContent = '$' + b.total_amount;

      // Payment
      document.getElementById('md-method').textContent = b.payment_method ? b.payment_method.charAt(0).toUpperCase() + b.payment_method.slice(1) : '—';
      document.getElementById('md-status').textContent = b.status ? b.status.charAt(0).toUpperCase() + b.status.slice(1) : '—';

      modal.classList.add('open');
    }

    function closeModal() { modal.classList.remove('open'); }
    document.getElementById('modal-close').addEventListener('click', closeModal);
    document.getElementById('modal-close-btn').addEventListener('click', closeModal);
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    function printModal() {
      const content = document.querySelector('.modal-box').cloneNode(true);
      content.querySelector('.modal-close')?.remove();
      content.querySelector('.modal-actions')?.remove();
      const win = window.open('', '', 'width=800,height=600');
      win.document.write('<html><head><title>Invoice</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><style>body{font-family:Inter,sans-serif;color:#1B1730;padding:40px}table{width:100%;border-collapse:collapse}td,th{padding:10px 14px;text-align:left;border-bottom:1px solid #EDEBF6}h2{font-family:Sora,sans-serif;margin:0 0 4px}.sub{color:#8D89A3;font-size:13px;margin-bottom:22px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 24px;margin-bottom:20px}.field label{display:block;font-size:11px;font-weight:600;color:#8D89A3;text-transform:uppercase;letter-spacing:.3px;margin-bottom:3px}.field .val{font-size:14px;font-weight:600}.sect{margin-bottom:20px}.sect h3{font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;color:#8D89A3;margin:0 0 10px;padding-bottom:6px;border-bottom:1px solid #EDEBF6}.tags{display:flex;gap:6px;flex-wrap:wrap}.tags span{background:#EFE9FF;color:#6D4AFF;padding:3px 9px;border-radius:7px;font-size:11px;font-weight:600}.total{display:flex;justify-content:space-between;padding:16px 0 0;border-top:2px solid #EDEBF6;margin-top:4px;font-weight:700}.total .amt{font-size:22px;color:#6D4AFF}.row{display:flex;justify-content:space-between;padding:13px 0;border-bottom:1px dashed #EDEBF6}.row:last-child{border-bottom:none}.payment{display:grid;grid-template-columns:1fr 1fr;gap:16px}</style></head><body>');
      win.document.write(content.innerHTML);
      win.document.write('</body></html>');
      win.document.close();
      setTimeout(() => { win.print(); }, 500);
    }

    // Attach click on user cells in request tables
    document.querySelectorAll('#request-booked .person, #request-week .person, #request-month .person, #request-pending .person, #request-rejected .person').forEach(el => {
      el.style.cursor = 'pointer';
      el.addEventListener('click', () => {
        const id = el.closest('tr')?.dataset?.bookingId;
        if (id) openBooking(Number(id));
      });
    });

    // Nav switching
    const navItems = document.querySelectorAll('.nav-item');
    const pages = document.querySelectorAll('.page');

    function showPage(id) {
      pages.forEach(p => p.classList.toggle('active', p.id === 'page-' + id));
      navItems.forEach(n => n.classList.toggle('active', n.dataset.page === id));
    }
    navItems.forEach(item => item.addEventListener('click', function(e) {
      if (this.tagName === 'A') return; // let anchor links navigate normally
      showPage(this.dataset.page);
    }));
    // On load, check URL params for active page
    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');
    if (tab && document.getElementById('page-' + tab)) showPage(tab);

    // Staff department data for the edit modal
    var staffDeptData = <?php
      $mapJs = [];
      foreach ($staffDeptMap as $sid => $sdm) {
        $depts = [];
        foreach ($sdm['depts'] as $d) {
          $depts[$d['department']] = $d['status'];
        }
        $mapJs[$sid] = [
          'name' => $sdm['name'],
          'email' => $sdm['email'],
          'account_status' => $sdm['account_status'],
          'depts' => $depts,
        ];
      }
      echo json_encode($mapJs);
    ?>;

    // Staff Details modal (view + approve + manage departments)
    function openEditDepts(sid, name) {
      var data = staffDeptData[sid] || { name: name, email: '', account_status: 'pending', depts: {} };
      document.getElementById('editDeptsStaffId').value = sid;
      document.getElementById('editDeptsStaffName').textContent = data.name;
      document.getElementById('editDeptsStaffEmail').textContent = data.email;
      document.getElementById('editDeptsAvatar').textContent = (data.name.charAt(0) || '?').toUpperCase();
      // Account status
      var accStatusEl = document.getElementById('editDeptsAccStatus');
      var as = data.account_status || 'pending';
      var hasDepts = Object.keys(data.depts).length > 0;
      var displayStatus = (as === 'approved' && hasDepts) ? 'Approved' : 'Pending';
      var statusColor = displayStatus === 'Approved' ? '#4caf50' : '#f5a623';
      var statusBg = displayStatus === 'Approved' ? 'rgba(76,175,80,0.2)' : 'rgba(245,166,35,0.2)';
      var approveBtn = '';
      if (as === 'pending') {
        approveBtn = '<form method="post" style="display:inline;margin-left:10px"><input type="hidden" name="staff_id" value="'+sid+'"><button type="submit" name="approve_staff_account" style="background:#fff;color:#6D4AFF;border:none;padding:5px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Approve Account</button></form>';
      }
      accStatusEl.innerHTML = '<span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:600;padding:4px 12px;border-radius:12px;background:'+statusBg+';color:'+statusColor+'">'+displayStatus+'</span>'+approveBtn;
      // Reset all checkboxes
      document.querySelectorAll('#editDeptsOverlay input[type="checkbox"]').forEach(function(cb) {
        cb.checked = false;
        var lbl = cb.closest('label');
        if (lbl) { lbl.style.borderColor='#e8e4f7'; lbl.style.background='#f5f3ff'; lbl.querySelector('.check-mark').style.opacity='0'; }
      });
      // Check the ones this staff has
      var depts = data.depts || {};
      document.querySelectorAll('#editDeptsOverlay input[type="checkbox"]').forEach(function(cb) {
        if (depts[cb.value]) {
          cb.checked = true;
          var lbl = cb.closest('label');
          if (lbl) { lbl.style.borderColor='#6D4AFF'; lbl.style.background='#ede6ff'; lbl.querySelector('.check-mark').style.opacity='1'; }
        }
      });
      // Show status badges
      var statusEl = document.getElementById('editDeptsStatus');
      var statusHtml = '';
      for (var d in depts) {
        var emojiMap = {'Photography':'📸','Music':'🎵','Decoration Design':'🎨','Itorero':'🎭','Buffet Service':'🍽️','Master of Ceremony':'🎤'};
        var e = emojiMap[d] || '📋';
        var label = depts[d] === 'approved' ? 'Approved' : 'Pending';
        var color = depts[d] === 'approved' ? '#4caf50' : '#f5a623';
        statusHtml += '<span style="display:inline-flex;align-items:center;gap:3px;font-size:11px;background:#f0ebff;padding:3px 10px;border-radius:12px;border-left:3px solid '+color+'">'+e+' '+d+' <span style="color:'+color+';font-weight:600">('+label+')</span></span> ';
      }
      statusEl.innerHTML = statusHtml;
      document.getElementById('editDeptsOverlay').classList.add('active');
    }
    function closeEditDepts() {
      document.getElementById('editDeptsOverlay').classList.remove('active');
    }
    document.getElementById('editDeptsOverlay').addEventListener('click', function(e) {
      if (e.target === this) closeEditDepts();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') { closeEditDepts(); closeStaffEdit(); closeAddStaff(); }
    });

    // Staff edit modal
    function openStaffEdit(id, name) {
      document.getElementById('staffEditId').value = id;
      document.getElementById('staffEditName').textContent = name;
      document.getElementById('staffEditOverlay').classList.add('active');
    }
    function closeStaffEdit() {
      document.getElementById('staffEditOverlay').classList.remove('active');
    }
    document.getElementById('staffEditOverlay').addEventListener('click', function(e) {
      if (e.target === this) closeStaffEdit();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') { closeStaffEdit(); closeAddStaff(); }
    });
    // Add staff modal
    function openAddStaff() { document.getElementById('addStaffOverlay').classList.add('active'); }
    function closeAddStaff() { document.getElementById('addStaffOverlay').classList.remove('active'); }
    var addOverlay = document.getElementById('addStaffOverlay');
    if (addOverlay) addOverlay.addEventListener('click', function(e) { if (e.target === this) closeAddStaff(); });
    // Staff edit buttons (event delegation)
    document.querySelector('.main').addEventListener('click', function(e) {
      const btn = e.target.closest('.edit-staff-btn');
      if (btn) {
        openStaffEdit(btn.dataset.id, btn.dataset.name);
        return;
      }
      const del = e.target.closest('.delete-staff-btn');
      if (del && confirm('Remove ' + del.dataset.name + '?')) {
        window.location.href = 'index.php?page=dashboard&action=delete_staff&id=' + del.dataset.id;
        return;
      }
      const staffClick = e.target.closest('.staff-click');
      if (staffClick) {
        openEditDepts(staffClick.dataset.sid, staffClick.querySelector('.pname').textContent);
        return;
      }
      const deptBtn = e.target.closest('.edit-staff-depts-btn');
      if (deptBtn) {
        openEditDepts(deptBtn.dataset.sid, deptBtn.dataset.name);
      }
    });

    // Add venue flow
    document.getElementById('btn-add-venue').addEventListener('click', () => {
      pages.forEach(p => p.classList.remove('active'));
      document.getElementById('page-addvenue').classList.add('active');
    });
    document.getElementById('btn-cancel-venue').addEventListener('click', () => showPage('invoice'));

    // Service tabs (visual only)
    document.querySelectorAll('[data-tab="svc"]').forEach(t => {
      t.addEventListener('click', () => {
        document.querySelectorAll('[data-tab="svc"]').forEach(x => x.classList.remove('active'));
        t.classList.add('active');
      });
    });
    document.querySelectorAll('[data-tab="req"]').forEach(t => {
      t.addEventListener('click', () => {
        document.querySelectorAll('[data-tab="req"]').forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        const val = t.dataset.val;
        document.getElementById('request-booked').style.display  = val === 'booked' ? 'block' : 'none';
        document.getElementById('request-week').style.display    = val === 'week' ? 'block' : 'none';
        document.getElementById('request-month').style.display   = val === 'month' ? 'block' : 'none';
        document.getElementById('request-pending').style.display = val === 'pending' ? 'block' : 'none';
        document.getElementById('request-rejected').style.display = val === 'rejected' ? 'block' : 'none';
      });
    });
document.querySelectorAll('[data-tab="svc"]').forEach(t => {
  t.addEventListener('click', () => {
    document.querySelectorAll('[data-tab="svc"]').forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    const val = t.dataset.val;
    ['pending', 'staff', 'admin'].forEach(id => {
      const el = document.getElementById('svc-' + id);
      if (el) el.style.display = id === val ? 'block' : 'none';
    });
  });
});
// Department tabs
document.querySelectorAll('[data-tab="dept"]').forEach(t => {
  t.addEventListener('click', () => {
    document.querySelectorAll('[data-tab="dept"]').forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    const val = t.dataset.val;
    ['all', 'nodept', 'pending', 'approved'].forEach(id => {
      const el = document.getElementById('dept-' + id);
      if (el) el.style.display = id === val ? '' : 'none';
    });
  });
});
  </script>
</body>

</html>