<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();
$res = $db->query("SHOW CREATE TABLE service_requests");
$row = $res->fetch_assoc();
echo $row['Create Table'];
?>
