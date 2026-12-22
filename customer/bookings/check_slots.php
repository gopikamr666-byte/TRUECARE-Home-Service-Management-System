<?php
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');

$pdo = get_db();
$user = current_user($pdo);
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$date = trim($_GET['date'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
    echo json_encode(['valid' => false, 'message' => 'Please select today or a future date.', 'slots' => []]);
    exit;
}

$slots = $pdo->query("SELECT * FROM booking_time_slots WHERE status = 'active' ORDER BY start_time ASC")->fetchAll();
$nowTime = date('H:i:s');
$isToday = ($date === date('Y-m-d'));

$out = [];
foreach ($slots as $slot) {
    $avail = check_slot_availability($pdo, $date, (int)$slot['id']);
    $pastSlot = $isToday && ($slot['start_time'] <= $nowTime);
    $available = $avail['available'] && !$pastSlot;

    $out[] = [
        'id' => (int)$slot['id'],
        'label' => $slot['slot_label'],
        'available' => $available,
        'remaining' => $pastSlot ? 0 : $avail['remaining'],
        'reason' => $pastSlot ? 'Slot time has passed' : $avail['reason'],
    ];
}

echo json_encode(['valid' => true, 'date' => $date, 'slots' => $out]);
