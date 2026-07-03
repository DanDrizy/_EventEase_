<?php
ob_start();
session_start();

// Logout
if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: ?page=home');
  exit;
}
// Validate session user still exists in DB
if (isset($_SESSION['user_id'])) {
  try {
    require_once 'config/db.php';
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
      session_destroy();
      header('Location: ?page=home');
      exit;
    }
    $_SESSION['user_name'] = $user['name'];
  } catch (Exception $e) {
    // DB not available — proceed
  }
}

function lastName($full) {
  $parts = explode(' ', trim($full));
  return end($parts);
}

$allowed = ['home', 'events', 'service', 'contact', 'booking', 'signin', 'register', 'payment', 'invoice', 'my_bookings'];
$page = isset($_GET['page']) && in_array($_GET['page'], $allowed) ? $_GET['page'] : 'home';

// Auth guards (runs before any output)
$requiresAuth = ['booking', 'payment', 'invoice', 'my_bookings'];
if (in_array($page, $requiresAuth) && !isset($_SESSION['user_id'])) {
  header('Location: ?page=signin&redirect=' . urlencode($page));
  exit;
}
$guestOnly = ['signin', 'register'];
if (in_array($page, $guestOnly) && isset($_SESSION['user_id'])) {
  header('Location: ?page=booking');
  exit;
}
$pageTitles = [
  'home' => 'Home',
  'events' => 'Events',
  'service' => 'Service',
  'contact' => 'Contact',
  'booking' => 'Booking',
  'signin' => 'Sign In',
  'register' => 'Register',
  'payment' => 'Payment',
  'invoice' => 'Invoice',
  'my_bookings' => 'My Bookings',
];
$pageTitle = $pageTitles[$page];

include 'header.php';
include "pages/{$page}.php";
include 'footer.php';

ob_end_flush();
