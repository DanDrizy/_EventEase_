<div class="page-title-strip" style="background:linear-gradient(180deg,rgba(15,12,12,0.6),rgba(15,12,12,0.8)),url('https://images.unsplash.com/photo-1505373877841-8d25f7d46678?q=80&w=1600&auto=format&fit=crop') center/cover no-repeat">
  My Bookings
</div>

<div class="booking-table" style="margin-top:50px">
  <?php
  $stmt = $pdo->prepare("SELECT id, event_name, event_type, venue_name, event_date, end_date, total_amount, status, created_at FROM bookings WHERE user_id = ? ORDER BY created_at DESC");
  $stmt->execute([$_SESSION['user_id']]);
  $myBookings = $stmt->fetchAll();
  ?>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Event</th>
        <th>Venue</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (count($myBookings) === 0): ?>
        <tr class="empty-row"><td colspan="6">You have no bookings yet.</td></tr>
      <?php else: ?>
        <?php foreach ($myBookings as $i => $b): ?>
        <tr>
          <td style="font-weight:600"><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($b['event_name'] ?: $b['event_type']) ?></td>
          <td><?= htmlspecialchars($b['venue_name']) ?></td>
          <td><?= $b['event_date'] ? date('M d, Y', strtotime($b['event_date'])) : '—' ?> — <?= $b['end_date'] ? date('M d, Y', strtotime($b['end_date'])) : '—' ?></td>
          <td style="font-weight:700">$<?= number_format($b['total_amount'], 2) ?></td>
          <td><span style="display:inline-block;padding:4px 14px;border-radius:12px;font-size:12px;font-weight:600;text-transform:capitalize;background:<?php
            $colors = ['pending'=>'#fff3cd','paid'=>'#d1e7ff','confirmed'=>'#d4edda','cancelled'=>'#f8d7da'];
            $texts  = ['pending'=>'#856404','paid'=>'#004085','confirmed'=>'#155724','cancelled'=>'#721c24'];
            $s = $b['status'];
            echo $colors[$s] ?? '#eee';
          ?>;color:<?= $texts[$s] ?? '#333' ?>"><?= $s ?></span></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
