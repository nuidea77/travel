<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds the first admin and the starter content.
     *
     * Safe to run again on a live site: the admin is only created when that
     * email does not exist yet (an existing password is never reset), and the
     * content seeders are skipped once the database already has tours, so
     * nothing edited in the admin is overwritten or duplicated.
     */
    public function run(): void
    {
        // Set ADMIN_EMAIL / ADMIN_PASSWORD in .env for anything but local dev.
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        $admin = User::where('email', $email)->first();

        if (! $admin) {
            if (app()->environment('production') && $password === 'password') {
                throw new \RuntimeException('Refusing to seed the default admin password in production: set ADMIN_PASSWORD.');
            }

            User::create(['name' => 'Site Admin', 'email' => $email, 'password' => $password]);
            $this->command?->info("Admin account created: {$email}");
        } else {
            $this->command?->info("Admin {$email} already exists — password left unchanged.");
        }

        if (Tour::query()->exists()) {
            $this->command?->warn('The database already has content — starter content was not seeded again.');

            return;
        }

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
