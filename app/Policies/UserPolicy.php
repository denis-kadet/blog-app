<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Список пользователей доступен только администраторам.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Профиль может смотреть сам пользователь или администратор.
     */
    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    /**
     * Создание пользователей идёт через регистрацию (signup).
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Редактировать профиль может сам пользователь или администратор.
     */
    public function update(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    /**
     * Удалять пользователей может только администратор.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id;
    }
}
