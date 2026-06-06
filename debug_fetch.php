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
    
    echo "DEBUG SQL: $sql\n";
    echo "DEBUG Params: " . json_encode($params) . "\n\n";

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "DEBUG Results count: " . count($results) . "\n";
        foreach ($results as $row) {
            echo "  - " . $row['title'] . "\n";
        }
        return $results;
    } catch (PDOException $e) {
        error_log("Announcement query failed: " . $e->getMessage());
        return [];
    }
}

echo "Testing fetchAnnouncements with 6 limit, no types:\n";
fetchAnnouncements($conn, 6);
?>
