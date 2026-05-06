<?php
require_once __DIR__ . '/../../config/database.php';

try {
    $db = db();
    
    // 1. Add missing columns
    $db->query("ALTER TABLE files ADD COLUMN file_path VARCHAR(500) NOT NULL DEFAULT '' AFTER stored_name");
    $db->query("ALTER TABLE files ADD COLUMN file_type VARCHAR(100) DEFAULT NULL AFTER file_path");
    $db->query("ALTER TABLE files ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER category");
    
    // 2. Map existing names to user IDs for uploaded_by
    $users = db_query("SELECT id, name FROM users");
    foreach ($users as $u) {
        $stmt = $db->prepare("UPDATE files SET uploaded_by = ? WHERE uploaded_by = ?");
        $stmt->bind_param("ss", $u['id'], $u['name']);
        $stmt->execute();
        $stmt->close();
    }
    
    // 3. Fallback for any uploaded_by that couldn't be mapped
    $adminId = db_query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")[0]['id'] ?? 1;
    $db->query("UPDATE files SET uploaded_by = '$adminId' WHERE uploaded_by NOT REGEXP '^[0-9]+$'");
    
    // 4. Alter uploaded_by column to INT
    $db->query("ALTER TABLE files MODIFY COLUMN uploaded_by INT UNSIGNED NOT NULL");
    
    // 5. Add foreign keys (if they don't exist)
    $db->query("ALTER TABLE files ADD CONSTRAINT fk_files_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE");
    
    echo "Migration completed successfully!";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . " | " . db()->error;
}
