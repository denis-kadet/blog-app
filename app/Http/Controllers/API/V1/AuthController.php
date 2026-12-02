<?php

namespace App\Http\Controllers\API\V1;

use Exception;
use App\Models\User;
use App\Services\UserService;
use App\Jobs\Email\SendEmailJob;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\LoginResource;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\API\V1\LoginUserRequest;
use App\Http\Requests\API\V1\StoreUserRequest;

class AuthController extends Controller
{
    /**
     * Регистрация.
     */
    public function sign_up(StoreUserRequest $request, UserService $userService)
    {
        try {
            $user = $userService->storeUser($request);
            $token = $user->createToken('apiToken')->plainTextToken;

            SendEmailJob::dispatch($user);

            return response()->json([
                'status' => 201,
                'created' => 'success',
                'data' => new LoginResource($user),
                'token' => $token,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }
    }

    /**
     * Авторизация.
     *
     * Вход по логину/паролю возвращает персональный API-токен (Bearer).
     * Если запрос пришёл из SPA с cookie-сессией (Sanctum stateful), сессия
     * дополнительно обновляется.
     */
    public function login(LoginUserRequest $request)
    {
        try {
            $data = $request->validated();

            if (!Auth::attempt($data)) {
                return response()->json(['status' => 403, 'success' => 'false', 'errors' => 'Неверный email или пароль'], 403);
            }

            // Генерируем новую сессию, чтобы предотвратить фиксацию сессии.
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            /** @var User $user */
            $user = Auth::user();
            $token = $user->createToken('apiToken')->plainTextToken;

            $res = [
                'user' => new LoginResource($user),
                'token' => $token,
            ];

            return response()->json(['status' => 201, 'success' => 'true', 'data' => $res], 201);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'success' => 'false', 'errors' => $e->getMessage()], 422);
        }
    }

    /**
     * Выход: отзываем все токены пользователя.
     */
    public function logout()
    {
        try {
            auth()->user()->tokens()->delete();

            return response()->json(['status' => 205, 'success' => 'true', 'message' => 'Токен отозван'], 205);
        } catch (Exception $e) {
            return response()->json(['status' => 404, 'errors' => $e->getMessage()], 404);
        }
    }
}
