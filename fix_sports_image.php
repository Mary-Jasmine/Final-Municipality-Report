<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Update the sports festival to remove the missing image path
$stmt = $conn->prepare('UPDATE announcements SET cover_image = NULL WHERE title = "Barangay Sports Festival"');
$stmt->execute();

echo "Updated Sports Festival announcement. Removed missing image path.\n";

// Verify the update
$stmt = $conn->prepare('SELECT announcements_id, title, cover_image FROM announcements WHERE title = "Barangay Sports Festival"');
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode($result, JSON_PRETTY_PRINT);
?>
