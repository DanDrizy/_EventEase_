<?php
if (!in_array('Buffet Service', $userDepts)) {
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header('Location: ' . $base . '/index.php/dashboard?dept=' . urlencode($userDepts[0] ?? ''));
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

    if (!empty($_FILES['image']['name'])) {
      $targetDir = __DIR__ . '/../../../uploads/menu/';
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
        $ins = $pdo->prepare("INSERT INTO menu_catalog (name, category, meal_time, price, image, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$name, $category, $meal_time, $price, $image, $user['id']]);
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
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header("Location: " . $base . "/index.php/menu");
  exit;
}
