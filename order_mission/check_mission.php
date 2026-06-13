<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$m = App\Models\Mission::first();
echo "Mission #: " . $m->mission_number . "\n";
echo "Full Name: " . $m->full_name . "\n";
echo "Date: " . $m->document_date->format('d/m/Y') . "\n";
echo "Token: " . substr($m->verification_token, 0, 10) . "...\n";
