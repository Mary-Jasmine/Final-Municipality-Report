<?php
require_once 'config.php';
$db = new Database();
$conn = $db->getConnection();

// Check cover_image paths in database
$stmt = $conn->prepare('SELECT announcements_id, title, cover_image FROM announcements LIMIT 10');
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Cover image paths in database:\n";
foreach ($results as $row) {
    echo "ID: " . $row['announcements_id'] . " | Title: " . $row['title'] . " | Path: " . ($row['cover_image'] ?? 'NULL') . "\n";
}
?>
