<?php

use App\Http\Controllers\Clinic\AppointmentController;
use App\Http\Controllers\Clinic\BranchController;
use App\Http\Controllers\Clinic\ClinicSwitchController;
use App\Http\Controllers\Clinic\DashboardController;
use App\Http\Controllers\Clinic\DentalRecordController;
use App\Http\Controllers\Clinic\DoctorController;
use App\Http\Controllers\Clinic\InvoiceController;
use App\Http\Controllers\Clinic\PatientController;
use App\Http\Controllers\Clinic\QueueController;
use App\Http\Controllers\Clinic\ServiceController;
use App\Http\Controllers\Clinic\StaffController;
use App\Http\Controllers\ProfileController;
use App\Services\Queue\QueueService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Clinic Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'active.tenant'])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Clinic Modules
        |--------------------------------------------------------------------------
        */

        Route::prefix('clinic')
            ->name('clinic.')
            ->group(function () {

                // Multi-Clinic Switcher
                Route::post('switch', [ClinicSwitchController::class, 'switch'])
                    ->middleware('throttle:30,1')
                    ->name('switch');

                // Patients
                Route::get('patients/search', [PatientController::class, 'search'])
                    ->middleware('throttle:60,1')
                    ->name('patients.search');

                Route::resource('patients', PatientController::class);

                // Appointments
                Route::post('appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn'])
                    ->whereNumber('appointment')
                    ->middleware('throttle:30,1')
                    ->name('appointments.check-in');

                Route::resource('appointments', AppointmentController::class);

                // Doctors
                Route::resource('doctors', DoctorController::class);

                // Services
                Route::patch('services/{service}/toggle', [ServiceController::class, 'toggle'])
                    ->whereNumber('service')
                    ->middleware('throttle:60,1')
                    ->name('services.toggle');

                Route::resource('services', ServiceController::class)
                    ->except(['show']);

                // Dental Records
                Route::post('dental-records/{dentalRecord}/complete', [DentalRecordController::class, 'complete'])
                    ->whereNumber('dentalRecord')
                    ->middleware('throttle:30,1')
                    ->name('dental-records.complete');

                Route::resource('dental-records', DentalRecordController::class);

                // Billing, Invoices & Payments
                Route::controller(InvoiceController::class)
                    ->prefix('invoices')
                    ->name('invoices.')
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/create', 'create')->name('create');
                        Route::post('/', 'store')
                            ->middleware('throttle:30,1')
                            ->name('store');
                        Route::get('/{invoice}', 'show')
                            ->whereNumber('invoice')
                            ->name('show');
                        Route::post('/{invoice}/payments', 'recordPayment')
                            ->whereNumber('invoice')
                            ->middleware('throttle:30,1')
                            ->name('payments.store');
                        Route::post('/{invoice}/void', 'void')
                            ->whereNumber('invoice')
                            ->middleware('throttle:30,1')
                            ->name('void');
                    });

                // Branches
                Route::resource('branches', BranchController::class)
                    ->except(['show']);

                // Staff & Roles
                Route::controller(StaffController::class)
                    ->prefix('staff')
                    ->name('staff.')
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/create', 'create')->name('create');
                        Route::post('/', 'store')
                            ->middleware('throttle:20,1')
                            ->name('store');
                        Route::get('/{staff}/edit', 'edit')
                            ->whereNumber('staff')
                            ->name('edit');
                        Route::put('/{staff}', 'update')
                            ->whereNumber('staff')
                            ->middleware('throttle:30,1')
                            ->name('update');
                    });

                // Queue Management
                Route::controller(QueueController::class)
                    ->prefix('queues')
                    ->name('queues.')
                    ->group(function () {

                        Route::get('/', 'index')
                            ->name('index');

                        Route::post('/', 'store')
                            ->middleware('throttle:30,1')
                            ->name('store');

                        // Must stay above the "{queue}" routes.
                        Route::post('/call-next', 'callNext')
                            ->middleware('throttle:60,1')
                            ->name('call-next');

                        Route::get('/{queue}', 'show')
                            ->whereNumber('queue')
                            ->name('show');

                        // call, recall, serve, complete, skip, no_show, cancel
                        Route::post('/{queue}/{action}', 'perform')
                            ->whereNumber('queue')
                            ->whereIn('action', array_keys(QueueService::ACTIONS))
                            ->middleware('throttle:60,1')
                            ->name('action');
                    });
            });
    });

/*
|--------------------------------------------------------------------------
| Profile Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';
