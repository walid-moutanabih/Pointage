<?php

use App\Http\Controllers\Api\AbsenceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\CongeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PointageController;
use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// Public (at most 10 login attempts per minute)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Any logged-in user, limited to their own data
Route::middleware(['auth:sanctum', 'own-data'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Attendance
    Route::post('/qr/validate', [QrCodeController::class, 'validateQr']);
    Route::post('/location/check', [LocationController::class, 'check']);
    Route::post('/pointage', [PointageController::class, 'pointer']);
    Route::get('/pointage/hours/{userId}', [PointageController::class, 'workedHours']);
    Route::get('/pointages/history/{userId}', [PointageController::class, 'history']);

    // Leave
    Route::post('/conges', [CongeController::class, 'store']);
    Route::get('/conges/employee/{userId}', [CongeController::class, 'employeeConges']);

    // Absences
    Route::post('/absences/justify', [AbsenceController::class, 'justify']);
    Route::get('/absences/employee/{userId}', [AbsenceController::class, 'employeeAbsences']);

    // Dashboard
    Route::get('/dashboard/employee/{userId}', [DashboardController::class, 'employee']);
});

// Admins only
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    // Employees
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::post('/employees', [EmployeeController::class, 'store']);
    Route::put('/employees/{id}', [EmployeeController::class, 'update']);
    Route::delete('/employees/{id}', [EmployeeController::class, 'destroy']);

    // Company zone and QR code screen
    Route::get('/settings', [CompanySettingController::class, 'index']);
    Route::put('/settings', [CompanySettingController::class, 'update']);
    Route::get('/qr/current', [QrCodeController::class, 'current']);
    Route::post('/qr/generate', [QrCodeController::class, 'generate']);

    // Leave
    Route::get('/conges', [CongeController::class, 'index']);
    Route::put('/conges/{id}/validate', [CongeController::class, 'validateConge']);
    Route::put('/conges/{id}/refuse', [CongeController::class, 'refuseConge']);

    // Absences
    Route::get('/absences', [AbsenceController::class, 'index']);
    Route::post('/absences/generate', [AbsenceController::class, 'generate']);
    Route::get('/absences/{id}/document', [AbsenceController::class, 'document']);
    Route::put('/absences/{id}/approve', [AbsenceController::class, 'approve']);
    Route::put('/absences/{id}/reject', [AbsenceController::class, 'reject']);
    Route::put('/absences/{id}/leave', [AbsenceController::class, 'convertToLeave']);
    Route::put('/absences/{id}/missing-hours', [AbsenceController::class, 'convertToMissingHours']);

    // Dashboard and reports
    Route::get('/dashboard/admin', [DashboardController::class, 'admin']);
    Route::get('/reports', [ReportController::class, 'index']);
});
