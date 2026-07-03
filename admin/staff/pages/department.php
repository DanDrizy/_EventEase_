<?php
if (!in_array($currentDept, $userDepts)) {
  $staffBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header('Location: ' . $staffBase . '/index.php/dashboard');
  exit;
}

$today = date('Y-m-d');
$selStmt = $pdo->prepare("
  SELECT DISTINCT sss.booking_id
  FROM staff_service_selections sss
  JOIN bookings b ON sss.booking_id = b.id
  WHERE sss.staff_id = ?
    AND sss.service = ?
    AND ((b.end_date IS NULL AND b.event_date >= ?) OR (b.end_date >= ?))
    AND b.status IN ('paid','confirmed')
    AND b.event_name != ''
  ORDER BY b.event_date ASC
");
$selStmt->execute([$user['id'], $currentDept, $today, $today]);
$bookingIds = $selStmt->fetchAll(PDO::FETCH_COLUMN);

$events = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $bkStmt = $pdo->prepare("
    SELECT id, event_name, event_date, end_date, services, venue_name, status, total_amount
    FROM bookings
    WHERE id IN ($ph)
    ORDER BY event_date ASC
  ");
  $bkStmt->execute($bookingIds);
  $events = $bkStmt->fetchAll(PDO::FETCH_ASSOC);
}

$budgetAllocs = [];
$totalAllocated = 0;
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $baStmt = $pdo->prepare("
    SELECT ba.*, b.total_amount, b.event_name
    FROM budget_allocations ba
    JOIN bookings b ON ba.booking_id = b.id
    WHERE ba.booking_id IN ($ph) AND ba.department = ?
    ORDER BY b.event_date ASC
  ");
  $baStmt->execute(array_merge($bookingIds, [$currentDept]));
  $budgetAllocs = $baStmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($budgetAllocs as $a) {
    $totalAllocated += (float)$a['percentage'] / 100 * (float)$a['total_amount'];
  }
}

$stmt = $pdo->prepare("SELECT * FROM team_members WHERE department = ? ORDER BY group_name ASC, name ASC");
$stmt->execute([$currentDept]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

$gStmt = $pdo->prepare("SELECT DISTINCT group_name FROM team_members WHERE department = ? AND group_name != '' ORDER BY group_name ASC");
$gStmt->execute([$currentDept]);
$groups = $gStmt->fetchAll(PDO::FETCH_COLUMN);

$teamGroups = [];
$tmStmt = $pdo->prepare("SELECT group_name, GROUP_CONCAT(name ORDER BY name ASC SEPARATOR '||') AS members FROM team_members WHERE department = ? AND group_name != '' GROUP BY group_name ORDER BY group_name");
$tmStmt->execute([$currentDept]);
foreach ($tmStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
  $teamGroups[] = ['group_name' => $g['group_name'], 'members' => explode('||', $g['members'])];
}

$shiftsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $shStmt = $pdo->prepare("SELECT booking_id, service, event_date, group_name FROM service_shifts WHERE booking_id IN ($ph)");
  $shStmt->execute($bookingIds);
  foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $shiftsMap[$s['booking_id']][$s['service']][$s['event_date']] = $s['group_name'];
  }
}

$shiftDetails = [];
foreach ($events as $ev) {
  $bid = $ev['id'];
  if (isset($shiftsMap[$bid][$currentDept])) {
    $dates = $shiftsMap[$bid][$currentDept];
    $rows = [];
    foreach ($dates as $date => $group) {
      $memberNames = '';
      foreach ($teamGroups as $tg) {
        if ($tg['group_name'] === $group) {
          $memberNames = implode(', ', $tg['members']);
          break;
        }
      }
      $rows[] = ['date' => $date, 'group' => $group, 'members' => $memberNames, 'service' => $currentDept];
    }
    $shiftDetails[$bid] = $rows;
  }
}

$totalEvents = count($events);
$totalIncome = array_sum(array_column($events, 'total_amount'));
$teamMemberCount = count($members);

$flash = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<style>
  .main { background: #f5f6fa; }

  .tm-members {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px;
  }
  .tm-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    border: 1px solid #eee;
    display: flex;
    align-items: center;
    gap: 14px;
    transition: box-shadow 0.2s, border-color 0.2s;
  }
  .tm-card:hover {
    border-color: #d0c8f0;
    box-shadow: 0 2px 8px rgba(109,74,255,0.06);
  }
  .tm-avatar {
    width: 42px; height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #8E6CFF, #4C6FEF);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: 700;
    flex-shrink: 0;
  }
  .tm-body { flex: 1; min-width: 0; }
  .tm-name { font-size: 14px; font-weight: 600; color: #1B1730; }
  .tm-contact { font-size: 11px; color: #999; margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .tm-badges { display: flex; gap: 4px; margin-top: 5px; flex-wrap: wrap; }
  .tm-duty {
    display: inline-block;
    font-size: 10px; font-weight: 600;
    padding: 2px 10px; border-radius: 10px;
  }
  .tm-group {
    display: inline-block;
    font-size: 10px; font-weight: 500;
    padding: 2px 10px; border-radius: 10px;
    background: #f0ebff; color: #6D4AFF;
  }
  .tm-actions { display: flex; gap: 4px; flex-shrink: 0; }
  .tm-actions button {
    width: 30px; height: 30px;
    border: 1px solid #eee; border-radius: 8px;
    background: #fff; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; color: #888;
    transition: all 0.15s;
  }
  .tm-actions button:hover { border-color: #6D4AFF; color: #6D4AFF; }
  .tm-actions .tm-del:hover { border-color: #f44336; color: #f44336; }
  .tm-empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 32px; color: #bbb; font-size: 13px;
    background: #fff; border-radius: 12px; border: 1px dashed #ddd;
  }
</style>

<div class="header-row">
  <div class="header-left">
    <a href="index.php/dashboard" class="back-link">←</a>
    <div class="page-title">
      <span class="icon"><?= $deptIcons[$currentDept] ?? '' ?></span>
      <?= htmlspecialchars($currentDept) ?>
    </div>
  </div>
  <div class="user-badge">
    <span class="avatar"><?= $initials ?></span>
    <div class="user-info">
      <span class="uname"><?= htmlspecialchars($user['name']) ?></span>
      <span class="udept">Staff Manager</span>
    </div>
  </div>
</div>

<?php if ($flash): ?><div class="flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="content">
  <div class="dash-stats">
    <div class="ds-card">
      <div class="ds-icon" style="background:#f0ebff;color:#6D4AFF">📅</div>
      <div class="ds-value"><?= $totalEvents ?></div>
      <div class="ds-label">Total Events</div>
      <div class="ds-sub">Requiring <?= htmlspecialchars($currentDept) ?></div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#eaf6ff;color:#4C6FEF">💰</div>
      <div class="ds-value">$<?= number_format($totalIncome, 2) ?></div>
      <div class="ds-label">Total Income</div>
      <div class="ds-sub">From <?= $totalEvents ?> events</div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#e8f7ef;color:#1FA366">👥</div>
      <div class="ds-value"><?= $teamMemberCount ?></div>
      <div class="ds-label">Team Members</div>
      <div class="ds-sub">In your department</div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#fef3e7;color:#F0A93E">📊</div>
      <div class="ds-value">$<?= number_format($totalAllocated, 2) ?></div>
      <div class="ds-label">Budget Allocated</div>
      <div class="ds-sub">Across <?= count($budgetAllocs) ?> allocations</div>
    </div>
  </div>

  <h2>
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    Team Members
  </h2>
  <div class="toolbar">
    <button class="btn-add" onclick="openAddModal()">+ Add Member</button>
    <div class="filter-group">
      <select onchange="if(this.value) window.location='index.php/department?dept=<?= urlencode($currentDept) ?>&group='+this.value">
        <option value="">All Groups</option>
        <?php foreach ($groups as $g): ?>
        <option value="<?= htmlspecialchars($g) ?>" <?= ($_GET['group'] ?? '') === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="tm-members">
    <?php
    $groupFilter = $_GET['group'] ?? '';
    $filtered = $groupFilter ? array_filter($members, fn($m) => $m['group_name'] === $groupFilter) : $members;
    $dutyColors = ['Leader' => '#6D4AFF', 'Partner' => '#4caf50', 'Assistant' => '#f5a623'];
    if (count($filtered) === 0): ?>
    <div class="tm-empty">No team members yet. Click "+ Add Member" to get started.</div>
    <?php else:
    foreach ($filtered as $m):
      $init = strtoupper(substr($m['name'], 0, 1));
      $dc = $dutyColors[$m['duty']] ?? '#999';
    ?>
    <div class="tm-card">
      <div class="tm-avatar"><?= $init ?></div>
      <div class="tm-body">
        <div class="tm-name"><?= htmlspecialchars($m['name']) ?></div>
        <div class="tm-contact"><?= htmlspecialchars($m['email'] ?: $m['phone'] ?: '—') ?></div>
        <div class="tm-badges">
          <?php if ($m['duty']): ?>
          <span class="tm-duty" style="background:<?= $dc ?>15;color:<?= $dc ?>"><?= htmlspecialchars($m['duty']) ?></span>
          <?php endif; ?>
          <?php if ($m['group_name']): ?>
          <span class="tm-group"><?= htmlspecialchars($m['group_name']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div class="tm-actions">
        <button onclick="openEditModal(<?= $m['id'] ?>)" title="Edit">✎</button>
        <form method="post" style="display:inline" onsubmit="return confirm('Remove this member?')">
          <input type="hidden" name="id" value="<?= $m['id'] ?>">
          <button type="submit" name="delete_team_member" class="tm-del" title="Delete">✕</button>
        </form>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <h2 style="margin-top:24px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
    Upcoming Events
  </h2>

  <?php if (empty($events)): ?>
    <div class="ec-empty">No upcoming events require <?= htmlspecialchars($currentDept) ?> services.</div>
  <?php else: ?>
    <div class="event-list">
      <?php foreach ($events as $ev):
        $start = $ev['event_date'];
        $end = $ev['end_date'] ?: $start;
        $startTs = strtotime($start);
        $monthLabel = date('M', $startTs);
        $dayLabel = date('j', $startTs);
        $dateRange = $start === $end ? date('M j', $startTs) : date('M j', $startTs) . ' — ' . date('M j', strtotime($end));
      ?>
      <?php $shiftRows = $shiftDetails[$ev['id']] ?? []; ?>
      <div class="event-card" onclick="toggleDetails(this)">
        <div class="ec-top">
          <span class="ec-toggle">▶</span>
          <div class="ec-date">
            <div class="ec-month"><?= $monthLabel ?></div>
            <div class="ec-day"><?= $dayLabel ?></div>
            <?php if ($ev['end_date'] && $ev['end_date'] !== $ev['event_date']): ?>
              <div class="ec-range"><?= date('j', strtotime($ev['end_date'])) ?> ends</div>
            <?php endif; ?>
          </div>
          <div class="ec-info">
            <div class="ec-name"><?= htmlspecialchars($ev['event_name']) ?></div>
            <div class="ec-meta">
              <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> <?= $dateRange ?></span>
              <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> <?= htmlspecialchars($ev['venue_name'] ?: '—') ?></span>
              <span style="color:<?= $ev['status']==='confirmed'?'#6D4AFF':'#f5a623' ?>;font-weight:600"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg> <?= ucfirst($ev['status']) ?></span>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px">
              <span style="font-size:10px;font-weight:600;padding:2px 10px;border-radius:12px;background:#f0ebff;color:#6D4AFF"><?= htmlspecialchars($currentDept) ?></span>
            </div>
          </div>
          <div class="ec-action" onclick="event.stopPropagation()">
            <?php $hasShift = isset($shiftsMap[$ev['id']][$currentDept]); ?>
            <button class="org-btn" onclick="openShiftGrid(<?= $ev['id'] ?>, '<?= htmlspecialchars($currentDept, ENT_QUOTES) ?>');event.stopPropagation()">
              <?= $hasShift ? 'Edit Shifts' : 'Organize Team' ?>
              <span style="font-size:9px;opacity:0.8;display:block"><?= htmlspecialchars($currentDept) ?></span>
            </button>
          </div>
        </div>
        <?php if (!empty($shiftRows)): ?>
        <div class="ec-details">
          <table>
            <tr><th>Date</th><th>Service</th><th>Group</th><th>Members</th></tr>
            <?php foreach ($shiftRows as $sr):
              $pd = strtotime($sr['date']);
              $label = date('M j, D', $pd);
            ?>
            <tr>
              <td><?= $label ?></td>
              <td class="ec-group"><?= htmlspecialchars($sr['service']) ?></td>
              <td class="ec-group"><?= htmlspecialchars($sr['group']) ?></td>
              <td class="ec-members"><?= htmlspecialchars($sr['members']) ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2 style="margin-top:24px">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    Budget / Allocations
  </h2>

  <?php if (empty($budgetAllocs)): ?>
    <div class="ec-empty">No budget allocations for <?= htmlspecialchars($currentDept) ?>.</div>
  <?php else: ?>
    <div class="card" style="margin-top:0">
      <table>
        <thead>
          <tr>
            <th>Event</th>
            <th>Service</th>
            <th>Allocated</th>
            <th>Spent</th>
            <th>Remaining</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($budgetAllocs as $alloc):
            $pct = (float)$alloc['percentage'];
            $total = (float)$alloc['total_amount'];
            $amount = $total * $pct / 100;
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($alloc['event_name']) ?></strong></td>
            <td><span class="badge"><?= htmlspecialchars($alloc['department']) ?></span></td>
            <td><strong>$<?= number_format($amount, 2) ?></strong> (<?= number_format($pct, 1) ?>%)</td>
            <td>$0.00</td>
            <td><strong style="color:#1FA366">$<?= number_format($amount, 2) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="dialog-overlay" id="addModal">
  <div class="dialog-box">
    <h2>Add Team Member</h2>
    <form method="post">
      <label>Full Name *</label>
      <input type="text" name="name" required>
      <label>Email</label>
      <input type="email" name="email">
      <label>Phone</label>
      <input type="text" name="phone">
      <label>Duty / Role</label>
      <select name="duty">
        <option value="Leader">Leader</option>
        <option value="Partner">Partner</option>
        <option value="Assistant">Assistant</option>
      </select>
      <label>Group</label>
      <input type="text" name="group_name" placeholder="e.g. Event Setup, Sound Team">
      <div class="dialog-actions">
        <button type="button" class="btn-cancel" onclick="closeAddModal()">Cancel</button>
        <button type="submit" name="add_team_member" class="btn-save">Add Member</button>
      </div>
    </form>
  </div>
</div>

<div class="dialog-overlay" id="editModal">
  <div class="dialog-box">
    <h2>Edit Team Member</h2>
    <form method="post">
      <input type="hidden" name="id" id="edit_id">
      <label>Full Name *</label>
      <input type="text" name="name" id="edit_name" required>
      <label>Email</label>
      <input type="email" name="email" id="edit_email">
      <label>Phone</label>
      <input type="text" name="phone" id="edit_phone">
      <label>Duty / Role</label>
      <select name="duty" id="edit_duty">
        <option value="Leader">Leader</option>
        <option value="Partner">Partner</option>
        <option value="Assistant">Assistant</option>
      </select>
      <label>Group</label>
      <input type="text" name="group_name" id="edit_group" placeholder="e.g. Event Setup, Sound Team">
      <div class="dialog-actions">
        <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
        <button type="submit" name="edit_team_member" class="btn-save">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<div class="shift-overlay" id="shiftOverlay"></div>
<div class="shift-popup" id="shiftPopup">
  <form method="POST" action="index.php/department?dept=<?= urlencode($currentDept) ?>" id="shiftForm">
    <input type="hidden" name="save_shifts" value="1">
    <input type="hidden" name="shift_booking_id" id="shiftBookingId" value="">
    <input type="hidden" name="shift_service" id="shiftService" value="">
    <div class="shift-header">
      <div>
        <h3 id="shiftTitle"></h3>
        <div class="shift-subtitle" id="shiftSubtitle"></div>
      </div>
      <button type="button" class="shift-close" onclick="closeShiftGrid()">×</button>
    </div>
    <div class="shift-body" id="shiftBody"></div>
    <div class="shift-footer">
      <button type="submit" class="btn-save">Save Shifts</button>
      <button type="button" class="btn-cancel" onclick="closeShiftGrid()">Cancel</button>
    </div>
  </form>
</div>

<script>
  var events = <?= json_encode($events) ?>;
  var teamGroups = <?= json_encode($teamGroups) ?>;
  var shiftsMap = <?= json_encode($shiftsMap) ?>;
  var members = <?= json_encode($members) ?>;

  var shiftPopup = document.getElementById('shiftPopup');
  var shiftOverlay = document.getElementById('shiftOverlay');

  function parseDate(s) { var p = s.split('-'); return new Date(+p[0], +p[1]-1, +p[2]); }
  function fmtDate(d) { return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); }

  function openShiftGrid(bookingId, service) {
    var ev = events.find(function(e) { return e.id === bookingId; });
    if (!ev) return;
    var start = ev.event_date;
    var end = ev.end_date || start;
    var dates = [];
    var d = parseDate(start);
    var endD = parseDate(end);
    while (d <= endD) {
      dates.push(fmtDate(d));
      d.setDate(d.getDate() + 1);
    }

    document.getElementById('shiftBookingId').value = bookingId;
    document.getElementById('shiftService').value = service;
    document.getElementById('shiftTitle').textContent = service + ' — ' + ev.event_name;
    document.getElementById('shiftSubtitle').innerHTML =
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> ' +
      start + (end !== start ? ' — ' + end : '');

    var existing = (shiftsMap[bookingId] && shiftsMap[bookingId][service]) || {};

    var html = '<table class="shift-grid">' +
      '<tr><th>Date</th><th>Assigned Group</th><th>Members</th></tr>';
    dates.forEach(function(dateStr) {
      var pd = parseDate(dateStr);
      var dayName = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][pd.getDay()];
      var monthName = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][pd.getMonth()];
      var label = monthName + ' ' + pd.getDate() + ', ' + dayName;
      var saved = existing[dateStr] || '';
      html += '<tr>' +
        '<td class="sg-date">' + label + '</td>' +
        '<td><select name="shift_group[' + dateStr + ']">' +
        '<option value="">—</option>';
      teamGroups.forEach(function(g) {
        var sel = g.group_name === saved ? ' selected' : '';
        html += '<option value="' + g.group_name.replace(/"/g,'&quot;') + '"' + sel + '>' + g.group_name + '</option>';
      });
      html += '</select></td>' +
        '<td class="sg-members" id="sgMembers_' + dateStr.replace(/-/g,'_') + '">' + getMemberNames(saved) + '</td>' +
        '</tr>';
    });
    html += '</table>';
    document.getElementById('shiftBody').innerHTML = html;

    dates.forEach(function(dateStr) {
      var sel = document.querySelector('select[name="shift_group[' + dateStr + ']"]');
      if (sel) {
        sel.addEventListener('change', function() {
          var mid = 'sgMembers_' + dateStr.replace(/-/g,'_');
          document.getElementById(mid).innerHTML = getMemberNames(this.value);
        });
      }
    });

    shiftPopup.classList.add('active');
    shiftOverlay.classList.add('active');
  }

  function getMemberNames(groupName) {
    if (!groupName) return '';
    var found = teamGroups.find(function(g) { return g.group_name === groupName; });
    return found ? '<strong>' + found.members.join(', ') + '</strong>' : '';
  }

  function closeShiftGrid() {
    shiftPopup.classList.remove('active');
    shiftOverlay.classList.remove('active');
  }
  shiftOverlay.addEventListener('click', closeShiftGrid);
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && shiftPopup.classList.contains('active')) closeShiftGrid();
  });

  function openAddModal() { document.getElementById('addModal').classList.add('active'); }
  function closeAddModal() { document.getElementById('addModal').classList.remove('active'); }
  document.getElementById('addModal').addEventListener('click', function(e) { if (e.target === this) closeAddModal(); });

  function openEditModal(id) {
    var m = members.find(function(x) { return x.id == id; });
    if (!m) return;
    document.getElementById('edit_id').value = m.id;
    document.getElementById('edit_name').value = m.name;
    document.getElementById('edit_email').value = m.email || '';
    document.getElementById('edit_phone').value = m.phone || '';
    document.getElementById('edit_duty').value = m.duty || '';
    document.getElementById('edit_group').value = m.group_name || '';
    document.getElementById('editModal').classList.add('active');
  }
  function closeEditModal() { document.getElementById('editModal').classList.remove('active'); }
  document.getElementById('editModal').addEventListener('click', function(e) { if (e.target === this) closeEditModal(); });
  document.addEventListener('keydown', function(e) { if (e.key === 'Escape') { closeAddModal(); closeEditModal(); } });

  function toggleDept(e) {
    e.preventDefault();
    var toggle = e.currentTarget;
    toggle.classList.toggle('active');
    var sub = toggle.nextElementSibling;
    if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
  }

  function toggleDetails(card) {
    var details = card.querySelector('.ec-details');
    var toggle = card.querySelector('.ec-toggle');
    if (details) {
      details.classList.toggle('open');
      toggle.classList.toggle('open');
    }
  }
</script>
