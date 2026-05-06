<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();

// Create a temp table with distinct rows
$db->query("CREATE TABLE temp_requests AS SELECT DISTINCT * FROM service_requests");
if ($db->error) die("Temp Table error: " . $db->error);

$db->query("TRUNCATE TABLE service_requests");
if ($db->error) die("Truncate error: " . $db->error);

$db->query("INSERT INTO service_requests SELECT * FROM temp_requests");
if ($db->error) die("Insert error: " . $db->error);

$db->query("DROP TABLE temp_requests");

// Now add the primary key and auto_increment!
$db->query("ALTER TABLE service_requests ADD PRIMARY KEY (id)");
echo "PK Add: " . $db->error . "\n";

$db->query("ALTER TABLE service_requests MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");
echo "AI Add: " . $db->error . "\n";

// Requirements table was missing PK too!
$db->query("ALTER TABLE requirements ADD PRIMARY KEY (id)");
$db->query("ALTER TABLE requirements MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");

// Now create the new tables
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

echo "Fixed!";
?>
