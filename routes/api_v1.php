<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\UpdateAvatar;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\PostController;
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

/*
| Блог: чтение доступно всем, черновики дополнительно проверяет PostPolicy.
*/
Route::get('posts', [PostController::class, 'index'])->name('posts.index');
Route::get('tags', [PostController::class, 'tags'])->name('tags.index');
// Статья по слагу: posts/{post:slug}
Route::get('posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('users', UserController::class);

    //аватарка текущего пользователя
    Route::post('users/avatar', UpdateAvatar::class)->name('users.updateavatar');

    //выйти
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    /*
    | Блог: изменение статей. Автор или администратор — проверяет PostPolicy.
    */
    Route::post('posts', [PostController::class, 'store'])->name('posts.store');
    Route::match(['put', 'patch'], 'posts/{post:slug}', [PostController::class, 'update'])->name('posts.update');
    Route::post('posts/{post:slug}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::delete('posts/{post:slug}', [PostController::class, 'destroy'])->name('posts.destroy');
});

Route::fallback(function () {
    return response()->json([
        'message' => 'Нет такой страницы. If error persists, contact info@website.com',
    ], 404);
});
