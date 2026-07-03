<?php require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ?page=signin');
  exit;
}

// Verify user still exists in DB
$checkUser = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
$checkUser->execute([$_SESSION['user_id']]);
$currentUser = $checkUser->fetch();

if (!$currentUser) {
  session_destroy();
  header('Location: ?page=signin');
  exit;
}

// Refresh session name in case it was missing
$_SESSION['user_name'] = $currentUser['name'];

$venueData = [];
try {
  $vrows = $pdo->query("SELECT name, rent, electricity, cleaners FROM venues ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
  foreach ($vrows as $vr) {
    $venueData[$vr['name']] = [
      'rent' => (float)$vr['rent'],
      'electricity' => (float)$vr['electricity'],
      'cleaners' => (float)$vr['cleaners'],
    ];
  }
} catch (Exception $e) {}
$prices = [];
foreach ($venueData as $name => $costs) {
  $prices[$name] = $costs['rent'] + $costs['electricity'] + $costs['cleaners'];
}
$decoPrices = [
  'white' => 300,
  'gold' => 500,
  'rose' => 400,
  'red' => 350,
  'classic' => 450,
];
$decoLabelMap = [
  'White Elegance' => 'white',
  'Gold Luxury' => 'gold',
  'Rose Romance' => 'rose',
  'Classic Red' => 'red',
  'Classic Vintage' => 'classic',
  'No Decoration' => 'none',
];
$servicePrice = 200;

// Accept POST from booking form or use session data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_name'])) {
  $bookingData = [
    'event_name' => $_POST['event_name'] ?? '',
    'event_type' => $_POST['event_type'] ?? '',
    'guests' => intval($_POST['guests'] ?? 0),
    'budget' => floatval($_POST['budget'] ?? 0),
    'date' => $_POST['date'] ?? '',
    'end_date' => $_POST['end_date'] ?? '',
    'venue' => $_POST['venue'] ?? '',
    'decoration' => $_POST['decoration'] ?? '',
    'services' => array_filter(array_map('trim', explode(',', $_POST['services'] ?? ''))),
    'meal_time' => $_POST['meal_time'] ?? '',
    'menu_items' => array_filter(array_map('trim', explode(',', $_POST['menu_items'] ?? ''))),
    'menu_price' => floatval($_POST['menu_price'] ?? 0),
  ];
  $_SESSION['booking_data'] = $bookingData;
} else {
  $bookingData = $_SESSION['booking_data'] ?? null;
}

if (!$bookingData) {
  echo '<div class="page-title-strip">PAYMENT</div>
        <div class="auth-wrap"><div class="auth-box"><p style="text-align:center;color:var(--gray)">No booking data found. <a href="?page=booking">Start a new booking.</a></p></div></div>';
  exit;
}

$venuePrice = $prices[$bookingData['venue']] ?? 0;
$decoKey = $decoLabelMap[$bookingData['decoration']] ?? 'none';
$decoPrice = $decoPrices[$decoKey] ?? 0;
$servicesPrice = count($bookingData['services'] ?? []) * $servicePrice;
$menuPrice = $bookingData['menu_price'] ?? 0;
$total = $venuePrice + $decoPrice + $servicesPrice + $menuPrice;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $method = $_POST['payment_method'] ?? '';

  $stmt = $pdo->prepare("INSERT INTO bookings 
    (user_id, event_name, event_type, guests, budget, event_date, end_date, venue_name, decoration, services, meal_time, menu_items, venue_price, decoration_price, services_price, menu_price, total_amount, payment_method, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paid')");

  $stmt->execute([
    $_SESSION['user_id'],
    $bookingData['event_name'],
    $bookingData['event_type'],
    $bookingData['guests'],
    $bookingData['budget'],
    $bookingData['date'],
    $bookingData['end_date'],
    $bookingData['venue'],
    $bookingData['decoration'],
    implode(', ', $bookingData['services'] ?? []),
    $bookingData['meal_time'] ?? '',
    implode(', ', $bookingData['menu_items'] ?? []),
    $venuePrice,
    $decoPrice,
    $servicesPrice,
    $menuPrice,
    $total,
    $method,
  ]);

  $_SESSION['last_booking_id'] = $pdo->lastInsertId();
  unset($_SESSION['booking_data']);
  header('Location: ?page=invoice');
  exit;
}
?>
<div class="page-title-strip">PAYMENT</div>

<div class="payment-wrap">
  <div class="payment-layout">
    <div class="payment-summary">
      <h3>Booking Summary</h3>
      <div class="summary-rows">
        <div class="summary-row">
          <span>Venue (<?= htmlspecialchars($bookingData['venue'] ?? '—') ?>)</span>
          <span>$<?= number_format($venuePrice, 2) ?></span>
        </div>
        <?php $vCosts = $venueData[$bookingData['venue']] ?? null; ?>
        <?php if ($vCosts): ?>
        <div style="padding:2px 0 6px 24px;font-size:12px;color:var(--gray);border-bottom:1px solid #f0f0f0">
          <div style="display:flex;justify-content:space-between;padding:2px 0"><span>Rent</span><span>$<?= number_format($vCosts['rent'], 2) ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:2px 0"><span>Electricity</span><span>$<?= number_format($vCosts['electricity'], 2) ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:2px 0"><span>Cleaners</span><span>$<?= number_format($vCosts['cleaners'], 2) ?></span></div>
        </div>
        <?php endif; ?>
        <?php if ($decoPrice > 0): ?>
        <div class="summary-row">
          <span>Decoration</span>
          <span>$<?= number_format($decoPrice, 2) ?></span>
        </div>
        <?php endif; ?>
        <?php if (count($bookingData['services'] ?? []) > 0): ?>
        <div class="summary-row">
          <span>Additional Services (x<?= count($bookingData['services']) ?>)</span>
          <span>$<?= number_format($servicesPrice, 2) ?></span>
        </div>
        <?php endif; ?>
        <?php if (count($bookingData['menu_items'] ?? []) > 0): ?>
        <div class="summary-row">
          <span>Menu Items (x<?= count($bookingData['menu_items']) ?>)</span>
          <span>$<?= number_format($menuPrice, 2) ?></span>
        </div>
        <?php endif; ?>
        <div class="summary-row total">
          <span>Total</span>
          <span>$<?= number_format($total, 2) ?></span>
        </div>
      </div>
    </div>

    <div class="payment-form-box">
      <h3>Select Payment Method</h3>

      <div class="pay-tabs">
        <button class="pay-tab active" data-pay="card">Credit Card</button>
        <button class="pay-tab" data-pay="mobile">Mobile Money</button>
      </div>

      <form method="post" id="paymentForm">
        <input type="hidden" name="payment_method" id="paymentMethod" value="card" />

        <!-- Card Payment -->
        <div class="pay-panel active" id="pay-card">
          <div class="form-group">
            <label>Card Number</label>
            <input type="text" placeholder="1234 5678 9012 3456" />
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Expiry</label>
              <input type="text" placeholder="MM/YY" />
            </div>
            <div class="form-group">
              <label>CVC</label>
              <input type="text" placeholder="123" />
            </div>
          </div>
          <div class="form-group">
            <label>Cardholder Name</label>
            <input type="text" placeholder="John Doe" />
          </div>
        </div>

        <!-- Mobile Money -->
        <div class="pay-panel" id="pay-mobile">
          <div class="form-group">
            <label>Mobile Number</label>
            <input type="tel" placeholder="+1 (555) 000-0000" />
          </div>
          <div class="form-group">
            <label>Provider</label>
            <select>
              <option>MTN</option>
              <option>Orange</option>
              <option>Airtel</option>
              <option>Vodafone</option>
            </select>
          </div>
          <p class="pay-note">You will receive a prompt on your phone to confirm payment.</p>
        </div>

        <button type="submit" class="pay-btn">Pay $<?= number_format($total, 2) ?></button>
      </form>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.pay-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.pay-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.pay-panel').forEach(p => p.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById('pay-' + tab.dataset.pay).classList.add('active');
    document.getElementById('paymentMethod').value = tab.dataset.pay;
  });
});
</script>
