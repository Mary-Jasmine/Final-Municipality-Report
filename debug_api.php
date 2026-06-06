<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Check what's in the database for sports festival
$stmt = $conn->prepare('SELECT announcements_id, title, cover_image FROM announcements WHERE title LIKE "%Sports%" LIMIT 1');
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Database record:\n";
echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";

// Now test the API
echo "Testing API response:\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/Municipal_report%2022/api_announcements_public.php?limit=20');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: " . $http_code . "\n";
echo "Response:\n" . $response . "\n";
?>
