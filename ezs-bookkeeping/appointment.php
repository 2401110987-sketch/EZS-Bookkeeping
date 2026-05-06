<?php
// appointment.php — EZS Bookkeeping Services
// Handles public appointment requests from the landing page.

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'set_appointment') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

// --- Sanitize & validate inputs ---
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$phone   = trim($_POST['phone']   ?? '');
$date    = trim($_POST['date']    ?? '');
$time    = trim($_POST['time']    ?? '');
$service = trim($_POST['service'] ?? '');
$message = trim($_POST['message'] ?? '');

$errors = [];
if (strlen($name)  < 2)                                      $errors[] = 'Full name is required (at least 2 characters).';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))              $errors[] = 'A valid email address is required.';
if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = 'A preferred date is required.';
if (strtotime($date) < strtotime(date('Y-m-d')))             $errors[] = 'The appointment date cannot be in the past.';
if (empty($time))                                            $errors[] = 'A preferred time is required.';

if ($errors) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// --- Save to database ---
// Ensure the appointments table exists (auto-create on first use)
db()->query("
    CREATE TABLE IF NOT EXISTS appointments (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name        VARCHAR(100)  NOT NULL,
        email       VARCHAR(150)  NOT NULL,
        phone       VARCHAR(50),
        appt_date   DATE          NOT NULL,
        appt_time   VARCHAR(20)   NOT NULL,
        service     VARCHAR(100),
        message     TEXT,
        status      ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_date   (appt_date),
        INDEX idx_email  (email),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$inserted = db_execute(
    "INSERT INTO appointments (name, email, phone, appt_date, appt_time, service, message)
     VALUES (?, ?, ?, ?, ?, ?, ?)",
    'sssssss',
    [$name, $email, $phone, $date, $time, $service, $message],
    true
);

if (!$inserted) {
    error_log('appointment.php: insert failed — ' . db()->error);
    echo json_encode(['success' => false, 'message' => 'Could not save your appointment. Please try again.']);
    exit;
}

// --- Notify admin users ---
$admins = db_query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1", '', []);
if ($admins) {
    foreach ($admins as $admin) {
        createNotification(
            (int)$admin['id'],
            'New Appointment Request',
            "A new appointment has been requested by {$name} ({$email}) on {$date} at {$time}."
        );
    }
}

echo json_encode(['success' => true, 'message' => 'Appointment request submitted successfully.']);
