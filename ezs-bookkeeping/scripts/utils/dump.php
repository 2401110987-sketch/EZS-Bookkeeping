<?php
require 'c:/xampp/htdocs/ezs-bookkeeping/config/database.php';
$db=db();
$res=$db->query('SHOW TABLES');
while($row=$res->fetch_array()) {
    echo "TABLE: " . $row[0]."\n";
    $res2=$db->query('DESCRIBE '.$row[0]);
    while($row2=$res2->fetch_assoc()) echo '  '.$row2['Field'].' '.$row2['Type']."\n";
}
?>
