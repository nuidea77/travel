<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Set ADMIN_EMAIL / ADMIN_PASSWORD in .env for anything but local dev.
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD', 'password');

        if (app()->environment('production') && $password === 'password') {
            throw new \RuntimeException('Refusing to seed the default admin password in production: set ADMIN_PASSWORD.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Site Admin',
                'password' => $password,
            ]
        );

        $this->call([
            TaxonomySeeder::class,
            SettingSeeder::class,
            TourSeeder::class,
            PostSeeder::class,
            TestimonialSeeder::class,
            PageSeeder::class,
        ]);
    }
}
