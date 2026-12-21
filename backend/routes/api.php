<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Catalog\BrowseLocationsController;
use App\Http\Controllers\Api\Catalog\ViewLocationController;
use App\Http\Controllers\Api\Devices\RegisterDeviceController;
use App\Http\Controllers\Api\Devices\UnregisterDeviceController;
use App\Http\Controllers\Api\Queue\TakeTicketController;
use App\Http\Controllers\Api\Queue\CancelTicketController;
use App\Http\Controllers\Api\Queue\ListMyTicketsController;
use App\Http\Controllers\Api\Queue\RateTicketController;
use App\Http\Controllers\Api\Queue\ShowTicketController;
use App\Http\Controllers\Api\Queue\ShowQueueController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\Me\ShowProfileController;
use App\Http\Controllers\Api\Me\UpdatePasswordController;
use App\Http\Controllers\Api\Me\UpdateProfileController;
use App\Http\Controllers\Api\Owner\Counters\CreateCounterController;
use App\Http\Controllers\Api\Owner\Counters\DeleteCounterController;
use App\Http\Controllers\Api\Owner\Counters\ListCountersController;
use App\Http\Controllers\Api\Owner\Counters\UpdateCounterController;
use App\Http\Controllers\Api\Owner\Locations\CreateLocationController;
use App\Http\Controllers\Api\Owner\Locations\DeleteLocationController;
use App\Http\Controllers\Api\Owner\Locations\ListLocationsController;
use App\Http\Controllers\Api\Owner\Locations\PauseLocationController;
use App\Http\Controllers\Api\Owner\Locations\ResumeLocationController;
use App\Http\Controllers\Api\Owner\Locations\ShowLocationController;
use App\Http\Controllers\Api\Owner\Locations\UpdateLocationController;
use App\Http\Controllers\Api\Owner\Locations\UpdateLocationHoursController;
use App\Http\Controllers\Api\Owner\Services\CreateServiceController;
use App\Http\Controllers\Api\Owner\Services\DeleteServiceController;
use App\Http\Controllers\Api\Owner\Services\ListServicesController;
use App\Http\Controllers\Api\Owner\Services\UpdateServiceController;
use App\Http\Controllers\Api\Owner\Staff\AddStaffController;
use App\Http\Controllers\Api\Owner\Staff\ListStaffController;
use App\Http\Controllers\Api\Owner\Staff\RemoveStaffController;
use App\Http\Controllers\Api\Owner\Reports\ShowLocationReportController;
use App\Http\Controllers\Api\Staff\CloseCounterController;
use App\Http\Controllers\Api\Staff\ListMyLocationsController;
use App\Http\Controllers\Api\Staff\OpenCounterController;
use App\Http\Controllers\Api\Staff\PauseCounterController;
use App\Http\Controllers\Api\Staff\ResumeCounterController;
use App\Http\Controllers\Api\Staff\CallNextController;
use App\Http\Controllers\Api\Staff\ChangeReservationStatusController;
use App\Http\Controllers\Api\Staff\CreateReservationController;
use App\Http\Controllers\Api\Staff\ListReservationsController;
use App\Http\Controllers\Api\Staff\FinishTicketController;
use App\Http\Controllers\Api\Staff\IssueWalkInTicketController;
use App\Http\Controllers\Api\Staff\MarkPriorityController;
use App\Http\Controllers\Api\Staff\MarkNoShowController;
use App\Http\Controllers\Api\Staff\RecallTicketController;
use App\Http\Controllers\Api\Staff\ShowDeskController;
use App\Http\Controllers\Api\Staff\StartServingController;
use App\Http\Controllers\Api\Staff\ListWaitingTicketsController;
use Illuminate\Support\Facades\Route;


Route::get('/health', HealthController::class);

Route::prefix('auth')->group(function () {
    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class)->middleware('throttle:login');
});

Route::get('/locations', BrowseLocationsController::class);
Route::get('/locations/{location:slug}', ViewLocationController::class);
Route::get('/locations/{location:slug}/queue', ShowQueueController::class);

Route::post('/locations/{location:slug}/tickets', TakeTicketController::class)->middleware('throttle:20,1');
Route::get('/tickets/{ticket:public_token}', ShowTicketController::class);
Route::post('/tickets/{ticket:public_token}/cancel', CancelTicketController::class)->middleware('throttle:20,1');
Route::post('/tickets/{ticket:public_token}/rating', RateTicketController::class)->middleware('throttle:20,1');

Route::post('/devices', RegisterDeviceController::class)->middleware('throttle:20,1');
Route::delete('/devices', UnregisterDeviceController::class)->middleware('throttle:20,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', LogoutController::class);

    Route::get('/me', ShowProfileController::class);
    Route::put('/me', UpdateProfileController::class);
    Route::put('/me/password', UpdatePasswordController::class);

    Route::get('/me/tickets', ListMyTicketsController::class);

    Route::prefix('owner')->middleware('role:owner')->group(function () {
        Route::get('/locations', ListLocationsController::class);
        Route::post('/locations', CreateLocationController::class);
        Route::get('/locations/{location}', ShowLocationController::class);
        Route::put('/locations/{location}', UpdateLocationController::class);
        Route::delete('/locations/{location}', DeleteLocationController::class);
        Route::put('/locations/{location}/hours', UpdateLocationHoursController::class);
        Route::post('/locations/{location}/pause', PauseLocationController::class);
        Route::post('/locations/{location}/resume', ResumeLocationController::class);
        Route::get('/locations/{location}/report', ShowLocationReportController::class);

        Route::get('/locations/{location}/services', ListServicesController::class);
        Route::post('/locations/{location}/services', CreateServiceController::class);
        Route::put('/services/{service}', UpdateServiceController::class);
        Route::delete('/services/{service}', DeleteServiceController::class);

        Route::get('/locations/{location}/counters', ListCountersController::class);
        Route::post('/locations/{location}/counters', CreateCounterController::class);
        Route::put('/counters/{counter}', UpdateCounterController::class);
        Route::delete('/counters/{counter}', DeleteCounterController::class);

        Route::get('/locations/{location}/staff', ListStaffController::class);
        Route::post('/locations/{location}/staff', AddStaffController::class);
        Route::delete('/locations/{location}/staff/{user}', RemoveStaffController::class);
    });

    Route::prefix('staff')->middleware('role:staff')->group(function () {
        Route::get('/locations', ListMyLocationsController::class);
        Route::post('/counters/{counter}/open', OpenCounterController::class);
        Route::post('/counters/{counter}/pause', PauseCounterController::class);
        Route::post('/counters/{counter}/resume', ResumeCounterController::class);
        Route::post('/counters/{counter}/close', CloseCounterController::class);
        Route::get('/counters/{counter}/desk', ShowDeskController::class);
        Route::post('/counters/{counter}/call-next', CallNextController::class);
        Route::post('/tickets/{ticket}/recall', RecallTicketController::class);
        Route::post('/tickets/{ticket}/start', StartServingController::class);
        Route::post('/tickets/{ticket}/finish', FinishTicketController::class);
        Route::post('/tickets/{ticket}/no-show', MarkNoShowController::class);
        Route::post('/locations/{location}/tickets', IssueWalkInTicketController::class);
        Route::post('/tickets/{ticket}/priority', MarkPriorityController::class);
        Route::get('/locations/{location}/waiting', ListWaitingTicketsController::class);
        Route::get('/locations/{location}/reservations', ListReservationsController::class);
        Route::post('/locations/{location}/reservations', CreateReservationController::class);
        Route::post('/reservations/{reservation}/{action}', ChangeReservationStatusController::class)
            ->whereIn('action', ['check-in', 'complete', 'cancel', 'no-show']);
    });
});