<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * ВНИМАНИЕ: поля admin и active сознательно не включены —
     * их нельзя задать через массовое заполнение из запроса.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'nickname',
        'firstname',
        'lastname',
        'avatar',
        'telephone',
        'description',
        'location',
        'birtday',
        'password',
        'gender',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verified_at',
        'deleted_at',
        'updated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'birtday' => 'datetime',
        'active' => 'boolean',
        'admin' => 'boolean',
    ];

    /**
     * Посты пользователя.
     */
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Является ли пользователь администратором.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->admin;
    }
}
