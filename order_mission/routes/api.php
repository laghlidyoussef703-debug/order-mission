<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeAuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeMissionController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\MissionOptionController;
use App\Http\Controllers\VehicleController;
use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureEmployeeUser;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/employee/activate', [EmployeeAuthController::class, 'activate'])->name('employee.activate');
Route::post('/employee/login', [EmployeeAuthController::class, 'login'])->name('employee.login');

Route::get('/verify/{missionNumber}/{verificationToken}', [MissionController::class, 'verify'])
    ->name('missions.verify');

Route::middleware(['auth:sanctum', EnsureEmployeeUser::class])->prefix('employee')->group(function () {
    Route::post('/logout', [EmployeeAuthController::class, 'logout'])->name('employee.logout');
    Route::get('/me', [EmployeeAuthController::class, 'me'])->name('employee.me');
    Route::get('/missions', [EmployeeMissionController::class, 'index'])->name('employee.missions.index');
    Route::get('/missions/{mission}', [EmployeeMissionController::class, 'show'])->name('employee.missions.show');
    Route::get('/missions/{mission}/pdf', [EmployeeMissionController::class, 'pdf'])->name('employee.missions.pdf');
});

Route::middleware(['auth:sanctum', EnsureAdminUser::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Vehicles
    Route::apiResource('vehicles', VehicleController::class);
    Route::get('vehicles/{vehicle}/missions', [VehicleController::class, 'missions']);
    Route::get('vehicles/{vehicle}/statistics', [VehicleController::class, 'statistics']);

    // Employees
    Route::apiResource('employees', EmployeeController::class);
    Route::get('employees/{employee}/missions', [EmployeeController::class, 'missions']);
    Route::get('employees/{employee}/statistics', [EmployeeController::class, 'statistics']);

    // Missions
    Route::apiResource('missions', MissionController::class);
    Route::get('missions/{mission}/pdf', [MissionController::class, 'pdf'])->name('missions.pdf');
    Route::patch('missions/{mission}/cancel', [MissionController::class, 'cancel'])->name('missions.cancel');
    Route::patch('missions/groups/{groupReference}/validate', [MissionController::class, 'validateGroup'])->name('missions.groups.validate');
    Route::patch('missions/{mission}/validate', [MissionController::class, 'validateMission'])->name('missions.validate');

    // Mission Options (keep existing)
    Route::get('/mission-options', [MissionOptionController::class, 'index'])->name('mission-options.index');
    Route::post('/mission-options', [MissionOptionController::class, 'store'])->name('mission-options.store');
    Route::get('/mission-options/{missionOption}', [MissionOptionController::class, 'show'])->name('mission-options.show');
    Route::put('/mission-options/{missionOption}', [MissionOptionController::class, 'update'])->name('mission-options.update');
    Route::delete('/mission-options/{missionOption}', [MissionOptionController::class, 'destroy'])->name('mission-options.destroy');
    Route::patch('/mission-options/{missionOption}/deactivate', [MissionOptionController::class, 'deactivate'])->name('mission-options.deactivate');

    // Dashboard / Statistics
    Route::get('dashboard/summary', [DashboardController::class, 'summary']);
    Route::get('statistics/missions', [DashboardController::class, 'missions']);
});
