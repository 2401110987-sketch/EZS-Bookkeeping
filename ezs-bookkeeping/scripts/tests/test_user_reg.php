<?php
require_once __DIR__ . '/../../config/database.php';

try {
    $db = db();
    $result = db_query("DESCRIBE users");
    foreach($result as $r) {
        echo $r['Field'] . " - " . $r['Type'] . " - Null: " . $r['Null'] . " - Default: " . $r['Default'] . "<br>";
    }
    
    // Also try to insert a dummy user
    $hash = password_hash('Test1234', PASSWORD_BCRYPT);
    $res = $db->query("INSERT INTO users (name, email, password, role) VALUES ('Test', 'test@test.com', '$hash', 'client')");
    if ($res) {
        echo "<br>Insert success! ID: " . $db->insert_id;
        $db->query("DELETE FROM users WHERE email='test@test.com'");
    } else {
        echo "<br>Insert failed: " . $db->error;
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . " | " . db()->error;
}
