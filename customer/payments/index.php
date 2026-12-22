<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$stmt = $pdo->prepare(
    "SELECT p.*, b.booking_code, b.booking_date, b.status AS booking_status,
            s.name AS subcategory_name, inv.id AS invoice_id, inv.invoice_number
     FROM payments p
     INNER JOIN bookings b ON b.id = p.booking_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN invoices inv ON inv.booking_id = b.id
     WHERE p.customer_id = ?
     ORDER BY p.created_at DESC"
);
$stmt->execute([$cid]);
$payments = $stmt->fetchAll();

$portalTitle = 'Payment History & Invoices – TRUECARE';
$portalHeading = 'Payments & Invoices';
$portalSection = 'payments';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<?php if (empty($payments)): ?>
  <div class="empty-state">
    <h3>No payment records yet</h3>
    <p class="text-muted">Payments and itemized invoices appear here after you book a service.</p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking</th>
            <th>Service</th>
            <th>Method</th>
            <th>Amount</th>
            <th>Payment Status</th>
            <th>Payment Date</th>
            <th>Invoice</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><a href="<?= e(url('customer/bookings/view.php?id=' . (int)$p['booking_id'])) ?>" class="text-primary fw-600"><?= e($p['booking_code']) ?></a></td>
              <td class="small"><?= e($p['subcategory_name']) ?></td>
              <td class="small"><?= e($p['payment_method']) ?></td>
              <td><strong><?= e(format_currency($p['amount'])) ?></strong></td>
              <td><span class="badge <?= e(status_badge_class($p['payment_status'])) ?>"><?= e($p['payment_status']) ?></span></td>
              <td class="small"><?= e(format_datetime($p['payment_date'])) ?></td>
              <td>
                <?php if ($p['invoice_id']): ?>
                  <a href="<?= e(url('customer/invoices/view.php?id=' . (int)$p['invoice_id'])) ?>" class="btn btn-outline btn-sm">View <?= e($p['invoice_number']) ?></a>
                <?php else: ?>
                  <span class="xs text-muted">Generated on completion/payment</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
