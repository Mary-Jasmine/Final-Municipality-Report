<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$newPath = 'uploads/announcements/SPORTS.png';
$stmt = $conn->prepare('UPDATE announcements SET cover_image = ? WHERE title = "Barangay Sports Festival"');
$success = $stmt->execute([$newPath]);
if ($success) {
    echo "DB update OK\n";
    $stmt = $conn->prepare('SELECT announcements_id, title, cover_image FROM announcements WHERE title = "Barangay Sports Festival"');
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "DB update FAILED\n";
}
?>