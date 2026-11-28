<?php

use App\Http\Controllers\FrontendApi\LabMapController;
use App\Http\Controllers\FrontendApi\StaffNotificationController;
use Illuminate\Support\Facades\Route;

// Mapeamento de Labs (1-3) <-> Equipes por Site: somente Admin altera ou move equipes.
Route::prefix('api/frontend')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/labs', [LabMapController::class, 'index']);
    Route::put('/labs/{lab}', [LabMapController::class, 'updateLab'])->whereNumber('lab');
    Route::post('/labs/assignments', [LabMapController::class, 'assign']);
    Route::delete('/labs/assignments/{user}', [LabMapController::class, 'unassign'])->whereNumber('user');
});

// Notificações de balões e conclusão direta pelo Staff responsável pelo Lab (ou Admin).
Route::prefix('api/frontend')->middleware(['auth', 'role:staff,admin'])->group(function () {
    Route::get('/staff/notifications', [StaffNotificationController::class, 'index']);
    Route::post('/staff/tasks/{task}/complete', [StaffNotificationController::class, 'complete'])->whereNumber('task');
});
