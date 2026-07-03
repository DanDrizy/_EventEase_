<?php require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: ?page=signin');
  exit;
}

$bookingId = $_SESSION['last_booking_id'] ?? null;

if (!$bookingId) {
  echo '<div class="page-title-strip">INVOICE</div>
        <div class="auth-wrap"><div class="auth-box"><p style="text-align:center;color:var(--gray)">No recent booking found. <a href="?page=booking">Book an event.</a></p></div></div>';
  exit;
}

$stmt = $pdo->prepare("SELECT b.*, u.name AS user_name, u.email AS user_email 
  FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
  echo '<div class="page-title-strip">INVOICE</div>
        <div class="auth-wrap"><div class="auth-box"><p style="text-align:center;color:var(--gray)">Invoice not found.</p></div></div>';
  exit;
}

$venueCosts = [];
try {
  $vcStmt = $pdo->prepare("SELECT rent, electricity, cleaners FROM venues WHERE name = ?");
  $vcStmt->execute([$booking['venue_name']]);
  $vcRow = $vcStmt->fetch(PDO::FETCH_ASSOC);
  if ($vcRow) {
    $venueCosts = $vcRow;
  }
} catch (Exception $e) {}
?>
<div class="page-title-strip">INVOICE</div>

<div class="invoice-wrap" id="invoiceContent">
  <div class="invoice-box">
    <div class="invoice-header">
      <div>
        <h2>EventEase</h2>
        <p class="invoice-subtitle">Event Booking Invoice</p>
      </div>
      <div class="invoice-badge">PAID</div>
    </div>

    <div class="invoice-meta">
      <div>
        <span class="meta-label">Invoice #</span>
        <span class="meta-value">INV-<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT) ?></span>
      </div>
      <div>
        <span class="meta-label">Date</span>
        <span class="meta-value"><?= date('F d, Y', strtotime($booking['created_at'])) ?></span>
      </div>
      <div>
        <span class="meta-label">Customer</span>
        <span class="meta-value"><?= htmlspecialchars(lastName($booking['user_name'])) ?></span>
      </div>
      <div>
        <span class="meta-label">Email</span>
        <span class="meta-value"><?= htmlspecialchars($booking['user_email']) ?></span>
      </div>
    </div>

    <table class="invoice-table">
      <thead>
        <tr><th>Item</th><th>Details</th><th class="amt">Amount</th></tr>
      </thead>
      <tbody>
        <tr>
          <td>Venue</td>
          <td><?= htmlspecialchars($booking['venue_name']) ?></td>
          <td class="amt">$<?= number_format($booking['venue_price'], 2) ?></td>
        </tr>
        <?php if (!empty($venueCosts)): ?>
        <tr style="font-size:12px;color:#888">
          <td></td>
          <td style="padding-left:28px">Rent</td>
          <td class="amt">$<?= number_format((float)$venueCosts['rent'], 2) ?></td>
        </tr>
        <tr style="font-size:12px;color:#888">
          <td></td>
          <td style="padding-left:28px">Electricity</td>
          <td class="amt">$<?= number_format((float)$venueCosts['electricity'], 2) ?></td>
        </tr>
        <tr style="font-size:12px;color:#888">
          <td></td>
          <td style="padding-left:28px">Cleaners</td>
          <td class="amt">$<?= number_format((float)$venueCosts['cleaners'], 2) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
          <td>Decoration</td>
          <td><?= htmlspecialchars(ucfirst($booking['decoration'])) ?></td>
          <td class="amt">$<?= number_format($booking['decoration_price'], 2) ?></td>
        </tr>
        <?php if ($booking['services']): ?>
        <tr>
          <td>Additional Services</td>
          <td><?= htmlspecialchars($booking['services']) ?></td>
          <td class="amt">$<?= number_format($booking['services_price'], 2) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($booking['menu_items']): ?>
        <tr>
          <td>Menu Items (<?= htmlspecialchars(ucfirst($booking['meal_time'])) ?>)</td>
          <td><?= htmlspecialchars($booking['menu_items']) ?></td>
          <td class="amt">$<?= number_format($booking['menu_price'], 2) ?></td>
        </tr>
        <?php endif; ?>
        <tr class="total-row">
          <td colspan="2">Total Paid</td>
          <td class="amt">$<?= number_format($booking['total_amount'], 2) ?></td>
        </tr>
      </tbody>
    </table>

    <div class="invoice-footer">
      <span>Payment Method: <?= ucfirst($booking['payment_method']) ?></span>
      <span>Event Date: <?= $booking['event_date'] ? date('F d, Y', strtotime($booking['event_date'])) : '—' ?> — <?= $booking['end_date'] ? date('F d, Y', strtotime($booking['end_date'])) : '—' ?></span>
    </div>

    <button class="invoice-download" onclick="downloadInvoice()">⬇ Download Invoice</button>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function downloadInvoice() {
  const btn = document.querySelector('.invoice-download');
  btn.disabled = true;
  btn.textContent = 'Generating PDF...';

  const element = document.getElementById('invoiceContent');
  const clone = element.cloneNode(true);
  clone.querySelector('.invoice-download')?.remove();
  clone.style.padding = '24px';

  const opt = {
    margin:        [0.5, 0.5],
    filename:      'invoice-<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT) ?>.pdf',
    image:         { type: 'jpeg', quality: 0.98 },
    html2canvas:   { scale: 2, useCORS: true },
    jsPDF:         { unit: 'in', format: 'a4', orientation: 'portrait' }
  };

  html2pdf().set(opt).from(clone).save().then(() => {
    btn.disabled = false;
    btn.textContent = '⬇ Download Invoice';
  });
}
</script>
