<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();

$db->query("SET FOREIGN_KEY_CHECKS = 0;");

// Create a temp table with distinct rows
$db->query("CREATE TABLE IF NOT EXISTS temp_requests AS SELECT DISTINCT * FROM service_requests");
if ($db->error) die("Temp Table error: " . $db->error);

$db->query("TRUNCATE TABLE service_requests");
if ($db->error) die("Truncate error: " . $db->error);

$db->query("INSERT INTO service_requests SELECT * FROM temp_requests");
if ($db->error) die("Insert error: " . $db->error);

$db->query("DROP TABLE temp_requests");

// Now add the primary key and auto_increment!
// First drop any existing indexes on id to avoid issues, or just ignore errors
$db->query("ALTER TABLE service_requests ADD PRIMARY KEY (id)");
echo "PK Add: " . $db->error . "\n";

$db->query("ALTER TABLE service_requests MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");
echo "AI Add: " . $db->error . "\n";

// Requirements table was missing PK too!
$db->query("ALTER TABLE requirements ADD PRIMARY KEY (id)");
$db->query("ALTER TABLE requirements MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");

$db->query("SET FOREIGN_KEY_CHECKS = 1;");

echo "Fixed!";
?>
