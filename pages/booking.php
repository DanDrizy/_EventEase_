<style>
.inline-calendar { font-size:12px; user-select:none; }
.cal-header { display:flex; align-items:center; justify-content:space-between; padding:4px 0 8px; }
.cal-nav { background:#fff; border:1px solid var(--line); border-radius:3px; padding:3px 10px; cursor:pointer; font-size:11px; color:var(--dark); transition:all .15s; }
.cal-nav:hover { border-color:var(--red); color:var(--red); }
.cal-month-year { font-weight:700; font-size:13px; color:var(--dark); letter-spacing:.3px; }
.cal-weekdays { display:grid; grid-template-columns:repeat(7,1fr); text-align:center; font-size:10px; font-weight:700; color:var(--gray); text-transform:uppercase; letter-spacing:.5px; padding:4px 0 6px; border-top:1px solid var(--line); }
.cal-days { display:grid; grid-template-columns:repeat(7,1fr); gap:2px; }
.cal-days span { display:flex; align-items:center; justify-content:center; height:28px; border-radius:3px; cursor:pointer; font-size:12px; color:var(--dark); transition:all .1s; }
.cal-days span:hover { background:#f5f0eb; }
.cal-days span.other { color:#ccc; cursor:default; }
.cal-days span.other:hover { background:transparent; }
.cal-days span.today { font-weight:700; color:var(--red); border:1px solid var(--line); }
.cal-days span.start { background:var(--red); color:#fff; border-radius:3px 0 0 3px; font-weight:600; }
.cal-days span.end { background:var(--red); color:#fff; border-radius:0 3px 3px 0; font-weight:600; }
.cal-days span.in-range { background:#f5eeed; color:var(--dark); }
.cal-days span.start.end { border-radius:3px; }
.cal-days span.start:hover, .cal-days span.end:hover { background:var(--red-dark); }
.cal-footer { display:flex; align-items:stretch; padding:8px 0 0; border-top:1px solid var(--line); margin-top:6px; gap:0; }
.cal-footer-item { flex:1; display:flex; flex-direction:column; align-items:center; gap:2px; padding:4px 0; }
.cal-footer-label { font-size:9px; font-weight:700; color:var(--gray); text-transform:uppercase; letter-spacing:.5px; }
.cal-footer-value { font-size:13px; font-weight:700; color:var(--dark); }
.cal-footer-divider { width:1px; background:var(--line); margin:2px 8px; }
</style>

<div class="page-title-strip">BOOK NOW</div>

<div class="booking-wrap">
  <div class="booking-intro">
    <h2>Reserve Your Event</h2>
    <p>Fill out the form below and we'll get back to you within 24 hours to confirm your booking.</p>
  </div>

  <div class="booking-layout">
    <div class="booking-steps" id="stepNav">
      <div class="step active" data-step="1">
        <div class="step-marker">
          <span class="step-dot">1</span>
          <div class="step-line"></div>
        </div>
        <div class="step-text">
          <span class="step-label">Step 1</span>
          <span class="step-name">Event Details</span>
        </div>
      </div>
      <div class="step" data-step="2">
        <div class="step-marker">
          <span class="step-dot">2</span>
          <div class="step-line"></div>
        </div>
        <div class="step-text">
          <span class="step-label">Step 2</span>
          <span class="step-name">Choose Venue</span>
        </div>
      </div>
      <div class="step" data-step="3">
        <div class="step-marker">
          <span class="step-dot">3</span>
          <div class="step-line"></div>
        </div>
        <div class="step-text">
          <span class="step-label">Step 3</span>
          <span class="step-name">Services</span>
        </div>
      </div>
      <div class="step" data-step="4" id="stepMenu" style="display:none">
        <div class="step-marker">
          <span class="step-dot">4</span>
          <div class="step-line"></div>
        </div>
        <div class="step-text">
          <span class="step-label">Step 4</span>
          <span class="step-name">Menu</span>
        </div>
      </div>
      <div class="step" data-step="5">
        <div class="step-marker">
          <span class="step-dot">5</span>
          <div class="step-line"></div>
        </div>
        <div class="step-text">
          <span class="step-label">Step 5</span>
          <span class="step-name">Confirmation</span>
        </div>
      </div>
      <div class="step" data-step="6">
        <div class="step-marker">
          <span class="step-dot">6</span>
        </div>
        <div class="step-text">
          <span class="step-label">Step 6</span>
          <span class="step-name">Payment</span>
        </div>
      </div>
    </div>

    <!-- ===== STEP 1: Event Details ===== -->
    <div class="step-panel active" id="panel1" data-panel="1">
      <div class="booking-form">
        <div class="booking-section">
          <h3>Event Details</h3>
          <div class="form-row">
            <div class="form-group">
              <label>Event Name</label>
              <input type="text" placeholder="e.g. Annual Gala Dinner" />
            </div>
            <div class="form-group">
              <label>Event Type</label>
              <select>
                <option>Wedding</option>
                <option>Corporate Event</option>
                <option>Birthday Party</option>
                <option>Concert</option>
                <option>Private Dinner</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Expected Guests</label>
              <input type="number" placeholder="0" />
            </div>
            <div class="form-group">
              <label>Budget ($)</label>
              <input type="text" placeholder="e.g. 10,000" />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Starting Date</label>
              <input type="date" class="start-date" />
            </div>
            <div class="form-group">
              <label>End Date</label>
              <input type="date" class="end-date" />
            </div>
          </div>
          <div class="form-group">
            <label>Special Requests</label>
            <textarea rows="4" placeholder="Any special requirements or notes..."></textarea>
          </div>
        </div>
        <div class="booking-section">
          <h3>Contact Information</h3>
          <div class="form-row">
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" placeholder="John Doe" />
            </div>
            <div class="form-group">
              <label>Email Address</label>
              <input type="email" placeholder="john@example.com" />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" placeholder="+1 (555) 000-0000" />
            </div>
          </div>
        </div>
        <div class="step-actions">
          <button class="btn-next" data-next="2">Next Step →</button>
        </div>
      </div>
    </div>

    <!-- ===== STEP 2: Choose Venue (3D Viewer) ===== -->
    <div class="step-panel" id="panel2" data-panel="2">
      <div class="venue-viewer-layout">
        <div class="viewer-3d-wrap">
          <div class="viewer-toolbar">
            <span class="viewer-title">Venue Preview</span>
            <span class="viewer-hint">Drag to rotate • Scroll to zoom</span>
          </div>
          <div id="threeContainer"></div>
          <div class="viewer-loading" id="viewerLoading">
            <div class="spinner"></div>
            <span>Loading venue...</span>
          </div>
        </div>
        <div class="right-panel">
          <div class="right-columns">
            <div class="deco-section" id="dateSection">
              <h3>Select Date Range</h3>
              <p class="deco-desc">Click a start date then an end date on the calendar. Venue availability updates automatically.</p>
              <div class="inline-calendar">
                <div class="cal-header">
                  <button type="button" class="cal-nav cal-prev" onclick="calMonth(-1)">◀</button>
                  <span class="cal-month-year" id="calMonthYear"></span>
                  <button type="button" class="cal-nav cal-next" onclick="calMonth(1)">▶</button>
                </div>
                <div class="cal-weekdays">
                  <span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span><span>Su</span>
                </div>
                <div class="cal-days" id="calDays"></div>
                <div class="cal-footer">
                  <div class="cal-footer-item">
                    <span class="cal-footer-label">Selected</span>
                    <span class="cal-footer-value" id="calRange">—</span>
                  </div>
                  <div class="cal-footer-divider"></div>
                  <div class="cal-footer-item">
                    <span class="cal-footer-label">Duration</span>
                    <span class="cal-footer-value" id="calDuration">—</span>
                  </div>
                </div>
              </div>
              <div id="availResult" style="margin-top:6px;font-size:11px;display:none"></div>
            </div>

            <div class="venue-list-section">
              <h3>Available Venues</h3>
              <p class="deco-desc" id="selectedDateDisplay">Select dates on the calendar above — <strong>—</strong></p>
              <div class="venue-cards" id="venueCards">
                <label class="venue-card active">
                  <input type="radio" name="venue" value="Venue 1" checked />
                  <span class="venue-name">Venue 1</span>
                  <span class="venue-capacity">Up to 200 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
                <label class="venue-card">
                  <input type="radio" name="venue" value="Venue 2" />
                  <span class="venue-name">Venue 2</span>
                  <span class="venue-capacity">Up to 350 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
                <label class="venue-card">
                  <input type="radio" name="venue" value="Venue 3" />
                  <span class="venue-name">Venue 3</span>
                  <span class="venue-capacity">Up to 500 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
                <label class="venue-card">
                  <input type="radio" name="venue" value="Venue 4" />
                  <span class="venue-name">Venue 4</span>
                  <span class="venue-capacity">Up to 120 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
                <label class="venue-card">
                  <input type="radio" name="venue" value="Venue 5" />
                  <span class="venue-name">Venue 5</span>
                  <span class="venue-capacity">Up to 600 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
                <label class="venue-card">
                  <input type="radio" name="venue" value="Venue 6" />
                  <span class="venue-name">Venue 6</span>
                  <span class="venue-capacity">Up to 80 guests</span>
                  <span class="venue-status available">Available</span>
                </label>
              </div>
            </div>
          </div>

          <div class="step-actions">
            <button class="btn-back" data-back="1">← Back</button>
            <button class="btn-next" data-next="3">Next Step →</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== STEP 3: Services ===== -->
    <div class="step-panel" id="panel3" data-panel="3">
      <div class="booking-form">
        <div class="booking-section">
          <h3>Additional Services</h3>
          <p style="color:var(--gray);font-size:13px;margin-bottom:16px">Select any extra services you'd like to add.</p>
          <div class="service-grid">
            <label class="service-check">
              <input type="checkbox" />
              <span>Photography</span>
            </label>
            <label class="service-check">
              <input type="checkbox" />
              <span>Music</span>
            </label>
            <label class="service-check">
              <input type="checkbox" />
              <span>Decoration Design</span>
            </label>
            <label class="service-check">
              <input type="checkbox" />
              <span>Itorero</span>
            </label>
            <label class="service-check">
              <input type="checkbox" />
              <span>Buffet Service</span>
            </label>
            <label class="service-check">
              <input type="checkbox" />
              <span>Master of Ceremony</span>
            </label>
          </div>
        </div>
        <div class="step-actions">
          <button class="btn-back" data-back="2">← Back</button>
          <button class="btn-next" data-next="4">Next Step →</button>
        </div>
      </div>
    </div>

    <!-- ===== STEP 4: Menu ===== -->
    <div class="step-panel" id="panel4" data-panel="4">
      <div class="booking-form">
        <div class="booking-section">
          <h3>Select Your Menu</h3>
          <p style="color:var(--gray);font-size:13px;margin-bottom:16px">Pick a meal time and choose your buffet items.</p>

          <div class="meal-tabs">
            <button class="meal-tab active" data-meal="morning">Morning</button>
            <button class="meal-tab" data-meal="afternoon">Afternoon</button>
            <button class="meal-tab" data-meal="lunch">Lunch</button>
            <button class="meal-tab" data-meal="evening">Evening</button>
          </div>

          <div id="menuContainer"></div>

          <div class="menu-total-row">
            <span>Menu Total:</span>
            <span id="menuTotal">$0</span>
          </div>
        </div>
        <div class="step-actions">
          <button class="btn-back" data-back="3">← Back</button>
          <button class="btn-next" data-next="5">Next Step →</button>
        </div>
      </div>
    </div>

    <!-- ===== STEP 5: Confirmation ===== -->
    <div class="step-panel" id="panel5" data-panel="5">
      <div class="booking-form">
        <div class="booking-section">
          <h3>Review Your Booking</h3>
          <div class="confirm-grid">
            <div><span class="confirm-label">Event</span><span class="confirm-value">—</span></div>
            <div><span class="confirm-label">Date</span><span class="confirm-value">—</span></div>
            <div><span class="confirm-label">Guests</span><span class="confirm-value">—</span></div>
            <div><span class="confirm-label">Venue</span><span class="confirm-value">Venue 1</span></div>
            <div><span class="confirm-label">Decoration</span><span class="confirm-value" id="confirmDeco">White Elegance</span></div>
            <div id="confirmMealRow" style="display:none"><span class="confirm-label">Meal Time</span><span class="confirm-value" id="confirmMeal">—</span></div>
            <div id="confirmMenuRow" style="display:none"><span class="confirm-label">Menu Items</span><span class="confirm-value" id="confirmMenu">—</span></div>
          </div>
        </div>
        <div class="step-actions">
          <button class="btn-back" data-back="4">← Back</button>
          <button class="btn-next" data-next="6">Proceed to Payment →</button>
        </div>
      </div>
    </div>

    <!-- ===== STEP 6: Payment ===== -->
    <div class="step-panel" id="panel6" data-panel="6">
      <div class="booking-form">
        <div class="booking-section">
          <h3>Payment Summary</h3>
          <div class="pay-summary-rows" id="paySummary">
            <div class="pay-summary-row"><span>Venue</span><span id="payVenuePrice">$0</span></div>
            <div class="pay-summary-row venue-breakdown" id="payVenueBreakdown" style="display:none;padding:4px 0 4px 24px;font-size:12px;color:var(--gray);flex-direction:column;gap:2px">
              <div style="display:flex;justify-content:space-between;width:100%"><span>Rent</span><span id="payVenueRent">$0</span></div>
              <div style="display:flex;justify-content:space-between;width:100%"><span>Electricity</span><span id="payVenueElec">$0</span></div>
              <div style="display:flex;justify-content:space-between;width:100%"><span>Cleaners</span><span id="payVenueClean">$0</span></div>
            </div>
            <div class="pay-summary-row" id="payServicesRow" style="display:none"><span>Services</span><span id="payServicesPrice">$0</span></div>
            <div class="pay-summary-row" id="payMenuRow" style="display:none"><span>Menu Items</span><span id="payMenuPrice">$0</span></div>
            <div class="pay-summary-row pay-total"><span>Total</span><span id="payTotal">$0</span></div>
          </div>
        </div>

        <div class="booking-section">
          <h3>Payment Method</h3>
          <div class="pay-method-tabs">
            <button class="pay-method active" data-method="card">
              <span class="pay-icon">💳</span>
              Credit Card
            </button>
            <button class="pay-method" data-method="mtn">
              <span class="pay-icon">📱</span>
              MTN Mobile Money
            </button>
            <button class="pay-method" data-method="tigo">
              <span class="pay-icon">📱</span>
              Tigo Cash
            </button>
          </div>

          <form method="post" action="?page=payment" id="payForm">
            <input type="hidden" name="payment_method" id="payMethodInput" value="card" />
            <input type="hidden" name="event_name" id="payEventName" />
            <input type="hidden" name="event_type" id="payEventType" />
            <input type="hidden" name="guests" id="payGuests" />
            <input type="hidden" name="budget" id="payBudget" />
            <input type="hidden" name="date" id="payDate" />
            <input type="hidden" name="end_date" id="payEndDate" />
            <input type="hidden" name="venue" id="payVenue" />
            <input type="hidden" name="decoration" id="payDecoration" />
            <input type="hidden" name="services" id="payServices" />
            <input type="hidden" name="meal_time" id="payMealTime" />
            <input type="hidden" name="menu_items" id="payMenuItems" />
            <input type="hidden" name="menu_price" id="payMenuPriceHidden" />

            <!-- Card Payment -->
            <div class="pay-fields active" id="payFieldsCard">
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

            <!-- MTN Mobile Money -->
            <div class="pay-fields" id="payFieldsMtn">
              <div class="form-group">
                <label>MTN Mobile Number</label>
                <input type="tel" placeholder="05XX XXX XXX" />
              </div>
              <p class="pay-field-note">You will receive a prompt on your phone to confirm payment.</p>
            </div>

            <!-- Tigo Cash -->
            <div class="pay-fields" id="payFieldsTigo">
              <div class="form-group">
                <label>Tigo Cash Number</label>
                <input type="tel" placeholder="04XX XXX XXX" />
              </div>
              <p class="pay-field-note">You will receive a prompt on your phone to confirm payment.</p>
            </div>

            <button type="submit" class="pay-submit-btn" id="paySubmitBtn">Pay Now</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="importmap">
{
  "imports": {
    "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
    "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
  }
}
</script>

<script>
// ========== Step Navigation ==========
const panels = {
  1: document.getElementById('panel1'),
  2: document.getElementById('panel2'),
  3: document.getElementById('panel3'),
  4: document.getElementById('panel4'),
  5: document.getElementById('panel5'),
  6: document.getElementById('panel6'),
};
const steps = document.querySelectorAll('#stepNav .step');

function goToStep(num) {
  Object.values(panels).forEach(p => p.classList.remove('active'));
  steps.forEach(s => s.classList.remove('active'));
  panels[num].classList.add('active');
  const activeStep = document.querySelector(`.step[data-step="${num}"]`);
  if (activeStep) activeStep.classList.add('active');
  window.scrollTo({ top: 0, behavior: 'smooth' });
  if (num === 2 && !window._viewerInit) {
    initViewer();
    window._viewerInit = true;
  }
}

// ========== Step Validation ==========
<?php
$venueData = [];
$bookedVenues = [];
if (isset($pdo)) {
  try {
    $vrows = $pdo->query("SELECT id, name, capacity, rent, electricity, cleaners FROM venues ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($vrows as $vr) {
      $venueData[$vr['name']] = [
        'rent' => (float)$vr['rent'],
        'electricity' => (float)$vr['electricity'],
        'cleaners' => (float)$vr['cleaners'],
        'total' => (float)$vr['rent'] + (float)$vr['electricity'] + (float)$vr['cleaners'],
      ];
    }
    $bkStmt = $pdo->query("SELECT venue_name, event_date, end_date FROM bookings WHERE status IN ('paid','confirmed') AND venue_name != ''");
    foreach ($bkStmt->fetchAll(PDO::FETCH_ASSOC) as $bkr) {
      $vn = $bkr['venue_name'];
      if (!isset($bookedVenues[$vn])) $bookedVenues[$vn] = [];
      $bookedVenues[$vn][] = [
        'start' => $bkr['event_date'],
        'end' => $bkr['end_date'] ?? $bkr['event_date'],
      ];
    }
  } catch (Exception $e) {}
}
?>
const venueData = <?= json_encode($venueData) ?: '{}' ?>;
const bookedVenues = <?= json_encode($bookedVenues) ?: '{}' ?>;
const prices = {};
Object.keys(venueData).forEach(function(k) { prices[k] = venueData[k].total; });
const servicePrice = 200;

function isBuffetSelected() {
  return [...document.querySelectorAll('#panel3 input:checked')].some(
    c => c.parentElement.textContent.trim() === 'Buffet Service'
  );
}

<?php
$menuData = [];
if (isset($pdo)) {
  try {
    $rows = $pdo->query("SELECT name, category, meal_time, price, image FROM menu_catalog ORDER BY meal_time, category, name")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
      $img = $r['image'] ? htmlspecialchars($r['image']) : 'https://placehold.co/400x280/eee/ccc?text=' . urlencode($r['name']);
      $menuData[$r['meal_time']][$r['category']][] = ['name' => $r['name'], 'price' => (float)$r['price'], 'img' => $img];
    }
  } catch (Exception $e) {}
}
?>
const mealData = <?= json_encode($menuData) ?: '{}' ?>;
let currentMeal = 'morning';

function renderMenu(meal) {
  currentMeal = meal;
  const container = document.getElementById('menuContainer');
  const data = mealData[meal];
  container.innerHTML = '';
  Object.keys(data).forEach(cat => {
    const section = document.createElement('div');
    section.className = 'menu-category';
    const title = document.createElement('h4');
    title.className = 'menu-cat-title';
    title.textContent = cat;
    section.appendChild(title);
    const grid = document.createElement('div');
    grid.className = 'menu-grid';
    data[cat].forEach(item => {
      const label = document.createElement('label');
      label.className = 'menu-item';
      const cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.dataset.price = item.price;
      const img = document.createElement('img');
      img.className = 'menu-img';
      img.src = item.img;
      img.alt = item.name;
      img.loading = 'lazy';
      const info = document.createElement('div');
      info.className = 'menu-info';
      const nameSpan = document.createElement('span');
      nameSpan.className = 'menu-name';
      nameSpan.textContent = item.name;
      const priceSpan = document.createElement('span');
      priceSpan.className = 'menu-price';
      priceSpan.textContent = '$' + item.price;
      info.appendChild(nameSpan);
      info.appendChild(priceSpan);
      label.appendChild(cb);
      label.appendChild(img);
      label.appendChild(info);
      cb.addEventListener('change', calcMenuTotal);
      grid.appendChild(label);
    });
    section.appendChild(grid);
    container.appendChild(section);
  });
  calcMenuTotal();
}

document.querySelectorAll('.meal-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.meal-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    renderMenu(tab.dataset.meal);
  });
});

function calcMenuTotal() {
  const items = document.querySelectorAll('#panel4 input:checked');
  let total = 0;
  items.forEach(i => { total += parseFloat(i.dataset.price) || 0; });
  document.getElementById('menuTotal').textContent = '$' + total;
  return total;
}

function updateStepSidebar() {
  const hasBuffet = isBuffetSelected();
  const s4 = document.querySelector('.step[data-step="4"]');
  const s5 = document.querySelector('.step[data-step="5"]');
  const s6 = document.querySelector('.step[data-step="6"]');
  const s4label = s4.querySelector('.step-label');
  const s4name = s4.querySelector('.step-name');
  const s5label = s5.querySelector('.step-label');
  const s5name = s5.querySelector('.step-name');
  const s6label = s6.querySelector('.step-label');
  const s6name = s6.querySelector('.step-name');

  if (hasBuffet) {
    s4.style.display = '';
    s4label.textContent = 'Step 4';
    s4name.textContent = 'Menu';
    s5label.textContent = 'Step 5';
    s5name.textContent = 'Confirmation';
    s6.style.display = '';
    s6label.textContent = 'Step 6';
    s6name.textContent = 'Payment';
  } else {
    s4.style.display = 'none';
    s5label.textContent = 'Step 4';
    s5name.textContent = 'Confirmation';
    s6label.textContent = 'Step 5';
    s6name.textContent = 'Payment';
  }
}

// Init menu rendering on page load (deferred)
if (document.getElementById('menuContainer')) renderMenu('morning');
updateStepSidebar();

function validateStep(step) {
  if (step === 2) {
    var s1 = document.querySelector('#panel1 .start-date');
    var e1 = document.querySelector('#panel1 .end-date');
    if (s1?.value && !calStart) { calStart = new Date(s1.value + 'T00:00:00'); renderCalendar(); }
    if (e1?.value && !calEnd) { calEnd = new Date(e1.value + 'T00:00:00'); renderCalendar(); }
    if (calStart && calEnd) {
      document.querySelector('#selectedDateDisplay strong').textContent = fmtDate(calStart) + ' to ' + fmtDate(calEnd);
      checkAvailability();
    } else {
      document.querySelector('#selectedDateDisplay strong').textContent = '—';
    }
    return true;
  }
  if (step === 5) {
    const eventName = document.querySelector('#panel1 input[placeholder*="e.g. Annual"]')?.value || '—';
    const startDate = document.querySelector('#panel1 .start-date')?.value || '—';
    const endDate = document.querySelector('#panel1 .end-date')?.value || '—';
    const dateRange = startDate + ' to ' + endDate;
    const guests = document.querySelector('#panel1 input[type="number"]')?.value || '—';
    const venue = document.querySelector('input[name="venue"]:checked')?.value || '—';
    document.querySelector('#panel5 .confirm-grid div:nth-child(1) .confirm-value').textContent = eventName;
    document.querySelector('#panel5 .confirm-grid div:nth-child(2) .confirm-value').textContent = dateRange;
    document.querySelector('#panel5 .confirm-grid div:nth-child(3) .confirm-value').textContent = guests;
    document.querySelector('#panel5 .confirm-grid div:nth-child(4) .confirm-value').textContent = venue;
    document.querySelector('#panel5 .confirm-grid div:nth-child(5) .confirm-value').textContent = 'No Decoration';

    const mealRow = document.getElementById('confirmMealRow');
    const mealVal = document.getElementById('confirmMeal');
    const menuRow = document.getElementById('confirmMenuRow');
    const menuVal = document.getElementById('confirmMenu');
    if (isBuffetSelected()) {
      mealVal.textContent = currentMeal.charAt(0).toUpperCase() + currentMeal.slice(1);
      mealRow.style.display = 'flex';
      const checked = document.querySelectorAll('#panel4 input:checked');
      if (checked.length === 0) {
        menuVal.textContent = 'No items selected';
      } else {
        menuVal.textContent = [...checked].map(c => c.parentElement.querySelector('.menu-name').textContent).join(', ');
      }
      menuRow.style.display = 'flex';
    } else {
      mealRow.style.display = 'none';
      menuRow.style.display = 'none';
    }
    return true;
  }
  if (step === 6) {
    calcAndFillPayment();
    return true;
  }
  return true;
}

// ── Calendar ──
var calDate = new Date();
var calStart = null;  // Date object
var calEnd = null;    // Date object

function fmtDate(d) {
  var y = d.getFullYear();
  var m = ('0' + (d.getMonth() + 1)).slice(-2);
  var day = ('0' + d.getDate()).slice(-2);
  return y + '-' + m + '-' + day;
}

function pad(n) { return n < 10 ? '0' + n : '' + n; }

function renderCalendar() {
  var y = calDate.getFullYear();
  var m = calDate.getMonth();
  document.getElementById('calMonthYear').textContent = new Date(y, m).toLocaleString('default', { month: 'long', year: 'numeric' });

  var first = new Date(y, m, 1).getDay(); // 0=Sun
  var daysInMonth = new Date(y, m + 1, 0).getDate();
  var daysInPrev = new Date(y, m, 0).getDate();
  var today = new Date();
  var todayStr = fmtDate(today);
  var sStr = calStart ? fmtDate(calStart) : null;
  var eStr = calEnd ? fmtDate(calEnd) : null;

  var html = '';
  // offset: Mon-first (shift so Monday=0)
  var offset = first === 0 ? 6 : first - 1;
  for (var i = offset - 1; i >= 0; i--) {
    html += '<span class="other">' + (daysInPrev - i) + '</span>';
  }
  for (var d = 1; d <= daysInMonth; d++) {
    var dateObj = new Date(y, m, d);
    var ds = fmtDate(dateObj);
    var classes = [];
    if (ds === todayStr) classes.push('today');
    if (sStr && ds === sStr) classes.push('start');
    if (eStr && ds === eStr) classes.push('end');
    if (sStr && eStr && ds > sStr && ds < eStr) classes.push('in-range');
    html += '<span class="' + classes.join(' ') + '" data-date="' + ds + '" onclick="calPick(this)">' + d + '</span>';
  }
  var totalCells = offset + daysInMonth;
  var remaining = (7 - totalCells % 7) % 7;
  for (var i = 1; i <= remaining; i++) {
    html += '<span class="other">' + i + '</span>';
  }
  document.getElementById('calDays').innerHTML = html;
  updateCalFooter();
}

function calPick(el) {
  var ds = el.getAttribute('data-date');
  if (!ds) return;
  var d = new Date(ds + 'T00:00:00');
  if (!calStart || (calStart && calEnd)) {
    calStart = d;
    calEnd = null;
  } else if (d < calStart) {
    calStart = d;
    calEnd = null;
  } else if (d > calStart) {
    calEnd = d;
  } else {
    calStart = d;
    calEnd = null;
  }
  renderCalendar();
  syncStep1Dates();
  checkAvailability();
}

function updateCalFooter() {
  var el = document.getElementById('calRange');
  var dur = document.getElementById('calDuration');
  if (calStart && calEnd) {
    el.textContent = fmtDate(calStart) + '  —  ' + fmtDate(calEnd);
    var diff = Math.round((calEnd - calStart) / (1000 * 60 * 60 * 24)) + 1;
    dur.textContent = diff + ' day' + (diff > 1 ? 's' : '');
  } else if (calStart) {
    el.textContent = fmtDate(calStart) + '  (select end)';
    dur.textContent = '—';
  } else {
    el.textContent = '—';
    dur.textContent = '—';
  }
}

function calMonth(dir) {
  calDate.setMonth(calDate.getMonth() + dir);
  renderCalendar();
}

function syncStep1Dates() {
  var s1 = document.querySelector('#panel1 .start-date');
  var e1 = document.querySelector('#panel1 .end-date');
  if (s1 && calStart) s1.value = fmtDate(calStart);
  if (e1 && calEnd) e1.value = fmtDate(calEnd);
}

function datesOverlap(s1, e1, s2, e2) {
  return s1 <= e2 && s2 <= e1;
}

function checkAvailability() {
  var resultDiv = document.getElementById('availResult');
  var sd = document.querySelector('#selectedDateDisplay strong');
  if (!calStart || !calEnd) {
    resultDiv.style.display = 'none';
    sd.textContent = 'Select dates on the calendar';
    return;
  }
  var start = fmtDate(calStart);
  var end = fmtDate(calEnd);
  sd.textContent = start + ' to ' + end;
  var anyBooked = false;
  document.querySelectorAll('.venue-card').forEach(function(card) {
    var name = card.querySelector('.venue-name')?.textContent?.trim();
    var radio = card.querySelector('input[type="radio"]');
    var statusEl = card.querySelector('.venue-status');
    if (!name || !statusEl) return;
    var ranges = bookedVenues[name] || [];
    var isBooked = false;
    for (var i = 0; i < ranges.length; i++) {
      if (datesOverlap(start, end, ranges[i].start, ranges[i].end)) {
        isBooked = true;
        break;
      }
    }
    if (isBooked) {
      card.classList.add('disabled');
      if (radio) radio.disabled = true;
      statusEl.textContent = 'Booked';
      statusEl.className = 'venue-status booked';
      anyBooked = true;
    } else {
      card.classList.remove('disabled');
      if (radio) radio.disabled = false;
      statusEl.textContent = 'Available';
      statusEl.className = 'venue-status available';
    }
  });
  resultDiv.textContent = anyBooked ? 'Some venues are booked on these dates.' : 'All venues available on these dates.';
  resultDiv.style.color = anyBooked ? 'var(--danger)' : 'var(--success)';
  resultDiv.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function() {
  renderCalendar();
  // Seed from Step 1 if already filled
  var s1 = document.querySelector('#panel1 .start-date');
  var e1 = document.querySelector('#panel1 .end-date');
  if (s1?.value) { calStart = new Date(s1.value + 'T00:00:00'); }
  if (e1?.value) { calEnd = new Date(e1.value + 'T00:00:00'); }
  if (calStart || calEnd) renderCalendar();
  if (calStart && calEnd) checkAvailability();
});

function calcAndFillPayment() {
  const venueName = document.querySelector('input[name="venue"]:checked')?.value || '';
  const vPrice = prices[venueName] || 0;
  const vd = venueData[venueName] || null;

  const dPrice = 0;
  const decoLabel = 'No Decoration';

  const checked = [...document.querySelectorAll('#panel3 input:checked')];
  const sPrice = checked.length * servicePrice;

  let mPrice = 0;
  let menuLabels = [];
  let menuItems = [];
  if (isBuffetSelected()) {
    menuItems = document.querySelectorAll('#panel4 input:checked');
    menuItems.forEach(i => { mPrice += parseFloat(i.dataset.price) || 0; });
    menuLabels = [...menuItems].map(i => i.parentElement.querySelector('.menu-name').textContent);
  }

  const total = vPrice + dPrice + sPrice + mPrice;

  document.getElementById('payVenuePrice').textContent = '$' + vPrice.toLocaleString();
  const bd = document.getElementById('payVenueBreakdown');
  if (vd) {
    bd.style.display = 'flex';
    document.getElementById('payVenueRent').textContent = '$' + vd.rent.toLocaleString();
    document.getElementById('payVenueElec').textContent = '$' + vd.electricity.toLocaleString();
    document.getElementById('payVenueClean').textContent = '$' + vd.cleaners.toLocaleString();
  } else {
    bd.style.display = 'none';
  }
  const sRow = document.getElementById('payServicesRow');
  if (checked.length > 0) {
    sRow.style.display = 'flex';
    document.getElementById('payServicesPrice').textContent = '$' + sPrice.toLocaleString();
  } else {
    sRow.style.display = 'none';
  }
  const mRow = document.getElementById('payMenuRow');
  if (menuItems.length > 0) {
    mRow.style.display = 'flex';
    document.getElementById('payMenuPrice').textContent = '$' + mPrice.toLocaleString();
  } else {
    mRow.style.display = 'none';
  }
  document.getElementById('payTotal').textContent = '$' + total.toLocaleString();
  document.getElementById('paySubmitBtn').textContent = 'Pay $' + total.toLocaleString();

  // Fill hidden form fields
  document.getElementById('payEventName').value = document.querySelector('#panel1 input[placeholder*="e.g. Annual"]')?.value || '';
  document.getElementById('payEventType').value = document.querySelector('#panel1 select')?.value || '';
  document.getElementById('payGuests').value = document.querySelector('#panel1 input[type="number"]')?.value || '0';
  document.getElementById('payBudget').value = document.querySelector('#panel1 input[placeholder*="10,000"]')?.value || '0';
  document.getElementById('payDate').value = document.querySelector('#panel1 .start-date')?.value || '';
  document.getElementById('payEndDate').value = document.querySelector('#panel1 .end-date')?.value || '';
  document.getElementById('payVenue').value = venueName;
  document.getElementById('payDecoration').value = decoLabel;
  document.getElementById('payServices').value = checked.map(c => c.parentElement.textContent.trim()).join(', ');
  document.getElementById('payMealTime').value = isBuffetSelected() ? currentMeal : '';
  document.getElementById('payMenuItems').value = menuLabels.join(', ');
  document.getElementById('payMenuPriceHidden').value = mPrice;
}

// ========== Step Navigation with Validation ==========
document.querySelectorAll('.btn-next').forEach(btn => {
  btn.addEventListener('click', () => {
    const current = parseInt(btn.closest('.step-panel').id.replace('panel', ''));
    const next = parseInt(btn.dataset.next);

    // Validate current step before moving forward
    if (current === 1) {
      const name = document.querySelector('#panel1 input[placeholder*="e.g. Annual"]')?.value?.trim();
      const type = document.querySelector('#panel1 select')?.value;
      const guests = document.querySelector('#panel1 input[type="number"]')?.value;
      const budget = document.querySelector('#panel1 input[placeholder*="10,000"]')?.value?.trim();
      const startDate = document.querySelector('#panel1 .start-date')?.value;
      const endDate = document.querySelector('#panel1 .end-date')?.value;
      const fullName = document.querySelector('#panel1 input[placeholder="John Doe"]')?.value?.trim();
      const email = document.querySelector('#panel1 input[placeholder="john@example.com"]')?.value?.trim();
      const phone = document.querySelector('#panel1 input[placeholder*="+1 (555)"]')?.value?.trim();
      if (!name) { showDialog('Please enter an event name.'); return; }
      if (!type) { showDialog('Please select an event type.'); return; }
      if (!guests || parseInt(guests) < 1) { showDialog('Please enter the number of guests.'); return; }
      if (!budget) { showDialog('Please enter a budget.'); return; }
      if (!startDate) { showDialog('Please select a starting date.'); return; }
      if (!endDate) { showDialog('Please select an end date.'); return; }
      if (startDate > endDate) { showDialog('End date must be after starting date.'); return; }
      if (!fullName) { showDialog('Please enter your full name.'); return; }
      if (!email) { showDialog('Please enter your email address.'); return; }
      if (!phone) { showDialog('Please enter your phone number.'); return; }
    }
    if (current === 2) {
      const selected = document.querySelector('input[name="venue"]:checked');
      if (!selected) { showDialog('Please select a venue.'); return; }
    }

    // If leaving step 3, decide where to go based on buffet checkbox
    if (current === 3) {
      updateStepSidebar();
      if (isBuffetSelected()) {
        validateStep(4);
        goToStep(4);
      } else {
        // Clear any stale menu selections
        document.querySelectorAll('#panel4 input:checked').forEach(cb => cb.checked = false);
        calcMenuTotal();
        validateStep(5);
        goToStep(5);
      }
      return;
    }

    validateStep(next);
    goToStep(next);
  });
});

document.querySelectorAll('.btn-back').forEach(btn => {
  btn.addEventListener('click', () => {
    const target = parseInt(btn.dataset.back);
    // From confirmation, skip menu step if buffet not selected
    if (target === 4 && !isBuffetSelected()) {
      goToStep(3);
      return;
    }
    goToStep(target);
  });
});

// Step sidebar clicks disabled — only buttons navigate
steps.forEach(s => {
  s.addEventListener('click', () => {
    showDialog('Use the "Next Step" and "Back" buttons to navigate between steps.');
  });
});

// ========== 3D Viewer (Three.js) ==========
let scene, camera, renderer, controls, venueModel;

async function initViewer() {
  const THREE = await import('three');
  const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');
  const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
  const { RoomEnvironment } = await import('three/addons/environments/RoomEnvironment.js');

  const container = document.getElementById('threeContainer');
  const loading = document.getElementById('viewerLoading');

  // Wait for layout to compute container dimensions
  await new Promise(r => requestAnimationFrame(r));

  const w = container.clientWidth || 800;
  const h = container.clientHeight || 500;

  scene = new THREE.Scene();

  camera = new THREE.PerspectiveCamera(45, w / h, 0.1, 1000);

  renderer = new THREE.WebGLRenderer({ antialias: true });
  renderer.setSize(w, h);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.0;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  container.appendChild(renderer.domElement);

  controls = new OrbitControls(camera, renderer.domElement);
  controls.target.set(0, 1, 0);
  controls.enableDamping = true;
  controls.dampingFactor = 0.08;
  controls.minDistance = 1;
  controls.maxDistance = 50;
  controls.update();

  // Realistic environment lighting (studio room)
  const pmremGenerator = new THREE.PMREMGenerator(renderer);
  const envTexture = pmremGenerator.fromScene(new RoomEnvironment()).texture;
  scene.environment = envTexture;
  scene.background = envTexture;
  scene.backgroundBlurriness = 0.3;
  pmremGenerator.dispose();

  // Subtle fill lights to complement the environment
  const hemi = new THREE.HemisphereLight(0xffffff, 0x444444, 0.6);
  scene.add(hemi);
  const fill = new THREE.DirectionalLight(0xffeedd, 0.8);
  fill.position.set(5, 8, 5);
  scene.add(fill);

  // Load model
  const loader = new GLTFLoader();
  try {
    const gltf = await loader.loadAsync('Venues/venue1/Venue1.glb');
    venueModel = gltf.scene;

    // Ensure materials use environment map for reflections
    venueModel.traverse(child => {
      if (child.isMesh && child.material) {
        if (Array.isArray(child.material)) {
          child.material.forEach(m => {
            m.envMap = envTexture;
            m.envMapIntensity = 1.0;
            m.needsUpdate = true;
          });
        } else {
          child.material.envMap = envTexture;
          child.material.envMapIntensity = 1.0;
          child.material.needsUpdate = true;
        }
      }
    });

    scene.add(venueModel);

    // Use embedded camera if available
    if (gltf.cameras && gltf.cameras.length > 0) {
      const c = gltf.cameras[0];
      camera.position.copy(c.position);
      camera.quaternion.copy(c.quaternion);
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
    }

    // Frame model with bounding box
    const box = new THREE.Box3().setFromObject(venueModel);
    const center = box.getCenter(new THREE.Vector3());
    const size = box.getSize(new THREE.Vector3());
    const maxDim = Math.max(size.x, size.y, size.z);
    controls.target.copy(center);

    if (!(gltf.cameras && gltf.cameras.length > 0)) {
      const dist = maxDim * 2;
      camera.position.set(center.x + dist * 0.7, center.y + dist * 0.5, center.z + dist);
    }

    controls.update();
    loading.style.display = 'none';
  } catch (err) {
    console.error('GLB load error:', err);
    loading.innerHTML = '<span style="color:#b5303a">Failed to load venue model.</span>';
  }

  // Decoration switching — match mesh name containing the deco key
  window.setDecoration = function(deco) {
    if (!venueModel) return;
    venueModel.traverse(child => {
      if (child.isMesh) {
        const name = child.name.toLowerCase();
        if (name.includes('decoration')) {
          if (deco === null) {
            child.visible = false;
          } else {
            child.visible = name.includes(deco.toLowerCase());
          }
        }
      }
    });
  };

  setTimeout(() => { if (window.setDecoration) window.setDecoration('white'); }, 500);

  function animate() {
    requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
  }
  animate();

  window.addEventListener('resize', () => {
    const cw = container.clientWidth;
    const ch = container.clientHeight;
    camera.aspect = cw / ch;
    camera.updateProjectionMatrix();
    renderer.setSize(cw, ch);
  });
}

// Venue card selection + 3D model switching
const venuePaths = {
  'Venue 1': 'Venues/venue1/Venue1.glb',
  'Venue 2': 'Venues/venue1/Venue2.glb',
  'Venue 3': 'Venues/venue1/Venue3.glb',
  'Venue 4': 'Venues/venue1/Venue4.glb',
  'Venue 5': 'Venues/venue1/Venue5.glb',
  'Venue 6': 'Venues/venue1/Venue6.glb',
};
let currentVenue = 'Venue 1';

async function loadVenueModel(glbPath) {
  if (!scene) return;
  const THREE = await import('three');
  const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');

  if (venueModel) {
    scene.remove(venueModel);
    venueModel = null;
  }

  const loading = document.getElementById('viewerLoading');
  loading.style.display = 'flex';
  loading.innerHTML = '<div class="spinner"></div><span>Loading venue...</span>';

  const loader = new GLTFLoader();
  try {
    const gltf = await loader.loadAsync(glbPath);
    venueModel = gltf.scene;

    venueModel.traverse(child => {
      if (child.isMesh && child.material) {
        child.material.envMap = scene.environment;
        child.material.envMapIntensity = 1.0;
        child.material.needsUpdate = true;
      }
    });

    scene.add(venueModel);

    const box = new THREE.Box3().setFromObject(venueModel);
    const center = box.getCenter(new THREE.Vector3());
    controls.target.copy(center);

    if (gltf.cameras && gltf.cameras.length > 0) {
      const c = gltf.cameras[0];
      camera.position.copy(c.position);
      camera.quaternion.copy(c.quaternion);
    } else {
      const size = box.getSize(new THREE.Vector3());
      const maxDim = Math.max(size.x, size.y, size.z);
      const dist = maxDim * 2;
      camera.position.set(center.x + dist * 0.7, center.y + dist * 0.5, center.z + dist);
    }
    camera.aspect = (document.getElementById('threeContainer').clientWidth || 800) / (document.getElementById('threeContainer').clientHeight || 500);
    camera.updateProjectionMatrix();
    controls.update();
    loading.style.display = 'none';
  } catch (err) {
    console.error('GLB load error:', err);
    loading.innerHTML = '<span style="color:#b5303a">Failed to load venue.</span>';
  }
}

document.querySelectorAll('.venue-card').forEach(card => {
  card.addEventListener('click', () => {
    if (card.classList.contains('disabled')) return;
    document.querySelectorAll('.venue-card').forEach(c => c.classList.remove('active'));
    card.classList.add('active');
    card.querySelector('input').checked = true;

    const venueName = card.querySelector('.venue-name').textContent.trim();
    if (venueName !== currentVenue && venuePaths[venueName]) {
      currentVenue = venueName;
      loadVenueModel(venuePaths[venueName]);
    }
  });
});

// Payment method tabs
document.querySelectorAll('.pay-method').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.pay-method').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.pay-fields').forEach(p => p.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById('payFields' + tab.dataset.method.charAt(0).toUpperCase() + tab.dataset.method.slice(1)).classList.add('active');
    document.getElementById('payMethodInput').value = tab.dataset.method;
  });
});



</script>

<!-- Custom Dialog -->
<div id="dialogOverlay" class="dialog-overlay">
  <div class="dialog-box">
    <div class="dialog-icon">!</div>
    <p id="dialogText" class="dialog-text"></p>
    <button id="dialogOk" class="dialog-btn">OK</button>
  </div>
</div>

<script>
// Custom dialog
function showDialog(msg) {
  const overlay = document.getElementById('dialogOverlay');
  document.getElementById('dialogText').textContent = msg;
  overlay.classList.add('active');
  document.getElementById('dialogOk').focus();
}
function closeDialog() {
  document.getElementById('dialogOverlay').classList.remove('active');
}
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('dialogOk').addEventListener('click', closeDialog);
  document.getElementById('dialogOverlay').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closeDialog();
  });
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && document.getElementById('dialogOverlay').classList.contains('active')) closeDialog();
});
</script>
