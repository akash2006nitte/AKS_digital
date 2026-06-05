<?php
/**
 * Update Testimonials to Akash K Shetty
 */

require_once __DIR__ . '/config.php';

try {
    // Update all testimonials to Akash K Shetty
    $pdo = db();
    $stmt = $pdo->prepare("UPDATE testimonials SET name = 'Akash K Shetty' WHERE status = 'active'");
    $stmt->execute();
    
    $count = $stmt->rowCount();
    echo "Updated " . $count . " testimonials to 'Akash K Shetty'.<br>";
    echo "<a href='index.php'>View Website</a>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
