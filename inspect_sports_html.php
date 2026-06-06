<?php
$html = @file_get_contents('http://localhost/Municipal_report%2022/announcements.php');
if (!$html) { echo "Fetch failed\n"; exit(1); }
$pos = strpos($html,'SPORTS.png');
if ($pos === false) { echo "SPORTS.png not found\n"; exit; }
$start = max(0,$pos-200);
echo substr($html,$start,400);
?>