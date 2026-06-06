<?php
// Simulate the API call to test JSON output
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['limit'] = '5';

ob_start();
include 'api_announcements_public.php';
$output = ob_get_clean();

echo "API Response Output:\n";
echo $output . "\n\n";

// Try to decode it
$data = json_decode($output, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "✓ Valid JSON!\n";
    echo "Success: " . ($data['success'] ? 'YES' : 'NO') . "\n";
    echo "Count: " . ($data['count'] ?? 0) . "\n";
    if (!empty($data['data'])) {
        echo "First announcement: " . $data['data'][0]['title'] . "\n";
    }
} else {
    echo "✗ Invalid JSON: " . json_last_error_msg() . "\n";
}
?>
