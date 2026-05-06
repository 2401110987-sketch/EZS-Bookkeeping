<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
$db->query($sqlBusReg);
echo "BusReg: " . $db->error . "\n";

$sqlOther = "CREATE TABLE IF NOT EXISTS other_service_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    custom_service_name VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
$db->query($sqlOther);
echo "Other: " . $db->error . "\n";

// Ensure files and requirements have FK!
$db->query("ALTER TABLE files ADD CONSTRAINT fk_files_req FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE");
echo "Files FK: " . $db->error . "\n";

$db->query("ALTER TABLE requirements ADD CONSTRAINT fk_reqs_req FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE");
echo "Reqs FK: " . $db->error . "\n";

echo "Done";
?>
