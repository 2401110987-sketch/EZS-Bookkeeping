<?php
require_once __DIR__ . '/../../config/database.php';

try {
    $result = db_execute(
        "INSERT INTO files (uploaded_by, original_name, stored_name, file_path, category) 
         VALUES (1, 'test.txt', 'test.txt', 'uploads/test.txt', 'sales_journal')"
    );
    if ($result) {
        echo "Successfully inserted test file.";
        db_execute("DELETE FROM files WHERE original_name='test.txt'");
    } else {
        echo "Insert Failed: " . db()->error;
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
