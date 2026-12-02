<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class UserService
{
    /**
     * Каталог для аватарок на диске "public".
     */
    public const AVATAR_DIRECTORY = 'uploads/avatar';

    /**
     * Сохраняет аватар на диск "public" и возвращает относительный путь
     * (например: uploads/avatar/abc.jpg), который хранится в БД.
     */
    public function storeAvatar(?UploadedFile $avatar): ?string
    {
        if (!$avatar instanceof UploadedFile) {
            return null;
        }

        return $avatar->store(self::AVATAR_DIRECTORY, 'public');
    }

    /**
     * Удаляет файл аватарки с диска "public".
     */
    public function deleteAvatar(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        // В старых записях хранится URL (/storage/...), приводим к пути на диске.
        $path = preg_replace('#^.*/storage/#', '', $path);

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Регистрирует пользователя.
     */
    public function storeUser($userData): User
    {
        $attributes = [
            'nickname' => $userData->nickname,
            'firstname' => $userData->firstname,
            'lastname' => $userData->lastname,

            'gender' => $userData->gender,
            'birtday' => $userData->birtday,

            'email' => $userData->email,
            'telephone' => $userData->telephone,
            'avatar' => $this->storeAvatar($userData->file('avatar')),

            'description' => $userData->description,
            'location' => $userData->location,

            'password' => Hash::make($userData->password),
        ];

        $user = User::create($attributes);

        $this->forgetUserCache($user->id);

        return $user;
    }

    /**
     * Обновляет профиль пользователя.
     *
     * @param  array<string, mixed>  $userData  только провалидированные данные
     */
    public function updateUser(array $userData, User $user): User
    {
        if (array_key_exists('password', $userData)) {
            if (empty($userData['password'])) {
                unset($userData['password']);
            } else {
                $userData['password'] = Hash::make($userData['password']);
            }
        }

        // Подтверждение пароля не является полем таблицы users.
        unset($userData['password_confirm']);

        if (isset($userData['avatar'])) {
            $this->deleteAvatar($user->avatar);
            $userData['avatar'] = $this->storeAvatar($userData['avatar']);
        }

        $user->update($userData);

        $this->forgetUserCache($user->id);

        return $user;
    }

    /**
     * Сбрасывает закешированный профиль пользователя.
     */
    public function forgetUserCache(int $userId): void
    {
        try {
            Cache::tags(['user'])->forget('user_' . $userId);
        } catch (\Throwable $e) {
            // Драйвер кеша может не поддерживать теги — не ломаем основной сценарий.
        }
    }
}
