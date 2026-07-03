<?php
$flashMsg = $_SESSION['menu_msg'] ?? '';
unset($_SESSION['menu_msg']);

// ── Fetch menu items created by this staff member ──
$items = $pdo->prepare("SELECT * FROM menu_catalog WHERE created_by = ? ORDER BY meal_time, category, name");
$items->execute([$user['id']]);
$items = $items->fetchAll(PDO::FETCH_ASSOC);
$grouped = [];
foreach ($items as $item) {
  $grouped[$item['meal_time']][] = $item;
}

// Meal time tabs order
$mealTimes = ['morning', 'afternoon', 'lunch', 'evening'];
$mealLabels = ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'lunch' => 'Lunch', 'evening' => 'Evening'];

$initials = strtoupper(substr($user['name'], 0, 1));
?>

<div class="header-row">
  <div class="header-left">
    <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>" class="back-link">←</a>
    <div class="page-title">
      <span class="icon"><?= $deptIcons['Buffet Service'] ?? '' ?></span>
      Menu Management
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

<div class="content">
  <?php if ($flashMsg): ?>
  <div class="flash-msg"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> <?= htmlspecialchars($flashMsg) ?></div>
  <?php endif; ?>
  <div class="action-bar">
    <h2>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
      Buffet Menu Items
    </h2>
    <button class="btn-add" onclick="openModal()">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Add Menu
    </button>
  </div>

  <div class="meal-tabs">
    <?php foreach ($mealTimes as $mt): ?>
    <button class="meal-tab <?= $mt === 'morning' ? 'active' : '' ?>" data-meal="<?= $mt ?>" onclick="switchMeal('<?= $mt ?>')"><?= $mealLabels[$mt] ?></button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($mealTimes as $mt): ?>
  <div class="menu-items <?= $mt === 'morning' ? 'active' : '' ?>" id="meal-<?= $mt ?>">
    <div class="menu-grid">
      <?php if (empty($grouped[$mt])): ?>
        <div class="mc-empty">No items for <?= $mealLabels[$mt] ?>. Click "Add Menu" to create one.</div>
      <?php else: ?>
        <?php foreach ($grouped[$mt] as $item): ?>
        <div class="menu-card">
          <img class="mc-img" src="<?= $item['image'] ? '../../' . htmlspecialchars($item['image']) : 'https://placehold.co/400x280/eee/ccc?text=No+Image' ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
          <div class="mc-body">
            <div class="mc-name"><?= htmlspecialchars($item['name']) ?></div>
            <div class="mc-category"><?= htmlspecialchars($item['category']) ?></div>
            <div class="mc-price">$<?= number_format($item['price'], 2) ?></div>
          </div>
          <div class="mc-actions">
            <button class="btn-edit" onclick="editItem(<?= $item['id'] ?>)" title="Edit">✎</button>
            <button class="btn-del" onclick="deleteItem(<?= $item['id'] ?>)" title="Delete">✕</button>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalOverlay"></div>
<div class="modal-popup" id="modalPopup">
  <form method="POST" enctype="multipart/form-data" id="menuForm">
    <input type="hidden" name="action" id="formAction" value="add">
    <input type="hidden" name="id" id="formId" value="0">
    <input type="hidden" name="existing_image" id="fExistingImage" value="">
    <div class="modal-header">
      <h3 id="modalTitle">Add Menu Item</h3>
      <button type="button" class="modal-close" onclick="closeModal()">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label>Item Name</label>
        <input type="text" name="name" id="fName" required>
      </div>
      <div class="field">
        <label>Category</label>
        <select name="category" id="fCategory">
          <option value="Starters">Starters</option>
          <option value="Mains" selected>Mains</option>
          <option value="Desserts">Desserts</option>
          <option value="Drinks">Drinks</option>
        </select>
      </div>
      <div class="field">
        <label>Meal Time</label>
        <select name="meal_time" id="fMealTime" required>
          <option value="">Select meal time...</option>
          <option value="morning">Morning</option>
          <option value="afternoon">Afternoon</option>
          <option value="lunch">Lunch</option>
          <option value="evening">Evening</option>
        </select>
      </div>
      <div class="field">
        <label>Price ($)</label>
        <input type="number" name="price" id="fPrice" step="0.01" min="0.01" required>
      </div>
      <div class="field">
        <label>Image</label>
        <input type="file" name="image" id="fImage" accept="image/*">
        <img id="previewImg" class="preview-img" style="display:none">
      </div>
    </div>
    <div class="modal-footer">
      <button type="submit" class="btn-save">Save</button>
      <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
    </div>
  </form>
</div>

<script>
  var allItems = <?= json_encode($items) ?>;

  function switchMeal(meal) {
    document.querySelectorAll('.meal-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.menu-items').forEach(function(m) { m.classList.remove('active'); });
    document.querySelector('.meal-tab[data-meal="' + meal + '"]').classList.add('active');
    document.getElementById('meal-' + meal).classList.add('active');
  }

  function openModal() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value = '0';
    document.getElementById('modalTitle').textContent = 'Add Menu Item';
    document.getElementById('fName').value = '';
    document.getElementById('fCategory').value = 'Mains';
    document.getElementById('fMealTime').value = '';
    document.getElementById('fPrice').value = '';
    document.getElementById('fExistingImage').value = '';
    document.getElementById('fImage').value = '';
    document.getElementById('previewImg').style.display = 'none';
    document.getElementById('modalPopup').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
  }

  function editItem(id) {
    var item = allItems.find(function(i) { return i.id === id; });
    if (!item) return;
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = item.id;
    document.getElementById('modalTitle').textContent = 'Edit Menu Item';
    document.getElementById('fName').value = item.name;
    document.getElementById('fCategory').value = item.category;
    document.getElementById('fMealTime').value = item.meal_time;
    document.getElementById('fPrice').value = item.price;
    document.getElementById('fExistingImage').value = item.image;
    document.getElementById('fImage').value = '';
    var preview = document.getElementById('previewImg');
    if (item.image) {
      preview.src = '../../' + item.image;
      preview.style.display = 'block';
    } else {
      preview.style.display = 'none';
    }
    document.getElementById('modalPopup').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
  }

  function deleteItem(id) {
    if (!confirm('Delete this menu item?')) return;
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = '';
    f.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
    document.body.appendChild(f);
    f.submit();
  }

  function closeModal() {
    document.getElementById('modalPopup').classList.remove('active');
    document.getElementById('modalOverlay').classList.remove('active');
  }
  document.getElementById('modalOverlay').addEventListener('click', closeModal);
  document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });

  document.getElementById('fImage').addEventListener('change', function() {
    var preview = document.getElementById('previewImg');
    if (this.files && this.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) { preview.src = e.target.result; preview.style.display = 'block'; };
      reader.readAsDataURL(this.files[0]);
    } else {
      preview.style.display = 'none';
    }
  });
  function toggleDept(e) {
    e.preventDefault();
    var toggle = e.currentTarget;
    toggle.classList.toggle('active');
    var sub = toggle.nextElementSibling;
    if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
  }
</script>
