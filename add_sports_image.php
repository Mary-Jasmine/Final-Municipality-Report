<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Assign an existing image to the sports festival
$imagePath = 'uploads/announcements/announcement_1765189319_6936a6c7d0571.jpg';

$stmt = $conn->prepare('UPDATE announcements SET cover_image = ? WHERE title = "Barangay Sports Festival"');
$stmt->execute([$imagePath]);

echo "Updated Sports Festival announcement with image.\n\n";

// Verify the update
$stmt = $conn->prepare('SELECT announcements_id, title, cover_image FROM announcements WHERE title = "Barangay Sports Festival"');
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Updated Record:\n";
echo json_encode($result, JSON_PRETTY_PRINT);
?>
