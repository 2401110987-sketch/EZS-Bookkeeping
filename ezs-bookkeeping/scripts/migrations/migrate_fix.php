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
    file_put_contents(__DIR__ . '/migrate_log2.txt', $log);
}
function runSQL($db, $label, $sql) {
    $ok = $db->query($sql);
    writeLog("$label: " . ($ok ? 'success' : $db->error));
}

writeLog("Starting fix...");

// check service_requests id type
$res = $db->query("DESCRIBE service_requests");
while($row = $res->fetch_assoc()) {
    if ($row['Field'] == 'id') {
        writeLog("service_requests.id type: " . $row['Type']);
    }
}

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

echo "Done. Check migrate_log2.txt";
