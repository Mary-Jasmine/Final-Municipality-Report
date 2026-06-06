<?php
$url = 'http://localhost/Municipal_report%2022/ADMinn/admin_announcement.php';
$html = @file_get_contents($url);
if (!$html) { echo "Failed to fetch admin page\n"; exit(1); }
$needle = 'announcement_1778864779_6a07528b9c1cb.png';
$found = strpos($html, $needle) !== false;
if ($found) {
    echo "Found needle in admin HTML\n";
    $pos = strpos($html, $needle);
    $start = max(0, $pos-200);
    echo substr($html, $start, 400) . "\n";
} else {
    echo "Needle not found; searching for 'TESTING' title\n";
    $pos = strpos($html, 'TESTING');
    if ($pos === false) { echo "'TESTING' not found\n"; exit; }
    $start = max(0,$pos-200);
    echo substr($html,$start,400) . "\n";
}
?>