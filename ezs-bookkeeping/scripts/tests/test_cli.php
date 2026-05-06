<?php
require_once __DIR__ . '/../../config/database.php';

$hash = password_hash('Test1234', PASSWORD_BCRYPT);
$email = 'cli.test.' . time() . '@example.com';

$userId = db_execute(
    "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'client')",
    'sss', ['CLI Test', $email, $hash], true
);

echo "db_execute returned: " . $userId . "\n";
