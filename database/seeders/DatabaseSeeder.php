<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            UserSeeder::class,
            PostSeeder::class,
        ]);

        // Тестовый администратор для локальной разработки.
        $admin = User::factory()->create([
            'nickname' => 'admin',
            'firstname' => 'Admin',
            'lastname' => 'Adminov',
            'email' => 'admin@example.com',
            'admin' => true,
            'active' => true,
        ]);
        $admin->forceFill([
            'password' => \Illuminate\Support\Facades\Hash::make('Password1!'),
        ])->save();

        // Статьи привязываем к администратору, чтобы у демо-блога был внятный автор.
        Post::query()->update(['user_id' => $admin->id]);
    }
}
