<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();
$res = $db->query("SHOW TABLE STATUS WHERE Name = 'service_requests'");
if ($row = $res->fetch_assoc()) {
    echo "Engine: " . $row['Engine'];
}
?>
