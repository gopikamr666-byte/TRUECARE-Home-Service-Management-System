<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$profStmt = $pdo->prepare('SELECT * FROM customer_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$cid]);
$profile = $profStmt->fetch() ?: ['address' => '', 'city' => '', 'postal_code' => ''];

// Load active categories & active subcategories
$categories = $pdo->query("SELECT id, name, slug FROM service_categories WHERE status = 'active' ORDER BY sort_order ASC, id ASC")->fetchAll();
$subcategories = $pdo->query(
    "SELECT id, category_id, name, short_description, price, estimated_duration, image
     FROM service_subcategories
     WHERE status = 'active'
     ORDER BY id ASC"
)->fetchAll();
$slots = $pdo->query("SELECT * FROM booking_time_slots WHERE status = 'active' ORDER BY start_time ASC")->fetchAll();

// Map subcategories for quick lookup and JSON export to frontend
$subById = [];
foreach ($subcategories as $s) {
    $subById[(int)$s['id']] = $s;
}

$preSubId = (int)($_GET['subcategory_id'] ?? $_POST['subcategory_id'] ?? 0);
$preCatId = (int)($_GET['category_id'] ?? $_POST['category_id'] ?? 0);
if ($preSubId > 0 && isset($subById[$preSubId])) {
    $preCatId = (int)$subById[$preSubId]['category_id'];
}
if ($preCatId === 0 && !empty($categories)) {
    $preCatId = (int)$categories[0]['id'];
}

$form = [
    'category_id' => $preCatId,
    'subcategory_id' => $preSubId,
    'booking_date' => $_POST['booking_date'] ?? date('Y-m-d', strtotime('+1 day')),
    'time_slot_id' => (int)($_POST['time_slot_id'] ?? 0),
    'service_address' => trim($_POST['service_address'] ?? $profile['address'] ?? ''),
    'city' => trim($_POST['city'] ?? $profile['city'] ?? ''),
    'postal_code' => trim($_POST['postal_code'] ?? $profile['postal_code'] ?? ''),
    'contact_name' => trim($_POST['contact_name'] ?? $portalUser['full_name']),
    'contact_phone' => trim($_POST['contact_phone'] ?? $portalUser['phone']),
    'contact_email' => trim($_POST['contact_email'] ?? $portalUser['email']),
    'additional_instructions' => trim($_POST['additional_instructions'] ?? ''),
    'payment_method' => $_POST['payment_method'] ?? 'Pay After Service',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form['category_id'] = (int)($_POST['category_id'] ?? 0);
    $form['subcategory_id'] = (int)($_POST['subcategory_id'] ?? 0);
    $form['booking_date'] = trim($_POST['booking_date'] ?? '');
    $form['time_slot_id'] = (int)($_POST['time_slot_id'] ?? 0);

    // Validate category & subcategory hierarchy
    $svcStmt = $pdo->prepare(
        "SELECT s.*, c.status AS cat_status, c.name AS cat_name
         FROM service_subcategories s
         INNER JOIN service_categories c ON c.id = s.category_id
         WHERE s.id = ? AND s.category_id = ? AND s.status = 'active' AND c.status = 'active'
         LIMIT 1"
    );
    $svcStmt->execute([$form['subcategory_id'], $form['category_id']]);
    $selectedService = $svcStmt->fetch();

    if (!$selectedService) {
        $errors[] = 'Please select an active category and matching subcategory.';
    }

    // Validate date & time slot
    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['booking_date']) || $form['booking_date'] < $today) {
        $errors[] = 'Booking date cannot be in the past.';
    }

    $slotInfo = null;
    if ($form['time_slot_id'] <= 0) {
        $errors[] = 'Please select an available time slot.';
    } else {
        $slotInfo = check_slot_availability($pdo, $form['booking_date'], $form['time_slot_id']);
        if (!$slotInfo['available']) {
            $errors[] = $slotInfo['reason'];
        } elseif ($form['booking_date'] === $today && $slotInfo['slot']['start_time'] <= date('H:i:s')) {
            $errors[] = 'The selected time slot has already passed for today. Please choose a later slot or future date.';
        }
    }

    // Prevent same customer booking two active jobs at exact same date & slot
    if ($form['time_slot_id'] > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['booking_date'])) {
        $dupStmt = $pdo->prepare(
            "SELECT id FROM bookings WHERE customer_id = ? AND booking_date = ? AND time_slot_id = ? AND status != 'Cancelled' LIMIT 1"
        );
        $dupStmt->execute([$cid, $form['booking_date'], $form['time_slot_id']]);
        if ($dupStmt->fetchColumn()) {
            $errors[] = 'You already have an active booking scheduled for this date and time slot.';
        }
    }

    if (mb_strlen($form['service_address']) < 5) $errors[] = 'Please enter a complete service address.';
    if (mb_strlen($form['city']) < 2) $errors[] = 'Please enter your city.';
    if (mb_strlen($form['postal_code']) < 3) $errors[] = 'Please enter a valid postal code.';
    if (mb_strlen($form['contact_name']) < 2) $errors[] = 'Contact name is required.';
    if (mb_strlen($form['contact_phone']) < 7) $errors[] = 'Contact phone number is required.';
    if (!filter_var($form['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid contact email is required.';

    $allowedPaymentMethods = ['Pay After Service', 'Cash on Delivery'];
    if (!in_array($form['payment_method'], $allowedPaymentMethods, true)) {
        $errors[] = 'Online payment gateway is currently unavailable. Please choose Pay After Service or Cash on Delivery.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-verify slot availability inside transaction
            $recheck = check_slot_availability($pdo, $form['booking_date'], $form['time_slot_id']);
            if (!$recheck['available']) {
                throw new RuntimeException($recheck['reason']);
            }

            $bookingCode = generate_booking_code($pdo);
            $price = (float)$selectedService['price'];
            $slotLabel = $recheck['slot']['slot_label'];

            $insBooking = $pdo->prepare(
                "INSERT INTO bookings
                 (booking_code, customer_id, category_id, subcategory_id, time_slot_id, booking_date, booking_time,
                  service_address, city, postal_code, contact_name, contact_phone, contact_email,
                  additional_instructions, service_price, additional_charges, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, 'Pending')"
            );
            $insBooking->execute([
                $bookingCode,
                $cid,
                $form['category_id'],
                $form['subcategory_id'],
                $form['time_slot_id'],
                $form['booking_date'],
                $slotLabel,
                $form['service_address'],
                $form['city'],
                $form['postal_code'],
                $form['contact_name'],
                $form['contact_phone'],
                $form['contact_email'],
                $form['additional_instructions'],
                $price,
                $price,
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $insPay = $pdo->prepare(
                "INSERT INTO payments (booking_id, customer_id, amount, payment_method, payment_status, gateway_note)
                 VALUES (?, ?, ?, ?, 'Pending', 'Payable upon service completion.')"
            );
            $insPay->execute([$bookingId, $cid, $price, $form['payment_method']]);

            add_notification(
                $pdo,
                $cid,
                'Booking Placed: ' . $bookingCode,
                'Your booking for ' . $selectedService['name'] . ' on ' . format_date($form['booking_date']) . ' (' . $slotLabel . ') is Pending confirmation.',
                'booking',
                'customer/bookings/view.php?id=' . $bookingId
            );

            // Notify active admins
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) {
                add_notification(
                    $pdo,
                    (int)$adminId,
                    'New Booking Received: ' . $bookingCode,
                    $form['contact_name'] . ' booked ' . $selectedService['name'] . ' for ' . format_date($form['booking_date']) . '.',
                    'booking',
                    'admin/bookings/view.php?id=' . $bookingId
                );
            }

            log_activity($pdo, $cid, 'customer', 'Booking Created', 'Placed booking ' . $bookingCode . ' for ' . $selectedService['name']);
            $pdo->commit();

            set_flash('success', 'Booking ' . $bookingCode . ' submitted successfully! Our team will confirm and assign a specialist shortly.');
            redirect('customer/bookings/view.php?id=' . $bookingId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage() ?: 'Could not complete booking. Please try again.';
        }
    }
}

$portalTitle = 'Book a Cleaning Service – TRUECARE';
$portalHeading = 'Book a Cleaning Service';
$portalSection = 'book';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div class="stepper">
  <span class="step-pill active">1–2. Category &amp; Subcategory</span>
  <span class="step-pill active">3. Service Preview</span>
  <span class="step-pill active">4–5. Date &amp; Time Slot</span>
  <span class="step-pill active">6–8. Address &amp; Contact</span>
  <span class="step-pill active">9–10. Summary &amp; Confirm</span>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <ul style="margin:0;padding-left:1.2rem;">
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" id="bookingForm" data-loading>
  <?= csrf_field() ?>
  <div class="grid-2" style="grid-template-columns:1.35fr 0.85fr;gap:1.5rem;align-items:start;">
    <div style="display:grid;gap:1.25rem;">
      <!-- Steps 1-3 -->
      <div class="card card-body">
        <h3>Step 1 &amp; 2: Select Category &amp; Subcategory</h3>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="bCat">Main Category *</label>
            <select id="bCat" name="category_id" class="form-select" required>
              <option value="">-- Choose Main Category --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$form['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="bSub">Subcategory Service *</label>
            <select id="bSub" name="subcategory_id" class="form-select" required>
              <option value="">-- Choose Subcategory --</option>
            </select>
          </div>
        </div>

        <div id="servicePreviewBox" style="display:none;background:var(--primary-soft);border:1px solid var(--primary-tint);border-radius:12px;padding:1rem;margin-top:0.5rem;">
          <div style="display:flex;justify-content:space-between;align-items:start;gap:1rem;flex-wrap:wrap;">
            <div>
              <strong id="prevName" style="font-size:1.05rem;"></strong>
              <p id="prevDesc" class="small" style="margin:0.25rem 0 0.5rem;"></p>
              <span class="badge badge-primary" id="prevDur"></span>
            </div>
            <div class="text-right">
              <div class="xs text-muted">Service Price</div>
              <div class="price-tag" id="prevPrice"></div>
              <a href="#" id="prevLink" target="_blank" class="xs text-primary fw-600">View full inclusions &rarr;</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Steps 4-5 -->
      <div class="card card-body">
        <h3>Step 4 &amp; 5: Schedule Date &amp; Time Slot</h3>
        <div class="form-group" style="max-width:280px;">
          <label class="form-label" for="bDate">Preferred Service Date *</label>
          <input type="date" id="bDate" name="booking_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($form['booking_date']) ?>" required>
        </div>

        <label class="form-label">Available Time Slots *</label>
        <div class="slot-grid" id="slotGrid">
          <?php foreach ($slots as $sl): ?>
            <label class="slot-option">
              <input type="radio" name="time_slot_id" value="<?= (int)$sl['id'] ?>" <?= (int)$form['time_slot_id'] === (int)$sl['id'] ? 'checked' : '' ?> required>
              <span class="slot-label-box">
                <strong class="small" style="display:block;"><?= e($sl['slot_label']) ?></strong>
                <span class="xs text-muted slot-status">Checking...</span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Steps 6-8 -->
      <div class="card card-body">
        <h3>Step 6 – 8: Service Address, Contact &amp; Instructions</h3>
        <div class="form-group">
          <label class="form-label" for="bAddr">Service Street Address *</label>
          <textarea id="bAddr" name="service_address" class="form-control" style="min-height:80px;" required><?= e($form['service_address']) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="bCity">City *</label>
            <input type="text" id="bCity" name="city" class="form-control" value="<?= e($form['city']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="bZip">Postal Code *</label>
            <input type="text" id="bZip" name="postal_code" class="form-control" value="<?= e($form['postal_code']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="bCName">Contact Name *</label>
            <input type="text" id="bCName" name="contact_name" class="form-control" value="<?= e($form['contact_name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="bCPhone">Contact Phone *</label>
            <input type="tel" id="bCPhone" name="contact_phone" class="form-control" value="<?= e($form['contact_phone']) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="bCEmail">Contact Email *</label>
          <input type="email" id="bCEmail" name="contact_email" class="form-control" value="<?= e($form['contact_email']) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="bNotes">Additional Instructions (Optional)</label>
          <textarea id="bNotes" name="additional_instructions" class="form-control" placeholder="Gate code, pet alert, priority focus areas..."><?= e($form['additional_instructions']) ?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Payment Method *</label>
          <div style="display:grid;gap:0.65rem;">
            <label style="display:flex;align-items:center;gap:0.65rem;padding:0.75rem;border:1px solid var(--border);border-radius:10px;cursor:pointer;">
              <input type="radio" name="payment_method" value="Pay After Service" <?= $form['payment_method'] === 'Pay After Service' ? 'checked' : '' ?>>
              <span><strong>Pay After Service</strong> <span class="xs text-muted">(Recommended — pay once cleaning is completed)</span></span>
            </label>
            <label style="display:flex;align-items:center;gap:0.65rem;padding:0.75rem;border:1px solid var(--border);border-radius:10px;cursor:pointer;">
              <input type="radio" name="payment_method" value="Cash on Delivery" <?= $form['payment_method'] === 'Cash on Delivery' ? 'checked' : '' ?>>
              <span><strong>Cash on Delivery</strong> <span class="xs text-muted">(Settle in cash with assigned specialist)</span></span>
            </label>
            <label style="display:flex;align-items:center;gap:0.65rem;padding:0.75rem;border:1px dashed var(--border);border-radius:10px;opacity:0.65;cursor:not-allowed;">
              <input type="radio" name="payment_method" value="Online Payment (Test/Unavailable)" disabled>
              <span><strong>Online Payment</strong> <span class="badge badge-secondary">Unavailable — Gateway Not Configured</span></span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- Step 9-10 Summary -->
    <aside class="card card-body" style="position:sticky;top:90px;">
      <h3>Step 9 &amp; 10: Booking Summary</h3>
      <div style="display:grid;gap:0.75rem;padding:1rem 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border);margin-bottom:1.25rem;" class="small">
        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
          <span class="text-muted">Category</span>
          <strong id="sumCat">—</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
          <span class="text-muted">Service</span>
          <strong id="sumSub">—</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
          <span class="text-muted">Duration</span>
          <strong id="sumDur">—</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
          <span class="text-muted">Date</span>
          <strong id="sumDate"><?= e($form['booking_date']) ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
          <span class="text-muted">Time Slot</span>
          <strong id="sumSlot">Select a slot</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:0.5rem;padding-top:0.5rem;border-top:1px dashed var(--border);font-size:1.05rem;">
          <span class="fw-700">Estimated Total</span>
          <strong class="text-primary" id="sumPrice">$0.00</strong>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Confirm Booking</button>
      <p class="xs text-muted text-center" style="margin-top:0.75rem;margin-bottom:0;">
        A unique Booking ID will be generated immediately upon confirmation.
      </p>
    </aside>
  </div>
</form>

<script>
const tcSubcategories = <?= json_encode($subcategories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const tcInitialSubId = <?= (int)$form['subcategory_id'] ?>;
const tcCurrency = <?= json_encode(CURRENCY_SYMBOL) ?>;
const tcCheckSlotsUrl = <?= json_encode(url('customer/bookings/check_slots.php')) ?>;
const tcDetailsBaseUrl = <?= json_encode(url('service-details.php?id=')) ?>;

document.addEventListener('DOMContentLoaded', () => {
  const catSel = document.getElementById('bCat');
  const subSel = document.getElementById('bSub');
  const dateInput = document.getElementById('bDate');
  const slotGrid = document.getElementById('slotGrid');

  function populateSubcategories(preserveId = 0) {
    const cid = parseInt(catSel.value || '0', 10);
    const matches = tcSubcategories.filter(s => parseInt(s.category_id, 10) === cid);
    subSel.innerHTML = '<option value="">-- Choose Subcategory --</option>';
    matches.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = `${s.name} (${tcCurrency}${parseFloat(s.price).toFixed(2)})`;
      if (parseInt(s.id, 10) === preserveId) opt.selected = true;
      subSel.appendChild(opt);
    });
    if (!preserveId && matches.length > 0 && !subSel.value) {
      subSel.value = matches[0].id;
    }
    updateSummary();
  }

  function updateSummary() {
    const sid = parseInt(subSel.value || '0', 10);
    const svc = tcSubcategories.find(s => parseInt(s.id, 10) === sid);
    const catName = catSel.options[catSel.selectedIndex]?.text || '—';

    document.getElementById('sumCat').textContent = catSel.value ? catName : '—';
    document.getElementById('sumDate').textContent = dateInput.value || '—';

    const preview = document.getElementById('servicePreviewBox');
    if (svc) {
      preview.style.display = 'block';
      document.getElementById('prevName').textContent = svc.name;
      document.getElementById('prevDesc').textContent = svc.short_description;
      document.getElementById('prevDur').textContent = svc.estimated_duration;
      document.getElementById('prevPrice').textContent = tcCurrency + parseFloat(svc.price).toFixed(2);
      document.getElementById('prevLink').href = tcDetailsBaseUrl + svc.id;

      document.getElementById('sumSub').textContent = svc.name;
      document.getElementById('sumDur').textContent = svc.estimated_duration;
      document.getElementById('sumPrice').textContent = tcCurrency + parseFloat(svc.price).toFixed(2);
    } else {
      preview.style.display = 'none';
      document.getElementById('sumSub').textContent = '—';
      document.getElementById('sumDur').textContent = '—';
      document.getElementById('sumPrice').textContent = tcCurrency + '0.00';
    }

    const checkedSlot = slotGrid.querySelector('input[type="radio"]:checked');
    if (checkedSlot) {
      document.getElementById('sumSlot').textContent = checkedSlot.closest('.slot-option').querySelector('strong').textContent;
    } else {
      document.getElementById('sumSlot').textContent = 'Select a slot';
    }
  }

  async function refreshSlots() {
    const d = dateInput.value;
    if (!d) return;
    try {
      const res = await fetch(`${tcCheckSlotsUrl}?date=${encodeURIComponent(d)}`);
      const data = await res.json();
      if (!data.valid) return;
      data.slots.forEach(sl => {
        const input = slotGrid.querySelector(`input[value="${sl.id}"]`);
        if (!input) return;
        const statusEl = input.closest('.slot-option').querySelector('.slot-status');
        input.disabled = !sl.available;
        if (!sl.available && input.checked) input.checked = false;
        if (sl.available) {
          statusEl.textContent = `${sl.remaining} slot(s) open`;
          statusEl.style.color = 'var(--success)';
        } else {
          statusEl.textContent = sl.reason || 'Unavailable';
          statusEl.style.color = 'var(--danger)';
        }
      });
      updateSummary();
    } catch (err) {
      console.error('Slot check error:', err);
    }
  }

  catSel.addEventListener('change', () => populateSubcategories(0));
  subSel.addEventListener('change', updateSummary);
  dateInput.addEventListener('change', () => { refreshSlots(); updateSummary(); });
  slotGrid.addEventListener('change', updateSummary);

  populateSubcategories(tcInitialSubId);
  refreshSlots();
});
</script>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
