<?php
require_once __DIR__ . '/../../config/database.php';

$db = db();
$results = [];

function runSQL($db, $label, $sql) {
    $ok = $db->query($sql);
    $results[] = [$label, $ok ? 'success' : $db->error];
}

// 1. service_requests table updates
runSQL($db, 'service_requests: ENUM service_type add business_registration', "ALTER TABLE service_requests CHANGE COLUMN service_type service_type ENUM('bookkeeping','payroll','tax_preparation','financial_statement','audit_support','business_registration','other') NOT NULL");
runSQL($db, 'service_requests: ENUM status add processing', "ALTER TABLE service_requests CHANGE COLUMN status status ENUM('pending','under_review','approved','rejected','processing','completed') NOT NULL DEFAULT 'pending'");
runSQL($db, 'service_requests: add rejection_reason', "ALTER TABLE service_requests ADD COLUMN rejection_reason TEXT DEFAULT NULL AFTER status");
runSQL($db, 'service_requests: add processing_date', "ALTER TABLE service_requests ADD COLUMN processing_date DATETIME DEFAULT NULL AFTER rejection_reason");
runSQL($db, 'service_requests: add processing_type', "ALTER TABLE service_requests ADD COLUMN processing_type ENUM('online_orus', 'bir_visit') DEFAULT NULL AFTER processing_date");
runSQL($db, 'service_requests: add request_details', "ALTER TABLE service_requests ADD COLUMN request_details JSON DEFAULT NULL AFTER description");

// 2. files table updates
runSQL($db, 'files: ENUM category updates', "ALTER TABLE files CHANGE COLUMN category category ENUM('client_document','admin_report','receipt','invoice','sales_invoice','purchase_receipt','expense_receipt','requirement','other') NOT NULL DEFAULT 'client_document'");

// 3. New requirements table
$sqlReq = "CREATE TABLE IF NOT EXISTS requirements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    requirement_name VARCHAR(255) NOT NULL,
    status ENUM('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending',
    deadline_date DATE DEFAULT NULL,
    file_id INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE SET NULL
) ENGINE=InnoDB;";
runSQL($db, 'requirements: create table', $sqlReq);

// 4. New journal_entries table
$sqlJournal = "CREATE TABLE IF NOT EXISTS journal_entries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    entry_date DATE NOT NULL,
    account_code VARCHAR(50) NOT NULL,
    account_name VARCHAR(150) NOT NULL,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    description TEXT,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
runSQL($db, 'journal_entries: create table', $sqlJournal);

// 5. New workflow_steps table
$sqlWorkflow = "CREATE TABLE IF NOT EXISTS workflow_steps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    step_name VARCHAR(150) NOT NULL,
    status ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
    completed_at DATETIME DEFAULT NULL,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
runSQL($db, 'workflow_steps: create table', $sqlWorkflow);

foreach ($results as [$label, $status]) {
    echo "$label: $status\n";
}
?>
