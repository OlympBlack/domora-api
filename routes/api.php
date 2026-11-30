<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CertificationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\RejectionReasonController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\InterestController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SavedSearchController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\VisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/email/verify', [AuthController::class, 'verifyEmail']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/home', [SearchController::class, 'home']);
    Route::get('/cities', [SearchController::class, 'cities']);
    Route::get('/listings', [ListingController::class, 'index']);
    Route::get('/listings/{listing}', [ListingController::class, 'show']);
    Route::get('/wanted-listings', [SearchController::class, 'wantedListings']);
    Route::post('/contacts', [ContactMessageController::class, 'store'])->middleware('throttle:contact');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/me', [AuthController::class, 'updateProfile']);
        Route::post('/me/become-pro', [AuthController::class, 'becomePro']);
        Route::delete('/me', [AuthController::class, 'destroyAccount']);

        Route::get('/me/listings', [ListingController::class, 'mine']);
        Route::post('/me/listings', [ListingController::class, 'store']);
        Route::put('/me/listings/{listing}', [ListingController::class, 'update']);
        Route::delete('/me/listings/{listing}', [ListingController::class, 'destroy']);
        Route::post('/me/listings/{listing}/republish', [ListingController::class, 'republish']);
        Route::post('/me/listings/{listing}/status', [ListingController::class, 'updateStatus']);

        Route::get('/me/properties', [PropertyController::class, 'index']);
        Route::post('/me/properties', [PropertyController::class, 'store']);
        Route::put('/me/properties/{property}', [PropertyController::class, 'update']);
        Route::delete('/me/properties/{property}', [PropertyController::class, 'destroy']);
        Route::post('/me/properties/{property}/certification', [PropertyController::class, 'requestCertification']);

        Route::get('/me/contacts', [ContactMessageController::class, 'index']);
        Route::patch('/me/contacts/{contact}', [ContactMessageController::class, 'update']);

        Route::get('/me/favorites', [FavoriteController::class, 'index']);
        Route::post('/me/favorites/{listing}', [FavoriteController::class, 'store']);
        Route::delete('/me/favorites/{listing}', [FavoriteController::class, 'destroy']);

        Route::get('/me/saved-searches', [SavedSearchController::class, 'index']);
        Route::post('/me/saved-searches', [SavedSearchController::class, 'store']);
        Route::delete('/me/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy']);

        Route::get('/me/interests', [InterestController::class, 'index']);
        Route::post('/listings/{listing}/interests/initiate-payment', [InterestController::class, 'initiatePayment']);
        Route::post('/listings/{listing}/interests/confirm-payment', [InterestController::class, 'confirmPayment']);
        Route::post('/listings/{listing}/interests', [InterestController::class, 'store']);
        Route::delete('/me/interests/{interest}', [InterestController::class, 'destroy']);

        Route::get('/me/visits', [VisitController::class, 'index']);
        Route::post('/listings/{listing}/visits', [VisitController::class, 'store']);
        Route::patch('/me/visits/{visit}', [VisitController::class, 'update']);

        Route::get('/me/notifications', [NotificationController::class, 'index']);
        Route::patch('/me/notifications/{notification}', [NotificationController::class, 'update']);

        Route::get('/me/recommendations', [RecommendationController::class, 'index']);
        Route::post('/recommendations', [RecommendationController::class, 'store']);

        Route::post('/wanted-listings', [SearchController::class, 'storeWantedListing']);

        Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:interactions');
    });

    Route::middleware(['auth:sanctum', 'role:moderator,functional_admin,technical_admin,super_admin'])
        ->prefix('admin')
        ->group(function (): void {
            Route::get('/overview', [DashboardController::class, 'overview']);

            Route::get('/listings', [ModerationController::class, 'listings']);
            Route::post('/listings/for-third-party', [ModerationController::class, 'storeForThirdParty']);
            Route::get('/listings/{listing}', [ModerationController::class, 'showListing']);
            Route::post('/listings/{listing}/moderate', [ModerationController::class, 'moderate']);
            Route::post('/listings/{listing}/disable', [ModerationController::class, 'disable']);

            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::get('/users/{user}', [UserController::class, 'show']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
            Route::post('/users/{user}/professional-status', [UserController::class, 'updateProfessionalStatus']);

            Route::get('/rejection-reasons', [RejectionReasonController::class, 'index']);
            Route::post('/rejection-reasons', [RejectionReasonController::class, 'store']);
            Route::put('/rejection-reasons/{rejectionReason}', [RejectionReasonController::class, 'update']);
            Route::delete('/rejection-reasons/{rejectionReason}', [RejectionReasonController::class, 'destroy']);

            Route::get('/contacts', [ContactMessageController::class, 'adminIndex']);
            Route::get('/reports', [ReportController::class, 'adminIndex']);
            Route::patch('/reports/{report}', [ReportController::class, 'update']);

            Route::get('/certifications', [CertificationController::class, 'index']);
            Route::patch('/certifications/{certification}', [CertificationController::class, 'update']);

            Route::get('/interests', [InterestController::class, 'adminIndex']);
            Route::patch('/interests/{interest}', [InterestController::class, 'update']);
            Route::get('/visits', [VisitController::class, 'adminIndex']);

            Route::get('/recommendations', [RecommendationController::class, 'index']);
            Route::patch('/recommendations/{recommendation}', [RecommendationController::class, 'update']);

            Route::get('/wanted-listings', [SearchController::class, 'adminWantedListings']);
            Route::patch('/wanted-listings/{wantedListing}', [SearchController::class, 'updateWantedListing']);

            Route::get('/audit-logs', [AuditController::class, 'index']);
            Route::get('/settings', [SettingController::class, 'index']);
            Route::put('/settings', [SettingController::class, 'update']);
            Route::get('/exports/listings', [ExportController::class, 'listings']);
        });
});
