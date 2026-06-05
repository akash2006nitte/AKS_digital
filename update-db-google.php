<?php
/**
 * AKS Digital - Database Update Script
 * Run this script to add required tables and columns
 */

require_once __DIR__ . '/config.php';

echo "<h2>Database Update</h2>";
echo "<hr>";

try {
    $db = db();
    
    // Check if notifications table exists
    $stmt = $db->query("SHOW TABLES LIKE 'notifications'");
    $has_notifications = $stmt->fetch();
    
    if (!$has_notifications) {
        echo "<p>Creating notifications table...</p>";
        $db->exec("CREATE TABLE notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            link VARCHAR(500) DEFAULT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_read (user_id, is_read),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "<p style='color: green;'>✓ notifications table created successfully</p>";
    } else {
        echo "<p style='color: blue;'>ℹ notifications table already exists</p>";
    }
    
    // Check if google_id column exists
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'google_id'");
    $has_google_id = $stmt->fetch();
    
    if (!$has_google_id) {
        echo "<p>Adding google_id column...</p>";
        $db->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(100) DEFAULT NULL AFTER avatar");
        $db->exec("ALTER TABLE users ADD UNIQUE KEY google_id_unique (google_id)");
        echo "<p style='color: green;'>✓ google_id column added successfully</p>";
    } else {
        echo "<p style='color: blue;'>ℹ google_id column already exists</p>";
    }
    
    // Check if ip_address column exists
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'ip_address'");
    $has_ip = $stmt->fetch();
    
    if (!$has_ip) {
        echo "<p>Adding ip_address column...</p>";
        $db->exec("ALTER TABLE users ADD COLUMN ip_address VARCHAR(45) DEFAULT NULL AFTER last_login");
        echo "<p style='color: green;'>✓ ip_address column added successfully</p>";
    } else {
        echo "<p style='color: blue;'>ℹ ip_address column already exists</p>";
    }
    
    // Check if user_agent column exists
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'user_agent'");
    $has_agent = $stmt->fetch();
    
    if (!$has_agent) {
        echo "<p>Adding user_agent column...</p>";
        $db->exec("ALTER TABLE users ADD COLUMN user_agent TEXT DEFAULT NULL AFTER ip_address");
        echo "<p style='color: green;'>✓ user_agent column added successfully</p>";
    } else {
        echo "<p style='color: blue;'>ℹ user_agent column already exists</p>";
    }
    
    echo "<hr>";
    echo "<p style='color: green; font-weight: bold;'>Database update completed successfully!</p>";
    echo "<p><a href='index.php'>← Back to Home</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
