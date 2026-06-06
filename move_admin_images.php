<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$adminDir = __DIR__ . '/ADMinn/uploads/announcements';
$publicDir = __DIR__ . '/uploads/announcements';

if (!is_dir($adminDir)) { echo "Admin dir missing\n"; exit(1); }
if (!is_dir($publicDir)) mkdir($publicDir, 0755, true);

$files = scandir($adminDir);
$copied = 0;
$updated = 0;
foreach ($files as $f) {
    if ($f === '.' || $f === '..') continue;
    $adminPath = $adminDir . '/' . $f;
    if (!is_file($adminPath)) continue;
    $publicPath = $publicDir . '/' . $f;
    if (!file_exists($publicPath)) {
        if (!copy($adminPath, $publicPath)) {
            echo "Failed to copy $f\n";
            continue;
        }
        $copied++;
    }
    // Update any DB rows that reference ADMinn/uploads/announcements/$f or uploads/announcements/$f
    $like1 = '%ADMinn/uploads/announcements/$f%';
    $stmt = $conn->prepare('SELECT announcements_id, cover_image FROM announcements WHERE cover_image LIKE ? OR cover_image LIKE ?');
    $stmt->execute(["%$f%","%$f%"]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $id = $r['announcements_id'];
        $stmt2 = $conn->prepare('UPDATE announcements SET cover_image = ? WHERE announcements_id = ?');
        $newRel = 'uploads/announcements/' . $f;
        $stmt2->execute([$newRel, $id]);
        $updated++;
    }
}

echo "Copied: $copied, DB updated rows: $updated\n";
?>