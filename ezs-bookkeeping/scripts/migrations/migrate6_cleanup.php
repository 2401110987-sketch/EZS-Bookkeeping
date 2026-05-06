<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();

$db->query("ALTER TABLE service_requests DROP COLUMN request_details");
$db->query("ALTER TABLE service_requests DROP COLUMN reviewer_name");

$db->query("ALTER TABLE journal_entries DROP COLUMN account_code");
$db->query("ALTER TABLE journal_entries DROP COLUMN account_name");

echo "Cleanup complete";
