<?php
require 'config/database.php';
$db = db();
$res = $db->query("DESCRIBE journal_entries");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
