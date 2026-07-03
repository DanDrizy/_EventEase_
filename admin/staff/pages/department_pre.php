<?php
$currentDept = $_GET['dept'] ?? (!empty($userDepts) ? $userDepts[0] : '');
if ($currentDept !== '' && !in_array($currentDept, $userDepts)) {
  $currentDept = $userDepts[0] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  $redirect = $base . '/index.php/department?dept=' . urlencode($currentDept);

  if (isset($_POST['add_team_member'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $duty = trim($_POST['duty'] ?? '');
    $group = trim($_POST['group_name'] ?? '');
    if ($name) {
      $ins = $pdo->prepare("INSERT INTO team_members (name, email, phone, duty, group_name, department) VALUES (?,?,?,?,?,?)");
      $ins->execute([$name, $email, $phone, $duty, $group, $currentDept]);
      $_SESSION['flash_msg'] = 'Team member added.';
    }
  } elseif (isset($_POST['edit_team_member'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $duty = trim($_POST['duty'] ?? '');
    $group = trim($_POST['group_name'] ?? '');
    if ($id && $name) {
      $upd = $pdo->prepare("UPDATE team_members SET name=?, email=?, phone=?, duty=?, group_name=? WHERE id=? AND department=?");
      $upd->execute([$name, $email, $phone, $duty, $group, $id, $currentDept]);
      $_SESSION['flash_msg'] = 'Team member updated.';
    }
  } elseif (isset($_POST['delete_team_member'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      $pdo->prepare("DELETE FROM team_members WHERE id=? AND department=?")->execute([$id, $currentDept]);
      $_SESSION['flash_msg'] = 'Team member removed.';
    }
  } elseif (isset($_POST['save_shifts'])) {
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
  }

  header('Location: ' . $redirect);
  exit;
}
