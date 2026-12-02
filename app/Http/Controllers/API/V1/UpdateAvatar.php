<?php

namespace App\Http\Controllers\API\V1;

use App\Models\User;
use App\Services\UserService;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Requests\API\V1\UpdateAvatarRequest;

class UpdateAvatar extends Controller
{
    /**
     * Обновление аватарки текущего пользователя.
     */
    public function __invoke(UpdateAvatarRequest $request, UserService $userService)
    {
        /** @var User $user */
        $user = $request->user();

        $result = $userService->updateUser(['avatar' => $request->file('avatar')], $user);

        return response()->json(['status' => 200, 'update' => 'success', 'data' => new UserResource($result)], 200);
    }
}
