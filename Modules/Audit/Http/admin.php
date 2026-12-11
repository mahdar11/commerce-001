<?php

use Illuminate\Support\Facades\Route;
use Modules\Audit\Http\Controllers\AuditLogController;

Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:audit.view'])
    ->prefix('admin/audit')
    ->name('admin.audit.')
    ->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
    });
