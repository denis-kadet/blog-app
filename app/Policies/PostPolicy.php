<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Список статей доступен всем: гости видят только опубликованные.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Статью может открыть любой, если она опубликована.
     * Черновик видят только автор и администратор.
     */
    public function view(?User $user, Post $post): bool
    {
        if ($post->isPublished()) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $user->id === $post->user_id);
    }

    /**
     * Создавать статьи может любой авторизованный пользователь.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Редактировать статью может автор или администратор.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || $user->id === $post->user_id;
    }

    /**
     * Удалять статью может автор или администратор.
     */
    public function delete(User $user, Post $post): bool
    {
        return $user->isAdmin() || $user->id === $post->user_id;
    }

    /**
     * Публикация (смена статуса) — то же, что редактирование.
     */
    public function publish(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}
