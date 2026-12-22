<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    require_csrf();
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $newStatus = $_POST['payment_status'] ?? 'Pending';
    $txnId = trim($_POST['transaction_id'] ?? '');
    $note = trim($_POST['gateway_note'] ?? '');

    $pStmt = $pdo->prepare('SELECT p.*, b.booking_code, b.status AS booking_status FROM payments p INNER JOIN bookings b ON b.id = p.booking_id WHERE p.id = ? LIMIT 1');
    $pStmt->execute([$paymentId]);
    $pay = $pStmt->fetch();

    if (!$pay) {
        set_flash('error', 'Payment record not found.');
        redirect('admin/payments/index.php');
    }

    if (!in_array($newStatus, ['Pending', 'Paid', 'Failed', 'Refunded'], true)) {
        $newStatus = 'Pending';
    }

    if ($pay['payment_method'] === 'Online Payment (Test/Unavailable)' && $newStatus === 'Paid') {
        set_flash('error', 'Online payment gateway is not configured; cannot mark unverified online payment as Paid.');
        redirect('admin/payments/index.php');
    }

    if ($newStatus === 'Paid' && $txnId === '') {
        $txnId = 'TXN-TC-' . str_pad((string)$pay['booking_id'], 4, '0', STR_PAD_LEFT);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        'UPDATE payments SET payment_status = ?, transaction_id = ?, gateway_note = ?, payment_date = ? WHERE id = ?'
    )->execute([
        $newStatus,
        $txnId ?: $pay['transaction_id'],
        $note ?: $pay['gateway_note'],
        $newStatus === 'Paid' ? date('Y-m-d H:i:s') : $pay['payment_date'],
        $paymentId
    ]);

    if ($newStatus === 'Paid') {
        ensure_invoice_for_booking($pdo, (int)$pay['booking_id']);
        add_notification($pdo, (int)$pay['customer_id'], 'Payment Confirmed', 'Payment for booking ' . $pay['booking_code'] . ' marked Paid. Invoice is ready.', 'payment', 'customer/payments/index.php');
    }
    log_activity($pdo, (int)$portalUser['id'], 'admin', 'Payment Updated', 'Payment #' . $paymentId . ' (' . $pay['booking_code'] . ') marked ' . $newStatus);
    $pdo->commit();

    set_flash('success', 'Payment status updated to ' . $newStatus . '.');
    redirect('admin/payments/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_invoice'])) {
    require_csrf();
    $bid = (int)($_POST['booking_id'] ?? 0);
    $invId = ensure_invoice_for_booking($pdo, $bid);
    if ($invId) {
        set_flash('success', 'Invoice generated.');
        redirect('admin/invoices/view.php?id=' . $invId);
    }
    redirect('admin/payments/index.php');
}

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(b.booking_code LIKE ? OR u.full_name LIKE ? OR p.transaction_id LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($status !== '') {
    $where[] = 'p.payment_status = ?';
    $params[] = $status;
}

$stmt = $pdo->prepare(
    "SELECT p.*, b.booking_code, b.booking_date, b.status AS booking_status,
            u.full_name AS customer_name, s.name AS subcategory_name,
            inv.id AS invoice_id, inv.invoice_number
     FROM payments p
     INNER JOIN bookings b ON b.id = p.booking_id
     INNER JOIN users u ON u.id = p.customer_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN invoices inv ON inv.booking_id = b.id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY p.created_at DESC"
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$portalTitle = 'Payment Management – TRUECARE Admin';
$portalHeading = 'Payment & Invoice Management';
$portalSection = 'payments';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<form method="get" class="filter-bar">
  <div style="flex:1;min-width:220px;">
    <label class="form-label">Search Payments</label>
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Booking code, customer, transaction ID...">
  </div>
  <div style="min-width:180px;">
    <label class="form-label">Payment Status</label>
    <select name="status" class="form-select">
      <option value="">All Statuses</option>
      <?php foreach (['Pending','Paid','Failed','Refunded'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= e(url('admin/payments/index.php')) ?>" class="btn btn-secondary">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr><th>Booking &amp; Customer</th><th>Method &amp; Txn</th><th>Amount</th><th>Status</th><th>Update Payment</th><th>Invoice</th></tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="small">
              <strong><?= e($p['booking_code']) ?></strong> (<?= e($p['booking_status']) ?>)<br>
              <?= e($p['customer_name']) ?> &bull; <span class="text-muted"><?= e($p['subcategory_name']) ?></span>
            </td>
            <td class="small">
              <?= e($p['payment_method']) ?><br>
              <span class="xs text-muted"><?= $p['transaction_id'] ? 'Txn: ' . e($p['transaction_id']) : 'No Txn ID yet' ?></span>
            </td>
            <td class="fw-700"><?= e(format_currency($p['amount'])) ?></td>
            <td><span class="badge <?= e(status_badge_class($p['payment_status'])) ?>"><?= e($p['payment_status']) ?></span></td>
            <td>
              <form method="post" style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                <select name="payment_status" class="form-select" style="width:auto;padding:0.35rem 0.6rem;font-size:0.82rem;">
                  <?php foreach (['Pending','Paid','Failed','Refunded'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $p['payment_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="text" name="transaction_id" value="<?= e($p['transaction_id']) ?>" placeholder="Txn ID" class="form-control" style="width:110px;padding:0.35rem 0.55rem;font-size:0.82rem;">
                <button type="submit" name="update_payment" value="1" class="btn btn-primary btn-sm">Update</button>
              </form>
            </td>
            <td>
              <?php if ($p['invoice_id']): ?>
                <a href="<?= e(url('admin/invoices/view.php?id=' . (int)$p['invoice_id'])) ?>" class="btn btn-outline btn-sm"><?= e($p['invoice_number']) ?></a>
              <?php else: ?>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$p['booking_id'] ?>">
                  <button type="submit" name="generate_invoice" value="1" class="btn btn-secondary btn-sm">Generate</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
