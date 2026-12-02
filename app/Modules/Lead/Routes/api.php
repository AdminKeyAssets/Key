<?php

use App\Modules\Lead\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your module. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/leads', [LeadController::class, 'storeApi'])->middleware('auth:api');

Route::get('/statistics', [LeadController::class, 'statistics'])->middleware('auth:api');

