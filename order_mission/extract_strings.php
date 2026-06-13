<?php

$pdf = file_get_contents('test_file.pdf');

// Extract ASCII strings of length >= 4
preg_match_all('/[\x20-\x7E]{4,}/', $pdf, $matches);
$strings = array_unique($matches[0]);

$keywords = ['John', 'Doe', '01/29/2026', 'Ordre', 'Mission', 'TAZA', 'Royaume', 'svg', 'rect', 'path'];

echo "Looking for keywords in PDF...\n";
foreach ($keywords as $kw) {
    $found = array_filter($strings, function($s) use ($kw) {
        return stripos($s, $kw) !== false;
    });
    if ($found) {
        echo "Found '$kw': " . implode(', ', array_slice($found, 0, 3)) . "\n";
    } else {
        echo "NOT found: $kw\n";
    }
}

echo "\nAll strings:\n";
foreach (array_slice($strings, 0, 50) as $s) {
    echo "  $s\n";
}
