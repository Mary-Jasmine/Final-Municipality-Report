<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->prepare('SELECT announcements_id, title, status, published_at, expires_at, content FROM announcements ORDER BY created_at DESC LIMIT 15');
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total announcements: " . count($results) . "\n\n";
foreach ($results as $row) {
    echo "ID: " . $row['announcements_id'] . " | Title: " . $row['title'] . "\n";
    echo "  Status: " . $row['status'] . " | Published: " . ($row['published_at'] ?? 'NULL') . " | Expires: " . ($row['expires_at'] ?? 'NULL') . "\n";
    echo "---\n";
}
?>
