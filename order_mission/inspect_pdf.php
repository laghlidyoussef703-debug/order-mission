<?php

$pdf = file_get_contents('test_file.pdf');

// Find the content stream
if (preg_match('/7 0 obj\s*<<\s*\/Filter \/FlateDecode\s*\/Length (\d+)\s*>>\s*stream\s*(.*?)\s*endstream/s', $pdf, $matches)) {
    $length = (int)$matches[1];
    $stream = substr($matches[2], 0, $length);
    $decompressed = @gzinflate($stream);
    
    if ($decompressed) {
        echo "Decompressed length: " . strlen($decompressed) . "\n\n";
        
        // Look for text
        $keywords = ['John', 'Doe', '01/29/2026', 'Ordre', 'Mission', 'TAZA', 'Royaume', 'svg', 'rect', 'path'];
        foreach ($keywords as $kw) {
            if (stripos($decompressed, $kw) !== false) {
                echo "FOUND: $kw\n";
            } else {
                echo "not found: $kw\n";
            }
        }
        
        echo "\nFirst 1000 chars of decompressed stream:\n";
        echo substr($decompressed, 0, 1000) . "\n";
    } else {
        echo "Failed to decompress stream\n";
    }
} else {
    echo "Could not find content stream\n";
}
