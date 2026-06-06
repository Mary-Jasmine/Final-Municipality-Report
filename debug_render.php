<?php
require_once 'config.php';

if (!isset($db) || !($db instanceof Database)) {
    $db = new Database();
    $conn = $db->getConnection();
} else {
    $conn = $db->getConnection();
}

function fetchAnnouncements($conn, $limit = 6, $types = []) {
    $sql = "SELECT announcements_id, title, content, cover_image, type, priority, published_at 
            FROM announcements";
            
    $params = [];
    
    if (!empty($types)) {
        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $sql .= " WHERE type IN ($placeholders)";
        $params = $types;
    }
    
    $sql .= (!empty($types) ? " AND " : " WHERE ") . "(expires_at IS NULL OR expires_at > NOW())";
    $sql .= " ORDER BY published_at DESC";
    
    if ($limit > 0) {
        $sql .= " LIMIT " . intval($limit);
    }

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Announcement query failed: " . $e->getMessage());
        return [];
    }
}

$announcements = fetchAnnouncements($conn, 6);

echo "Rendered HTML:\n\n";
if ($announcements):
    foreach ($announcements as $row):
?>
<div class="announcement-card" 
     id="announcement-<?= $row['announcements_id']; ?>"
     data-full-content="<?= htmlspecialchars($row['content']); ?>"
     data-title="<?= htmlspecialchars($row['title']); ?>"
     data-date="<?= date("F d, Y", strtotime($row['published_at'])); ?>">
    <div class="card-content">
        <div class="card-type"><?= ucfirst(htmlspecialchars($row['type'])); ?></div>
        <div class="card-title"><?= htmlspecialchars($row['title']); ?></div>
    </div>
</div>
<?php
    endforeach;
else:
    echo "<p>No announcements found.</p>";
endif;
?>
