<?php
// ============================================================
// ShopEase AI — Live Admin Notification Stream (SSE)
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable buffering on Nginx

// Only admins can subscribe
if (!isAdmin()) {
    echo "data: " . json_encode(['error' => 'Unauthorized']) . "\n\n";
    ob_flush();
    flush();
    exit;
}

// The stream is read-only. Release the PHP session file lock so admin page loads
// and AJAX calls are not blocked while this 28-second SSE request stays open.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Track what notifications have already been sent to this stream
$sentIds = [];

// Timeout after 30 seconds of execution to avoid server resources hogging (browser will auto-reconnect)
$startTime = time();
while (time() - $startTime < 28) {
    // Fetch unread notifications
    $stmt = $pdo->prepare("
        SELECT id, type, title, message, created_at 
        FROM admin_notifications 
        WHERE is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $notifications = $stmt->fetchAll();
    
    $newNotifs = [];
    foreach ($notifications as $n) {
        if (!in_array($n['id'], $sentIds)) {
            $newNotifs[] = $n;
            $sentIds[] = $n['id'];
        }
    }
    
    if (!empty($newNotifs)) {
        echo "data: " . json_encode(['notifications' => $newNotifs]) . "\n\n";
        ob_flush();
        flush();
    } else {
        // Send a heartbeat comment
        echo ": heartbeat\n\n";
        ob_flush();
        flush();
    }
    
    sleep(3); // sleep for 3 seconds before polling database again
}
exit;
