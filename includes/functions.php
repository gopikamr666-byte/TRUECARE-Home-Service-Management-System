<?php
/**
 * TrueCare Shared Helper Functions
 */

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return ($path === '') ? (BASE_URL === '' ? '/' : BASE_URL . '/') : BASE_URL . '/' . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    if (strpos($path, 'assets/') === 0) {
        return url($path);
    }
    return url('assets/' . $path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return $token !== '' && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed (CSRF token invalid or expired). Please try again.');
        $back = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $back);
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flashes'])) {
        $_SESSION['flashes'] = [];
    }
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function format_currency(float|string $amount): string
{
    return CURRENCY_SYMBOL . number_format((float)$amount, 2);
}

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('M d, Y', $ts) : $date;
}

function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date('M d, Y h:i A', $ts) : $datetime;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string)$text, '-') ?: 'item-' . time();
}

function parse_lines(?string $text): array
{
    if (!$text) {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', trim($text));
    return array_values(array_filter(array_map('trim', $lines), static fn($l) => $l !== ''));
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Pending' => 'badge-warning',
        'Confirmed' => 'badge-info',
        'Worker Assigned', 'Accepted' => 'badge-primary',
        'In Progress' => 'badge-indigo',
        'Completed', 'Paid', 'active', 'available', 'approved', 'Replied' => 'badge-success',
        'Cancelled', 'Failed', 'Rejected', 'inactive', 'unavailable', 'hidden', 'Unread' => 'badge-danger',
        'Refunded', 'busy', 'Reassigned', 'Read' => 'badge-secondary',
        default => 'badge-secondary',
    };
}

function upload_image(array $file, string $subdir, string $prefix = 'img'): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed with error code ' . $file['error'] . '.'];
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image size must not exceed 3 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
    }

    $safeSubdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir);
    $targetDir = ROOT_PATH . '/assets/uploads/' . $safeSubdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Unable to create upload directory.'];
    }

    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded file.'];
    }

    return ['ok' => true, 'path' => 'assets/uploads/' . $safeSubdir . '/' . $filename];
}

function add_notification(PDO $pdo, int $userId, string $title, string $message, string $type = 'system', ?string $link = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function log_activity(PDO $pdo, ?int $userId, ?string $role, string $action, string $description): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, role, action, description) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $role, $action, $description]);
}

function get_unread_notifications_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function generate_booking_code(PDO $pdo): string
{
    $prefix = 'TC-' . date('Ymd') . '-';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE booking_code LIKE ?');
    $stmt->execute([$prefix . '%']);
    $seq = (int)$stmt->fetchColumn() + 1001;
    do {
        $code = $prefix . $seq;
        $chk = $pdo->prepare('SELECT id FROM bookings WHERE booking_code = ?');
        $chk->execute([$code]);
        $exists = $chk->fetchColumn();
        $seq++;
    } while ($exists);
    return $code;
}

function check_slot_availability(PDO $pdo, string $date, int $timeSlotId, ?int $excludeBookingId = null): array
{
    $slotStmt = $pdo->prepare('SELECT * FROM booking_time_slots WHERE id = ? AND status = "active"');
    $slotStmt->execute([$timeSlotId]);
    $slot = $slotStmt->fetch();
    if (!$slot) {
        return ['available' => false, 'reason' => 'Selected time slot is invalid or inactive.', 'remaining' => 0, 'slot' => null];
    }

    // Check active bookings in this slot on this date
    $sql = 'SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND time_slot_id = ? AND status != "Cancelled"';
    $params = [$date, $timeSlotId];
    if ($excludeBookingId !== null) {
        $sql .= ' AND id != ?';
        $params[] = $excludeBookingId;
    }
    $countStmt = $pdo->prepare($sql);
    $countStmt->execute($params);
    $bookedCount = (int)$countStmt->fetchColumn();

    // Also count active available/busy workers so we don't overbook beyond active workforce
    $workerStmt = $pdo->query("SELECT COUNT(*) FROM users u INNER JOIN worker_profiles wp ON wp.user_id = u.id WHERE u.role = 'worker' AND u.status = 'active' AND wp.availability_status != 'unavailable'");
    $activeWorkers = (int)$workerStmt->fetchColumn();
    $effectiveCap = $activeWorkers > 0 ? min((int)$slot['max_capacity'], $activeWorkers) : (int)$slot['max_capacity'];

    $remaining = max(0, $effectiveCap - $bookedCount);
    return [
        'available' => $remaining > 0,
        'remaining' => $remaining,
        'capacity' => $effectiveCap,
        'booked' => $bookedCount,
        'slot' => $slot,
        'reason' => $remaining > 0 ? '' : 'This time slot is fully booked on the selected date.',
    ];
}

function check_worker_conflict(PDO $pdo, int $workerId, string $date, int $timeSlotId, ?int $excludeBookingId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM worker_assignments wa
            INNER JOIN bookings b ON b.id = wa.booking_id
            WHERE wa.worker_id = ?
              AND wa.is_current = 1
              AND wa.assignment_status IN ("Pending", "Accepted")
              AND b.booking_date = ?
              AND b.time_slot_id = ?
              AND b.status NOT IN ("Completed", "Cancelled")';
    $params = [$workerId, $date, $timeSlotId];
    if ($excludeBookingId !== null) {
        $sql .= ' AND b.id != ?';
        $params[] = $excludeBookingId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}

function ensure_invoice_for_booking(PDO $pdo, int $bookingId): ?int
{
    $existStmt = $pdo->prepare('SELECT id FROM invoices WHERE booking_id = ?');
    $existStmt->execute([$bookingId]);
    $existingId = $existStmt->fetchColumn();
    if ($existingId) {
        return (int)$existingId;
    }

    $stmt = $pdo->prepare(
        'SELECT b.id, b.customer_id, b.service_price, b.additional_charges, b.total_amount, p.id AS payment_id
         FROM bookings b
         INNER JOIN payments p ON p.booking_id = b.id
         WHERE b.id = ?'
    );
    $stmt->execute([$bookingId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $invNum = 'INV-' . date('Y') . '-' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT);
    $ins = $pdo->prepare(
        'INSERT INTO invoices (invoice_number, booking_id, payment_id, customer_id, subtotal, additional_charges, total_amount, invoice_date)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    $ins->execute([
        $invNum,
        $row['id'],
        $row['payment_id'],
        $row['customer_id'],
        $row['service_price'],
        $row['additional_charges'],
        $row['total_amount'],
    ]);
    return (int)$pdo->lastInsertId();
}

function render_stars(float|int $rating): string
{
    $rating = max(0, min(5, (float)$rating));
    $html = '<span class="star-rating" aria-label="' . e((string)$rating) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $filled = $i <= round($rating);
        $html .= '<span class="' . ($filled ? 'star-filled' : 'star-empty') . '">&#9733;</span>';
    }
    $html .= '</span>';
    return $html;
}
