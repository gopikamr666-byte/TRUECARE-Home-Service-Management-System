<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('customer');
$cid = (int)$portalUser['id'];

$invoiceId = (int)($_GET['id'] ?? 0);
$bookingId = (int)($_GET['booking_id'] ?? 0);

if ($invoiceId === 0 && $bookingId > 0) {
    $chk = $pdo->prepare('SELECT id FROM invoices WHERE booking_id = ? AND customer_id = ?');
    $chk->execute([$bookingId, $cid]);
    $invoiceId = (int)$chk->fetchColumn();
}

$stmt = $pdo->prepare(
    "SELECT inv.*, b.booking_code, b.booking_date, b.booking_time, b.service_address, b.city, b.postal_code,
            b.contact_name, b.contact_phone, b.contact_email,
            c.name AS category_name, s.name AS subcategory_name, s.short_description,
            p.payment_method, p.payment_status, p.transaction_id, p.payment_date,
            u.full_name AS worker_name, u.phone AS worker_phone
     FROM invoices inv
     INNER JOIN bookings b ON b.id = inv.booking_id
     INNER JOIN service_categories c ON c.id = b.category_id
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     INNER JOIN payments p ON p.id = inv.payment_id
     LEFT JOIN worker_assignments wa ON wa.booking_id = b.id AND wa.is_current = 1
     LEFT JOIN users u ON u.id = wa.worker_id
     WHERE inv.id = ? AND inv.customer_id = ?
     LIMIT 1"
);
$stmt->execute([$invoiceId, $cid]);
$inv = $stmt->fetch();

if (!$inv) {
    set_flash('error', 'Invoice not found or access denied.');
    redirect('customer/payments/index.php');
}

// Downloadable standalone HTML invoice
if (isset($_GET['download']) && $_GET['download'] === '1') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', $inv['invoice_number']) . '.html"');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . e($inv['invoice_number']) . '</title>'
        . '<style>body{font-family:Segoe UI,sans-serif;padding:40px;color:#0f172a;max-width:820px;margin:auto;}'
        . 'table{width:100%;border-collapse:collapse;margin:24px 0;}th,td{padding:12px;border-bottom:1px solid #e2e8f0;text-align:left;}'
        . 'th{background:#f8fafc;}.right{text-align:right;}.head{display:flex;justify-content:space-between;border-bottom:2px solid #0f766e;padding-bottom:16px;}</style></head><body>'
        . '<div class="head"><div><h1 style="color:#0f766e;margin:0;">TRUECARE</h1><p style="margin:4px 0 0;color:#64748b;">' . e(COMPANY_ADDRESS) . '<br>' . e(SUPPORT_EMAIL) . ' &bull; ' . e(SUPPORT_PHONE) . '</p></div>'
        . '<div class="right"><h2 style="margin:0;">INVOICE</h2><p style="margin:4px 0 0;"><strong>' . e($inv['invoice_number']) . '</strong><br>Date: ' . e(format_date($inv['invoice_date'])) . '<br>Booking: ' . e($inv['booking_code']) . '</p></div></div>'
        . '<p><strong>Billed To:</strong><br>' . e($inv['contact_name']) . '<br>' . e($inv['service_address']) . ', ' . e($inv['city']) . ' – ' . e($inv['postal_code']) . '<br>' . e($inv['contact_phone']) . ' &bull; ' . e($inv['contact_email']) . '</p>'
        . '<table><thead><tr><th>Service Category</th><th>Subcategory &amp; Schedule</th><th class="right">Amount</th></tr></thead><tbody>'
        . '<tr><td>' . e($inv['category_name']) . '</td><td><strong>' . e($inv['subcategory_name']) . '</strong><br>' . e($inv['short_description']) . '<br>Date: ' . e(format_date($inv['booking_date'])) . ' (' . e($inv['booking_time']) . ')<br>Worker: ' . e($inv['worker_name'] ?: 'TrueCare Team') . '</td><td class="right">' . e(format_currency($inv['subtotal'])) . '</td></tr>'
        . '<tr><td colspan="2" class="right">Additional Charges</td><td class="right">' . e(format_currency($inv['additional_charges'])) . '</td></tr>'
        . '<tr><td colspan="2" class="right"><strong>Total Amount</strong></td><td class="right"><strong>' . e(format_currency($inv['total_amount'])) . '</strong></td></tr></tbody></table>'
        . '<p><strong>Payment Method:</strong> ' . e($inv['payment_method']) . ' | <strong>Status:</strong> ' . e($inv['payment_status']) . ($inv['transaction_id'] ? ' | <strong>Txn ID:</strong> ' . e($inv['transaction_id']) : '') . '</p>'
        . '</body></html>';
    exit;
}

$portalTitle = 'Invoice ' . $inv['invoice_number'] . ' – TRUECARE';
$portalHeading = 'Invoice ' . $inv['invoice_number'];
$portalSection = 'payments';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
  <a href="<?= e(url('customer/payments/index.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Payments</a>
  <div style="display:flex;gap:0.5rem;">
    <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Print / Save PDF</button>
    <a href="<?= e(url('customer/invoices/view.php?id=' . (int)$inv['id'] . '&download=1')) ?>" class="btn btn-primary btn-sm">Download Invoice</a>
  </div>
</div>

<div class="invoice-sheet">
  <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:1.5rem;padding-bottom:1.5rem;border-bottom:2px solid var(--primary);margin-bottom:1.75rem;">
    <div>
      <img src="<?= e(asset('images/logo.svg')) ?>" alt="TrueCare Logo" style="height:44px;margin-bottom:0.65rem;">
      <div class="small text-muted"><?= e(COMPANY_ADDRESS) ?></div>
      <div class="small text-muted"><?= e(SUPPORT_EMAIL) ?> &bull; <?= e(SUPPORT_PHONE) ?></div>
    </div>
    <div class="text-right">
      <h2 style="margin-bottom:0.35rem;color:var(--primary);">INVOICE</h2>
      <div class="small"><strong>Invoice No:</strong> <?= e($inv['invoice_number']) ?></div>
      <div class="small"><strong>Booking ID:</strong> <?= e($inv['booking_code']) ?></div>
      <div class="small"><strong>Invoice Date:</strong> <?= e(format_date($inv['invoice_date'])) ?></div>
    </div>
  </div>

  <div class="grid-2" style="margin-bottom:1.75rem;">
    <div>
      <div class="xs fw-700 text-muted" style="text-transform:uppercase;margin-bottom:0.35rem;">Customer Details</div>
      <strong><?= e($inv['contact_name']) ?></strong><br>
      <span class="small text-muted"><?= e($inv['service_address']) ?><br><?= e($inv['city']) ?> – <?= e($inv['postal_code']) ?></span><br>
      <span class="small text-muted"><?= e($inv['contact_phone']) ?> &bull; <?= e($inv['contact_email']) ?></span>
    </div>
    <div class="text-right">
      <div class="xs fw-700 text-muted" style="text-transform:uppercase;margin-bottom:0.35rem;">Service &amp; Worker</div>
      <div class="small"><strong>Date:</strong> <?= e(format_date($inv['booking_date'])) ?></div>
      <div class="small"><strong>Time:</strong> <?= e($inv['booking_time']) ?></div>
      <div class="small"><strong>Assigned Worker:</strong> <?= e($inv['worker_name'] ?: 'TrueCare Specialist') ?><?= $inv['worker_phone'] ? ' (' . e($inv['worker_phone']) . ')' : '' ?></div>
    </div>
  </div>

  <table class="data-table" style="border:1px solid var(--border);margin-bottom:1.5rem;">
    <thead>
      <tr>
        <th>Category</th>
        <th>Service Subcategory &amp; Description</th>
        <th class="text-right">Amount</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td class="small fw-600"><?= e($inv['category_name']) ?></td>
        <td>
          <strong><?= e($inv['subcategory_name']) ?></strong><br>
          <span class="xs text-muted"><?= e($inv['short_description']) ?></span>
        </td>
        <td class="text-right fw-600"><?= e(format_currency($inv['subtotal'])) ?></td>
      </tr>
      <tr>
        <td colspan="2" class="text-right small text-muted">Additional Charges</td>
        <td class="text-right small"><?= e(format_currency($inv['additional_charges'])) ?></td>
      </tr>
      <tr style="background:var(--primary-soft);">
        <td colspan="2" class="text-right fw-700">Total Amount</td>
        <td class="text-right fw-700 text-primary" style="font-size:1.15rem;"><?= e(format_currency($inv['total_amount'])) ?></td>
      </tr>
    </tbody>
  </table>

  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:1rem;padding-top:1rem;border-top:1px solid var(--border);" class="small">
    <div>
      <strong>Payment Method:</strong> <?= e($inv['payment_method']) ?>
      <?php if ($inv['transaction_id']): ?>
        &bull; <strong>Txn ID:</strong> <?= e($inv['transaction_id']) ?>
      <?php endif; ?>
    </div>
    <div>
      <strong>Payment Status:</strong>
      <span class="badge <?= e(status_badge_class($inv['payment_status'])) ?>"><?= e($inv['payment_status']) ?></span>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
