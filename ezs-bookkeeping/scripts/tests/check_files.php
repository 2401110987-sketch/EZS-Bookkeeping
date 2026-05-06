<?php
require_once __DIR__ . '/../../config/database.php';
$db = db();
$res = $db->query("SHOW CREATE TABLE files");
$row = $res->fetch_assoc();
echo $row['Create Table'] . "\n\n";

$res = $db->query("SHOW CREATE TABLE requirements");
if ($row = $res->fetch_assoc()) {
    echo $row['Create Table'] . "\n\n";
}
?>
