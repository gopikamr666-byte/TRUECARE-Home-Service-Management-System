
<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = get_db();
$portalUser = require_role('admin');

$cid = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT u.*, cp.address, cp.city, cp.state, cp.postal_code, cp.landmark
     FROM users u
     LEFT JOIN customer_profiles cp ON cp.user_id = u.id
     WHERE u.id = ? AND u.role = 'customer' LIMIT 1"
);
$stmt->execute([$cid]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('error', 'Customer not found.');
    redirect('admin/customers/index.php');
}

$bkStmt = $pdo->prepare(
    "SELECT b.*, s.name AS subcategory_name, p.payment_status
     FROM bookings b
     INNER JOIN service_subcategories s ON s.id = b.subcategory_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.customer_id = ?
     ORDER BY b.created_at DESC"
);
$bkStmt->execute([$cid]);
$history = $bkStmt->fetchAll();

$portalTitle = 'Customer: ' . $customer['full_name'] . ' – TRUECARE Admin';
$portalHeading = 'Customer Details & History';
$portalSection = 'customers';
require_once __DIR__ . '/../../includes/portal_header.php';
?>

<div style="margin-bottom:1rem;">
    <a href="<?= e(url('admin/customers/index.php')) ?>"
       class="btn btn-secondary btn-sm">
       &larr; Back to Customers
    </a>
</div>

<div class="grid-2" style="align-items:start;">

    <!-- Customer Information - View Only -->
    <div class="card card-body">
        <h3>Customer Information</h3>

        <div class="form-group">
            <label class="form-label">Full Name</label>
            <p><?= e($customer['full_name']) ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">Email</label>
            <p><?= e($customer['email']) ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">Phone</label>
            <p><?= e($customer['phone']) ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">Status</label>
            <span class="badge <?= e(status_badge_class($customer['status'])) ?>">
                <?= e($customer['status']) ?>
            </span>
        </div>

        <div class="form-group">
            <label class="form-label">Address</label>
            <p><?= e($customer['address'] ?: 'Not provided') ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">City</label>
            <p><?= e($customer['city'] ?: 'Not provided') ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">State</label>
            <p><?= e($customer['state'] ?: 'Not provided') ?></p>
        </div>

        <div class="form-group">
            <label class="form-label">Postal Code</label>
            <p><?= e($customer['postal_code'] ?: 'Not provided') ?></p>
        </div>
    </div>

    <!-- Booking History -->
    <div class="card">
        <div class="card-body" style="border-bottom:1px solid var(--border);">
            <h3 style="margin:0;">
                Booking History (<?= count($history) ?>)
            </h3>
        </div>

        <?php if (empty($history)): ?>
            <div class="card-body">
                <p class="small text-muted">No bookings yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $b): ?>
                            <tr>
                                <td class="small">
                                    <strong><?= e($b['booking_code']) ?></strong><br>
                                    <span class="xs text-muted">
                                        <?= e(format_date($b['booking_date'])) ?>
                                    </span>
                                </td>
                                <td class="small"><?= e($b['subcategory_name']) ?></td>
                                <td class="small"><?= e(format_currency($b['total_amount'])) ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($b['status'])) ?>">
                                        <?= e($b['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= e(url('admin/bookings/view.php?id=' . (int)$b['id'])) ?>"
                                       class="btn btn-secondary btn-sm">
                                       Open
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/portal_footer.php'; ?>
