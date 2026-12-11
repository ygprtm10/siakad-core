<?php

use App\Http\Controllers\Api\V1\RegionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('regions', [RegionController::class, 'index'])
        ->name('regions.index');
});
