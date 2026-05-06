<?php
require_once __DIR__ . '/../../config/database.php';

$db = db();
$results = [];

function runSQL($db, $label, $sql) {
    $ok = $db->query($sql);
    $results[] = [$label, $ok ? 'success' : $db->error];
}

// 1. reports
runSQL($db, 'reports: drop parameters', "ALTER TABLE reports DROP COLUMN IF EXISTS parameters");

// 2. password_resets
runSQL($db, 'password_resets: rename token to code', "ALTER TABLE password_resets CHANGE COLUMN token code VARCHAR(6) NOT NULL");

// 3. notifications
runSQL($db, 'notifications: drop link', "ALTER TABLE notifications DROP COLUMN IF EXISTS link");
runSQL($db, 'notifications: drop status', "ALTER TABLE notifications DROP COLUMN IF EXISTS status");

// 4. files (drop columns)
runSQL($db, 'files: drop file_path', "ALTER TABLE files DROP COLUMN IF EXISTS file_path");
runSQL($db, 'files: drop file_type', "ALTER TABLE files DROP COLUMN IF EXISTS file_type");
runSQL($db, 'files: drop is_verified', "ALTER TABLE files DROP COLUMN IF EXISTS is_verified");

// 5. files: uploaded_by -> varchar(100)
// First drop FK if exists
runSQL($db, 'files: drop FK uploaded_by', "ALTER TABLE files DROP FOREIGN KEY IF EXISTS files_ibfk_2");
runSQL($db, 'files: change uploaded_by to varchar', "ALTER TABLE files CHANGE COLUMN uploaded_by uploaded_by VARCHAR(100) NOT NULL");
// Update IDs to names for existing
runSQL($db, 'files: update uploaded_by to names', "UPDATE files f JOIN users u ON f.uploaded_by = CAST(u.id AS CHAR) SET f.uploaded_by = u.name WHERE f.uploaded_by REGEXP '^[0-9]+$'");

// 6. deadlines (drop is_global)
runSQL($db, 'deadlines: drop is_global', "ALTER TABLE deadlines DROP COLUMN IF EXISTS is_global");

// 7. deadlines: created_by -> varchar(100)
runSQL($db, 'deadlines: drop FK created_by', "ALTER TABLE deadlines DROP FOREIGN KEY IF EXISTS deadlines_ibfk_2");
runSQL($db, 'deadlines: change created_by to varchar', "ALTER TABLE deadlines CHANGE COLUMN created_by created_by VARCHAR(100) NOT NULL");
runSQL($db, 'deadlines: update created_by to names', "UPDATE deadlines d JOIN users u ON d.created_by = CAST(u.id AS CHAR) SET d.created_by = u.name WHERE d.created_by REGEXP '^[0-9]+$'");

// 8. clients
runSQL($db, 'clients: drop notes', "ALTER TABLE clients DROP COLUMN IF EXISTS notes");

// 9. audit_log
runSQL($db, 'audit_log: drop details', "ALTER TABLE audit_log DROP COLUMN IF EXISTS details");

// 10. service_requests
runSQL($db, 'service_requests: revert transaction_type to service_type', "ALTER TABLE service_requests CHANGE COLUMN transaction_type service_type ENUM('bookkeeping','payroll','tax_preparation','financial_statement','audit_support','other') NOT NULL");

foreach ($results as [$label, $status]) {
    echo "$label: $status\n";
}
?>
