<?php
// chat_api.php — Real-time chat AJAX endpoint
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
requireLogin();

header('Content-Type: application/json');
$uid    = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── GET: fetch messages between two users ─────────────────────
if ($action === 'fetch') {
    $otherId = (int)($_GET['with'] ?? 0);
    if (!$otherId) { echo json_encode(['success'=>false,'msg'=>'Invalid user']); exit; }

    // Mark incoming as read
    db_execute(
        "UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0",
        'ii', [$otherId, $uid]
    );

    $messages = db_query(
        "SELECT m.*, u.name AS sender_name
         FROM messages m
         JOIN users u ON u.id = m.sender_id
         WHERE (m.sender_id=? AND m.receiver_id=?)
            OR (m.sender_id=? AND m.receiver_id=?)
         ORDER BY m.created_at ASC
         LIMIT 100",
        'iiii', [$uid,$otherId,$otherId,$uid]
    );

    echo json_encode(['success'=>true,'messages'=>$messages,'my_id'=>$uid]);
    exit;
}

// ── GET: unread count ─────────────────────────────────────────
if ($action === 'unread') {
    $row = db_query(
        "SELECT COUNT(*) AS n FROM messages WHERE receiver_id=? AND is_read=0",
        'i', [$uid], true
    );
    echo json_encode(['count' => (int)($row['n']??0)]);
    exit;
}

// ── GET: conversation list ────────────────────────────────────
if ($action === 'threads') {
    if (isAdmin()) {
        // Admin sees all clients who have messaged
        $threads = db_query(
            "SELECT u.id, u.name, c.company,
                    (SELECT COUNT(*) FROM messages WHERE sender_id=u.id AND receiver_id=? AND is_read=0) AS unread,
                    (SELECT created_at FROM messages
                     WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id)
                     ORDER BY created_at DESC LIMIT 1) AS last_time,
                    (SELECT message FROM messages
                     WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id)
                     ORDER BY created_at DESC LIMIT 1) AS last_msg
             FROM users u
             JOIN clients cl ON cl.user_id = u.id
             LEFT JOIN clients c ON c.user_id = u.id
             WHERE u.role='client' AND u.is_active=1
             ORDER BY last_time DESC",
            'iiiii', [$uid,$uid,$uid,$uid,$uid]
        );
    } else {
        // Client sees admin(s)
        $threads = db_query(
            "SELECT u.id, u.name, '' AS company,
                    (SELECT COUNT(*) FROM messages WHERE sender_id=u.id AND receiver_id=? AND is_read=0) AS unread,
                    (SELECT created_at FROM messages
                     WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id)
                     ORDER BY created_at DESC LIMIT 1) AS last_time,
                    (SELECT message FROM messages
                     WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id)
                     ORDER BY created_at DESC LIMIT 1) AS last_msg
             FROM users u WHERE u.role='admin' AND u.is_active=1",
            'iiiii', [$uid,$uid,$uid,$uid,$uid]
        );
    }
    echo json_encode(['success'=>true,'threads'=>$threads,'my_id'=>$uid]);
    exit;
}

// ── POST: send message ────────────────────────────────────────
if ($action === 'send' && $_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success'=>false,'msg'=>'CSRF error']); exit;
    }
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $message    = trim($_POST['message'] ?? '');

    if (!$receiverId || !$message) {
        echo json_encode(['success'=>false,'msg'=>'Missing fields']); exit;
    }

    $message = htmlspecialchars(strip_tags($message), ENT_QUOTES, 'UTF-8');
    if (strlen($message) > 1000) { $message = substr($message, 0, 1000); }

    // Verify receiver exists
    $receiver = db_query("SELECT id, name, role FROM users WHERE id=? AND is_active=1", 'i', [$receiverId], true);
    if (!$receiver) { echo json_encode(['success'=>false,'msg'=>'User not found']); exit; }

    $msgId = db_execute(
        "INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)",
        'iis', [$uid, $receiverId, $message], true
    );

    // Push notification to receiver
    $senderName = $_SESSION['user_name'] ?? 'Someone';
    createNotification($receiverId,
        "New message from $senderName",
        strlen($message) > 60 ? substr($message,0,60).'…' : $message,
        'info'
    );

    $row = db_query("SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.id=?", 'i', [$msgId], true);
    echo json_encode(['success'=>true,'message'=>$row]);
    exit;
}

// ── GET: find first admin (for clients who haven't chatted yet)
if ($action === 'find_admin') {
    $admin = db_query("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id LIMIT 1", '', [], true);
    echo json_encode(['admin_id' => $admin['id'] ?? null]);
    exit;
}

echo json_encode(['success'=>false,'msg'=>'Invalid action']);