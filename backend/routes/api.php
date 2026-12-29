<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\CongeController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\Api\PointageController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\AbsenceController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;



Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/employees', [EmployeeController::class, 'index']);
Route::post('/employees', [EmployeeController::class, 'store']);
Route::delete('/employees/{id}', [EmployeeController::class, 'destroy']);
Route::put('/employees/{id}', [EmployeeController::class, 'update']);
Route::post('/conges', [CongeController::class, 'store']);
Route::get('/conges', [CongeController::class, 'index']);
Route::get('/conges/employee/{userId}', [CongeController::class, 'employeeConges']);
Route::put('/conges/{id}/validate', [CongeController::class, 'validateConge']);
Route::put('/conges/{id}/refuse', [CongeController::class, 'refuseConge']);
Route::get('/settings', [CompanySettingController::class, 'index']);
Route::put('/settings', [CompanySettingController::class, 'update']);
Route::get('/qr/current', [QrCodeController::class, 'current']);
Route::post('/qr/generate', [QrCodeController::class, 'generate']);
Route::post('/pointage',[PointageController::class, 'pointer']);
Route::post('/qr/validate',[QrCodeController::class, 'validateQr']);
Route::post('/location/check',[LocationController::class, 'check']);
Route::get('/pointage/hours/{userId}',[PointageController::class, 'workedHours']);
Route::post('/absences/generate',[PointageController::class, 'generateTodayAbsences']);
Route::get('/absences', [AbsenceController::class, 'index']);
Route::post('/absences/justify',[AbsenceController::class, 'justify']);
Route::put('/absences/{id}/approve',[AbsenceController::class, 'approve']);
Route::put('/absences/{id}/leave',[AbsenceController::class, 'convertToLeave']);
Route::put('/absences/{id}/missing-hours',[AbsenceController::class, 'convertToMissingHours']);
Route::get('/dashboard/admin',[DashboardController::class, 'admin']);
Route::get('/reports',[ReportController::class, 'index']);
Route::get('/pointages/history/{userId}',[PointageController::class, 'history']);
Route::get('/absences/employee/{userId}',[AbsenceController::class, 'employeeAbsences']);
Route::put('/absences/{id}/reject',[AbsenceController::class, 'reject']);
Route::get('/dashboard/employee/{id}',[DashboardController::class, 'employee']);
Route::get('/generate-absences',[PointageController::class,'generateTodayAbsences']);
