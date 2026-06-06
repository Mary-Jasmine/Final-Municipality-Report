<?php
session_start();

class Database {
    private $host = "localhost";
    private $db_name = "updatcollab1";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
  
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
        }
        return $this->conn;
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLogged() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
}
// ─── Resource Functions ───────────────────────────────────────────

function getResourcesByType($db, $type) {
    $stmt = $db->prepare("SELECT * FROM resources WHERE type = ? ORDER BY created_at DESC");
    $stmt->execute([$type]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getResourceById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM resources WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createResource($db, $data) {
    $stmt = $db->prepare("
        INSERT INTO resources (type, title, description, category, content, source, created_at)
        VALUES (:type, :title, :description, :category, :content, :source, NOW())
    ");
    $stmt->execute([
        ':type'        => $data['type'],
        ':title'       => $data['title'],
        ':description' => $data['description'],
        ':category'    => $data['category'],
        ':content'     => $data['content'] ?? null,
        ':source'      => $data['source'] ?? null,
    ]);
    return $db->lastInsertId();
}

function updateResource($db, $id, $data) {
    $stmt = $db->prepare("
        UPDATE resources
        SET title       = :title,
            description = :description,
            category    = :category,
            content     = :content,
            source      = :source
        WHERE id = :id
    ");
    $stmt->execute([
        ':title'       => $data['title'],
        ':description' => $data['description'],
        ':category'    => $data['category'],
        ':content'     => $data['content'] ?? null,
        ':source'      => $data['source'] ?? null,
        ':id'          => $id,
    ]);
}

function uploadResourceFile($file, $context = 'admin') {
    $uploadDir = ($context === 'admin') ? '../uploads/resources/' : 'uploads/resources/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!isset($file['error'])) {
        throw new Exception('Unexpected upload error.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new Exception('Uploaded file is too large. Your server may be limited to 40MB; update upload_max_filesize and post_max_size in php.ini to 200MB or higher for larger uploads.');
        case UPLOAD_ERR_PARTIAL:
            throw new Exception('File upload was interrupted. Please try again.');
        case UPLOAD_ERR_NO_FILE:
            throw new Exception('No file was uploaded.');
        default:
            throw new Exception('File upload failed with error code ' . $file['error'] . '.');
    }

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed  = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'ogg', 'mov'];

    if (!in_array($ext, $allowed)) {
        throw new Exception("File type not allowed: .$ext");
    }

    if ($file['size'] > 200 * 1024 * 1024) {
        throw new Exception("File exceeds 200MB limit.");
    }

    $filename = uniqid('res_', true) . '.' . $ext;
    $dest     = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception("Failed to move uploaded file.");
    }

    // Return a path relative to the project root
    return 'uploads/resources/' . $filename;
}

function deleteOldResourceFile($source, $context = 'admin') {
    if (empty($source) || filter_var($source, FILTER_VALIDATE_URL)) {
        return; // Skip URLs, only delete local files
    }

    $path = ($context === 'admin') ? '../' . $source : $source;

    if (file_exists($path)) {
        unlink($path);
    }
}
?>