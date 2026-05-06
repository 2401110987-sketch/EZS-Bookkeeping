<?php
require 'config/database.php';
$res = db()->query('SHOW TABLES');
while ($row = $res->fetch_row()) echo $row[0].PHP_EOL;
$res = db()->query("SHOW COLUMNS FROM service_requests");
while ($row = $res->fetch_row()) {
    if ($row[0] === 'service_type' || $row[0] === 'status' || $row[0] === 'rejection_reason') {
        echo $row[0] . " -> " . $row[1] . PHP_EOL;
    }
}
?>
