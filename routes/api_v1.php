<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\UpdateAvatar;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\UserController;
use App\Http\Controllers\API\V1\ContactController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//регистрация
Route::post('signup', [AuthController::class, 'sign_up'])->name('signup');
//авторизация
Route::post('login', [AuthController::class, 'login'])->name('login');

//форма обратной связи
Route::post('contacts', ContactController::class)->name('contacts');

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('users', UserController::class);

    //аватарка текущего пользователя
    Route::post('users/avatar', UpdateAvatar::class)->name('users.updateavatar');

    //выйти
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
});

Route::fallback(function () {
    return response()->json([
        'message' => 'Нет такой страницы. If error persists, contact info@website.com',
    ], 404);
});
