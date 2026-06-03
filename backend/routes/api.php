<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlatformController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', fn () => response()->json(['message' => 'Password reset email placeholder queued.']));
    Route::post('/auth/reset-password', fn () => response()->json(['message' => 'Password reset placeholder accepted.']));
    Route::post('/auth/verify-email', fn () => response()->json(['message' => 'Email verification placeholder accepted.']));

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/dashboard', [PlatformController::class, 'dashboard']);

        Route::post('/companies', [PlatformController::class, 'createCompany']);
        Route::get('/companies/{company}', [PlatformController::class, 'showCompany']);
        Route::post('/companies/{company}/verification', [PlatformController::class, 'uploadEvidence']);
        Route::post('/admin/companies/{company}/approve', [PlatformController::class, 'approveCompany']);
        Route::post('/admin/companies/{company}/reject', [PlatformController::class, 'rejectCompany']);
        Route::post('/admin/companies/{company}/suspend', [PlatformController::class, 'suspendCompany']);
        Route::post('/companies/{company}/invites', [PlatformController::class, 'inviteCompanyUser']);
        Route::get('/companies/{company}/activity', [PlatformController::class, 'auditLogs']);

        Route::post('/employees', [PlatformController::class, 'createEmployee']);
        Route::get('/employees/me', [PlatformController::class, 'myEmployeeProfile']);
        Route::patch('/employees/me', [PlatformController::class, 'updateMyEmployeeProfile']);
        Route::post('/employees/me/identity', [PlatformController::class, 'verifyIdentity']);
        Route::get('/employees/me/records', [PlatformController::class, 'myRecords']);
        Route::get('/employees/me/access-history', [PlatformController::class, 'myAccessHistory']);

        Route::post('/employment-records', [PlatformController::class, 'createEmploymentRecord']);
        Route::patch('/employment-records/{record}', [PlatformController::class, 'updateEmploymentRecord']);
        Route::post('/employment-records/{record}/submit', [PlatformController::class, 'submitEmploymentRecord']);
        Route::post('/employment-records/{record}/approve', [PlatformController::class, 'approveEmploymentRecord']);
        Route::post('/employment-records/{record}/archive', [PlatformController::class, 'archiveEmploymentRecord']);
        Route::post('/employment-records/{record}/disputes', [PlatformController::class, 'disputeEmploymentRecord']);

        Route::post('/disciplinary-records', [PlatformController::class, 'createDisciplinaryRecord']);
        Route::patch('/disciplinary-records/{record}', [PlatformController::class, 'updateDisciplinaryRecord']);
        Route::post('/disciplinary-records/{record}/submit', [PlatformController::class, 'submitDisciplinaryRecord']);
        Route::post('/disciplinary-records/{record}/approve', [PlatformController::class, 'approveDisciplinaryRecord']);
        Route::post('/disciplinary-records/{record}/disputes', [PlatformController::class, 'disputeDisciplinaryRecord']);
        Route::post('/disciplinary-records/{record}/resolve', [PlatformController::class, 'approveDisciplinaryRecord']);

        Route::post('/evidence-files', [PlatformController::class, 'uploadEvidence']);

        Route::post('/verification-requests', [PlatformController::class, 'createVerificationRequest']);
        Route::get('/verification-requests', fn () => response()->json(\App\Models\VerificationRequest::latest()->paginate()));
        Route::post('/verification-requests/{verificationRequest}/send-consent', [PlatformController::class, 'sendConsent']);
        Route::post('/consent-requests/{consentRequest}/approve', [PlatformController::class, 'approveConsent']);
        Route::post('/consent-requests/{consentRequest}/reject', [PlatformController::class, 'rejectConsent']);
        Route::post('/consents/{consent}/revoke', [PlatformController::class, 'revokeConsent']);
        Route::post('/verification-requests/{verificationRequest}/reports', [PlatformController::class, 'generateReport']);
        Route::get('/reports/{report}', [PlatformController::class, 'showReport']);
        Route::get('/reports/{report}/download', [PlatformController::class, 'downloadReport']);

        Route::post('/disputes', [PlatformController::class, 'createDispute']);
        Route::get('/disputes', [PlatformController::class, 'listDisputes']);
        Route::post('/disputes/{dispute}/messages', [PlatformController::class, 'addDisputeMessage']);
        Route::post('/disputes/{dispute}/assign', fn () => response()->json(['message' => 'Reviewer assignment placeholder accepted.']));
        Route::post('/disputes/{dispute}/resolve', [PlatformController::class, 'resolveDispute']);

        Route::get('/audit-logs', [PlatformController::class, 'auditLogs']);
        Route::get('/audit-logs/export', [PlatformController::class, 'auditLogs']);
    });
});
