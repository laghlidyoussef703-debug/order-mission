<?php

use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'Order Mission API']);
});

Route::get('/verify/{missionNumber}/{verificationToken}', [VerificationController::class, 'verifyPage'])
    ->name('missions.verify.web');

Route::get('/verify/{missionNumber}/{verificationToken}/pdf', [VerificationController::class, 'verifyPdf'])
    ->name('missions.verify.pdf');
