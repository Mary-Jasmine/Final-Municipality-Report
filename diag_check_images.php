<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare('SELECT announcements_id, title, cover_image, created_at FROM announcements ORDER BY created_at DESC LIMIT 30');
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "ID | Title | cover_image | file_exists | HTTP HEAD status\n";
foreach ($rows as $r) {
    $id = $r['announcements_id'];
    $title = $r['title'];
    $path = $r['cover_image'];
    $fileExists = ($path && file_exists(__DIR__ . '/' . $path)) ? 'YES' : 'NO';

    $url = 'http://localhost/Municipal_report%2022/' . ltrim($path, '/');
    $httpStatus = 'N/A';
    if ($path) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_exec($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    }

    echo "$id | $title | $path | $fileExists | $httpStatus\n";
}
?>