<?php
$deptEmojis = [
  'Photography'        => '📸',
  'Music'              => '🎵',
  'Decoration Design'  => '🎨',
  'Itorero'            => '🎭',
  'Buffet Service'     => '🍽️',
  'Master of Ceremony' => '🎤',
];

$deptDisplayNames = [
  'Photography' => 'Photographers',
  'Music' => 'Musician',
  'Decoration Design' => 'Designers',
  'Itorero' => 'Intore',
  'Buffet Service' => 'Caterer',
  'Master of Ceremony' => 'Coordinator',
];

// Fetch team members for current department (or all if empty)
if ($currentDept) {
  $stmt = $pdo->prepare("SELECT * FROM team_members WHERE department = ? ORDER BY group_name ASC, name ASC");
  $stmt->execute([$currentDept]);
  $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $gStmt = $pdo->prepare("SELECT DISTINCT group_name FROM team_members WHERE department = ? AND group_name != '' ORDER BY group_name ASC");
  $gStmt->execute([$currentDept]);
  $groups = $gStmt->fetchAll(PDO::FETCH_COLUMN);
} else {
  $members = $pdo->query("SELECT * FROM team_members ORDER BY group_name ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
  $groups = $pdo->query("SELECT DISTINCT group_name FROM team_members WHERE group_name != '' ORDER BY group_name ASC")->fetchAll(PDO::FETCH_COLUMN);
}

$flash = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<style>
  .main { background: #f5f6fa; }
</style>

<div class="header-row">
  <div class="header-left">
    <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>" class="back-link">←</a>
    <div class="page-title">
      <span class="icon"><?= $deptIcons[$currentDept] ?? '' ?></span>
      Team Members — <?= htmlspecialchars($currentDept) ?>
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

<div class="toolbar">
  <button class="btn-add" onclick="openAddModal()">+ Add Member</button>
  <div class="filter-group">
    <select onchange="if(this.value) window.location='index.php/team_members?dept=<?= urlencode($currentDept) ?>&group='+this.value">
      <option value="">All Groups</option>
      <?php foreach ($groups as $g): ?>
      <option value="<?= htmlspecialchars($g) ?>" <?= ($_GET['group'] ?? '') === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
      <?php endforeach; ?>
    </select>
    <select onchange="window.location='index.php/team_members?dept='+this.value">
      <option value="" <?= $currentDept === '' ? 'selected' : '' ?>>All</option>
      <?php foreach ($userDepts as $d): ?>
      <option value="<?= htmlspecialchars($d) ?>" <?= $d === $currentDept ? 'selected' : '' ?>><?= htmlspecialchars($deptDisplayNames[$d] ?? $d) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="card">
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Email / Phone</th>
        <th>Duty</th>
        <th>Group</th>
        <th>Department</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php
      $groupFilter = $_GET['group'] ?? '';
      $filtered = $groupFilter ? array_filter($members, fn($m) => $m['group_name'] === $groupFilter) : $members;
      if (count($filtered) === 0): ?>
      <tr><td colspan="6" class="empty">No team members yet. Click "+ Add Member" to get started.</td></tr>
      <?php else:
      foreach ($filtered as $m): ?>
      <tr>
        <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
        <td>
          <?= $m['email'] ? htmlspecialchars($m['email']) : '' ?>
          <?= $m['phone'] ? '<br><span style="color:#999;font-size:12px">'.htmlspecialchars($m['phone']).'</span>' : '' ?>
        </td>
        <td><?php
          $dutyColors = ['Leader' => '#6D4AFF', 'Partner' => '#4caf50', 'Assistant' => '#f5a623'];
          $dc = $dutyColors[$m['duty']] ?? '#999';
          echo $m['duty'] ? '<span style="display:inline-block;font-size:11px;font-weight:600;padding:3px 10px;border-radius:12px;background:'.$dc.'15;color:'.$dc.'">'.htmlspecialchars($m['duty']).'</span>' : '—';
        ?></td>
        <td><?= $m['group_name'] ? '<span class="badge-group">'.htmlspecialchars($m['group_name']).'</span>' : '—' ?></td>
        <td><span class="badge"><?= htmlspecialchars($m['department']) ?></span></td>
        <td>
          <button class="action-btn" onclick="openEditModal(<?= $m['id'] ?>)">✎</button>
          <form method="post" style="display:inline" onsubmit="return confirm('Remove this member?')">
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button type="submit" name="delete_team_member" class="action-btn danger">✕</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- Add Modal -->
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
      <label>Department</label>
      <select name="department">
        <?php foreach ($userDepts as $d): ?>
        <option value="<?= htmlspecialchars($d) ?>" <?= $d === $currentDept ? 'selected' : '' ?>><?= htmlspecialchars($deptDisplayNames[$d] ?? $d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="dialog-actions">
      <button type="button" class="btn-cancel" onclick="closeAddModal()">Cancel</button>
      <button type="submit" name="add_team_member" class="btn-save">Add Member</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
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
      <label>Department</label>
      <select name="department" id="edit_dept">
        <?php foreach ($userDepts as $d): ?>
        <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($deptDisplayNames[$d] ?? $d) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="dialog-actions">
        <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
        <button type="submit" name="edit_team_member" class="btn-save">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
  var members = <?= json_encode($members) ?>;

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
    document.getElementById('edit_dept').value = m.department;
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
</script>
