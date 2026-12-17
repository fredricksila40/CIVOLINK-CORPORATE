<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Administration accounts for the local content-management area.
 *
 * The administrator password comes from the environment so it can be
 * rotated without code changes; the documented local fallback exists only
 * for first-run convenience and is called out in the implementation report.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_INITIAL_PASSWORD', 'ChangeMe-Local-2026!');

        User::query()->firstOrCreate(
            ['email' => 'admin@civolink.co.ke'],
            [
                'name' => 'CIVOLINK Administrator',
                'password' => $password,
                'role' => User::ROLE_ADMINISTRATOR,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'editor@civolink.co.ke'],
            [
                'name' => 'CIVOLINK Editor',
                'password' => $password,
                'role' => User::ROLE_EDITOR,
            ]
        );
    }
}
