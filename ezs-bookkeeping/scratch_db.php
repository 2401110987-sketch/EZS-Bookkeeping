<?php
require 'config/database.php';
$res = db()->query('SHOW TABLES');
while($r = $res->fetch_row()) {
    echo $r[0] . "\n";
    $c = db()->query('DESCRIBE ' . $r[0]);
    while($col = $c->fetch_assoc()) {
        echo "  " . $col['Field'] . " " . $col['Type'] . "\n";
    }
}
