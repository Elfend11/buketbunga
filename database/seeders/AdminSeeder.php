<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates the configured bootstrap admin once and never resets an existing password.
     */
    public function run(): void
    {
        $email = env('ADMIN_DEFAULT_EMAIL');
        $password = env('ADMIN_DEFAULT_PASSWORD');

        if (!is_string($email) || trim($email) === '') {
            if (Admin::query()->exists()) {
                $this->command?->warn(
                    'Admin bootstrap credentials are empty; existing admin accounts were left unchanged.'
                );

                return;
            }

            throw new \RuntimeException(
                'Admin seeding requires ADMIN_DEFAULT_EMAIL and ADMIN_DEFAULT_PASSWORD environment variables.'
            );
        }

        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('ADMIN_DEFAULT_EMAIL must contain a valid email address.');
        }

        if (Admin::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->command?->info('Admin account already exists; it was not modified.');

            return;
        }

        if (!is_string($password) || mb_strlen($password) < 12) {
            throw new \RuntimeException('ADMIN_DEFAULT_PASSWORD must contain at least 12 characters.');
        }

        $name = trim((string) env('BLOOME_OWNER_NAME', ''));
        if ($name === '') {
            $name = 'Owner BLOOMÉ';
        }
        if (mb_strlen($name) > 100) {
            throw new \RuntimeException('BLOOME_OWNER_NAME must not exceed 100 characters.');
        }

        Admin::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    }
}
