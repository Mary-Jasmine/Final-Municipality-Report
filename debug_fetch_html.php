<?php
$url = 'http://localhost/Municipal_report%2022/announcements.php';
$opts = ['http' => ['timeout' => 5]];
$context = stream_context_create($opts);
$html = @file_get_contents($url, false, $context);
if ($html === false) {
    echo "Failed to fetch $url\n";
    exit(1);
}
$foundSports = strpos($html, 'SPORTS.png') !== false;
$foundOld = strpos($html, 'announcement_1765189319') !== false;
echo "SPORTS.png in HTML: " . ($foundSports ? 'YES' : 'NO') . "\n";
echo "announcement_1765189319 in HTML: " . ($foundOld ? 'YES' : 'NO') . "\n";
// print the first 800 characters for inspection
echo "\nHTML snippet:\n" . substr($html, 0, 800) . "\n";
?>