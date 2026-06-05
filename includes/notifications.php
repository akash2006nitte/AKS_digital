<?php
/**
 * AKS Digital - Notification Functions
 */

/**
 * Send notification to user
 */
function send_notification($user_id, $type, $title, $message, $link = null) {
    try {
        return insert('notifications', [
            'user_id' => $user_id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } catch (Exception $e) {
        error_log("Failed to send notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count for user
 */
function get_unread_notification_count($user_id) {
    $result = fetchOne("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0", [$user_id]);
    return $result['total'] ?? 0;
}

/**
 * Get notifications for user
 */
function get_notifications($user_id, $limit = 10, $unread_only = false) {
    $sql = "SELECT * FROM notifications WHERE user_id = ?";
    $params = [$user_id];
    
    if ($unread_only) {
        $sql .= " AND is_read = 0";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT " . intval($limit);
    
    return fetchAll($sql, $params);
}

/**
 * Mark notification as read
 */
function mark_notification_read($notification_id, $user_id) {
    return query("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?", 
        [$notification_id, $user_id]);
}

/**
 * Mark all notifications as read for user
 */
function mark_all_notifications_read($user_id) {
    return query("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0", 
        [$user_id]);
}
