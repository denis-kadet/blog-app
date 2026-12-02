<?php

namespace App\Http\Controllers\API\V1;

use Exception;
use Carbon\Carbon;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserCollection;
use App\Http\Requests\API\V1\StoreUserRequest;
use App\Http\Requests\API\V1\UpdateUserRequest;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()->paginate(20);

        return response()->json(['status' => 200, 'data' => new UserCollection($users)], 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\API\V1\StoreUserRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreUserRequest $request, UserService $userService)
    {
        // Пользователи создаются только через регистрацию (POST /api_v1/signup).
        $this->authorize('create', User::class);

        try {
            $user = $userService->storeUser($request);

            return response()->json(['status' => 201, 'success' => 'true', 'data' => new UserResource($user)], 201);
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function show(User $user)
    {
        $this->authorize('view', $user);

        try {
            $key = 'user_' . $user->id;

            $resource = Cache::tags(['user'])->remember($key, Carbon::now()->addMinutes(10), function () use ($user) {
                return (new UserResource($user))->resolve();
            });
        } catch (Exception $e) {
            return response()->json(['status' => 404, 'errors' => $e->getMessage()], 404);
        }

        return response()->json(['status' => 200, 'data' => $resource], 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\API\V1\UpdateUserRequest  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateUserRequest $request, User $user, UserService $userService)
    {
        $this->authorize('update', $user);

        try {
            $result = $userService->updateUser($request->validated(), $user);

            return response()->json(['status' => 200, 'update' => 'success', 'data' => new UserResource($result)], 200);
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        $user->deleteOrFail();

        return response(null, Response::HTTP_NO_CONTENT);
    }
}
