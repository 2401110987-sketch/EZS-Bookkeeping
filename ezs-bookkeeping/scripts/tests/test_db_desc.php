<?php
require_once __DIR__ . '/../../config/database.php';

try {
    $rows = db_query("DESCRIBE files");
    if ($rows) {
        foreach($rows as $row) {
            echo $row['Field'] . " - " . $row['Type'] . "<br>";
        }
    } else {
        echo "Failed to describe files.";
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
