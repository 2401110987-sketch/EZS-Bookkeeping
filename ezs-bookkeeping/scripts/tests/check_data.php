<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();
$res = $db->query("SELECT * FROM service_requests");
while($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Title: " . $row['title'] . "\n";
}
?>
