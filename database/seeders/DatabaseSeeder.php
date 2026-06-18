<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Сидер: создаёт тестового пользователя при первом запуске.
// Команда: php artisan db:seed
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('admin123'),
        ]);
    }
}
