<?php
$currentDept = $_GET['dept'] ?? '';
if ($currentDept !== '' && !in_array($currentDept, $userDepts)) {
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
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header('Location: ' . $base . '/index.php/team_members?dept=' . urlencode($currentDept));
  exit;
}
