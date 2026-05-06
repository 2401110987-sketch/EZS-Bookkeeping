<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';

$db = db();
$log = "";

function writeLog($msg) {
    global $log;
    $log .= $msg . "\n";
    file_put_contents(__DIR__ . '/migrate_log.txt', $log);
}

function runSQL($db, $label, $sql) {
    $ok = $db->query($sql);
    writeLog("$label: " . ($ok ? 'success' : $db->error));
}

writeLog("Starting Migration 5...");

// 1. Create services table
$sqlServices = "CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    system_key VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;";
runSQL($db, 'Create services table', $sqlServices);

$servicesToInsert = [
    ['Bookkeeping', 'bookkeeping'],
    ['Payroll Processing', 'payroll'],
    ['Tax Preparation and Compliance', 'tax_preparation'],
    ['Financial Statement Preparation', 'financial_statement'],
    ['Audit Support', 'audit_support'],
    ['Business Registration', 'business_registration'],
    ['Other', 'other']
];
foreach ($servicesToInsert as [$name, $key]) {
    $db->query("INSERT IGNORE INTO services (name, system_key) VALUES ('" . $db->real_escape_string($name) . "', '" . $db->real_escape_string($key) . "')");
}

// Add service_id to service_requests
runSQL($db, 'Add service_id to service_requests', "ALTER TABLE service_requests ADD COLUMN service_id INT UNSIGNED DEFAULT NULL AFTER title");
runSQL($db, 'Add FK for service_id', "ALTER TABLE service_requests ADD CONSTRAINT fk_sr_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL");

// Migrate data
$requests = $db->query("SELECT id, service_type FROM service_requests");
if ($requests) {
    writeLog("Migrating service_type to service_id for " . $requests->num_rows . " requests");
    while($row = $requests->fetch_assoc()) {
        $svcKey = $row['service_type'];
        $svcRes = $db->query("SELECT id FROM services WHERE system_key = '$svcKey'");
        if ($svcRes && $svcRes->num_rows > 0) {
            $svcId = $svcRes->fetch_assoc()['id'];
            $db->query("UPDATE service_requests SET service_id=$svcId WHERE id=" . $row['id']);
        }
    }
} else {
    writeLog("Error selecting service_type: " . $db->error);
}

// Drop service_type and reviewer_name from service_requests
runSQL($db, 'Drop service_type from service_requests', "ALTER TABLE service_requests DROP COLUMN service_type");
runSQL($db, 'Drop reviewer_name from service_requests', "ALTER TABLE service_requests DROP COLUMN reviewer_name");

// 3. Normalize JSON fields
$sqlBusReg = "CREATE TABLE IF NOT EXISTS business_registration_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    business_name VARCHAR(255),
    organization_type VARCHAR(100),
    owner_name VARCHAR(255),
    tin_number VARCHAR(100),
    line_of_business VARCHAR(255),
    business_address TEXT,
    has_existing ENUM('yes','no') DEFAULT 'no',
    existing_count INT DEFAULT NULL,
    existing_locs TEXT,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
runSQL($db, 'Create business_registration_details', $sqlBusReg);

$sqlOther = "CREATE TABLE IF NOT EXISTS other_service_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    custom_service_name VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;";
runSQL($db, 'Create other_service_details', $sqlOther);

// Migrate JSON data
$reqsWithDetails = $db->query("SELECT id, request_details FROM service_requests WHERE request_details IS NOT NULL");
if ($reqsWithDetails) {
    writeLog("Migrating request_details for " . $reqsWithDetails->num_rows . " requests");
    while($row = $reqsWithDetails->fetch_assoc()) {
        $data = json_decode($row['request_details'], true);
        if ($data) {
            if (isset($data['business_name']) || isset($data['business_type']) || isset($data['organization_type'])) {
                $bName = $db->real_escape_string($data['business_name'] ?? '');
                $oType = $db->real_escape_string($data['organization_type'] ?? $data['business_type'] ?? '');
                $oName = $db->real_escape_string($data['owner_name'] ?? '');
                $tin = $db->real_escape_string($data['tin_number'] ?? '');
                $lBus = $db->real_escape_string($data['line_of_business'] ?? '');
                $bAdd = $db->real_escape_string($data['business_address'] ?? '');
                $hExt = $db->real_escape_string($data['has_existing'] ?? 'no');
                $eCnt = !empty($data['existing_count']) ? (int)$data['existing_count'] : 'NULL';
                $eLoc = $db->real_escape_string($data['existing_locs'] ?? '');
                
                $db->query("INSERT INTO business_registration_details (request_id, business_name, organization_type, owner_name, tin_number, line_of_business, business_address, has_existing, existing_count, existing_locs) VALUES ({$row['id']}, '$bName', '$oType', '$oName', '$tin', '$lBus', '$bAdd', '$hExt', $eCnt, '$eLoc')");
            } elseif (isset($data['custom_service'])) {
                $cName = $db->real_escape_string($data['custom_service']);
                $db->query("INSERT INTO other_service_details (request_id, custom_service_name) VALUES ({$row['id']}, '$cName')");
            }
        }
    }
} else {
    writeLog("Error selecting request_details: " . $db->error);
}

// Drop JSON request_details
runSQL($db, 'Drop request_details from service_requests', "ALTER TABLE service_requests DROP COLUMN request_details");

// 4. Create chart_of_accounts
$sqlChart = "CREATE TABLE IF NOT EXISTS chart_of_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(50) NOT NULL UNIQUE,
    account_name VARCHAR(150) NOT NULL,
    account_type ENUM('asset','liability','equity','revenue','expense') NOT NULL DEFAULT 'asset'
) ENGINE=InnoDB;";
runSQL($db, 'Create chart_of_accounts', $sqlChart);

runSQL($db, 'Add account_id to journal_entries', "ALTER TABLE journal_entries ADD COLUMN account_id INT UNSIGNED DEFAULT NULL AFTER entry_date");

$journals = $db->query("SELECT id, account_code, account_name FROM journal_entries");
if ($journals && $journals->num_rows > 0) {
    writeLog("Migrating journal_entries for " . $journals->num_rows . " entries");
    while($row = $journals->fetch_assoc()) {
        $code = $db->real_escape_string($row['account_code']);
        $name = $db->real_escape_string($row['account_name']);
        $db->query("INSERT IGNORE INTO chart_of_accounts (account_code, account_name) VALUES ('$code', '$name')");
        $accRes = $db->query("SELECT id FROM chart_of_accounts WHERE account_code = '$code'");
        if ($accRes && $accRes->num_rows > 0) {
            $accId = $accRes->fetch_assoc()['id'];
            $db->query("UPDATE journal_entries SET account_id=$accId WHERE id=" . $row['id']);
        }
    }
}

runSQL($db, 'Drop account_code from journal_entries', "ALTER TABLE journal_entries DROP COLUMN account_code");
runSQL($db, 'Drop account_name from journal_entries', "ALTER TABLE journal_entries DROP COLUMN account_name");
runSQL($db, 'Add FK for account_id', "ALTER TABLE journal_entries ADD CONSTRAINT fk_je_account FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id) ON DELETE RESTRICT");

writeLog("Migration complete.");
echo "Done! Check migrate_log.txt";
?>
