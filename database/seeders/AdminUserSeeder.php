<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) env('PORTAL_ADMIN_NAME'));
        $email = Str::lower(trim((string) env('PORTAL_ADMIN_EMAIL')));
        $password = (string) env('PORTAL_ADMIN_PASSWORD');
        $operatorId = trim((string) env('PORTAL_ADMIN_OPERATOR_ID'));

        if ($name === '' || $email === '' || $password === '') {
            if ($this->command) {
                $this->command->warn('Initial admin not seeded. Set PORTAL_ADMIN_NAME, PORTAL_ADMIN_EMAIL, and PORTAL_ADMIN_PASSWORD to provision it.');
                return;
            }

            throw new RuntimeException('Initial admin credentials are required when invoking AdminUserSeeder directly.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('PORTAL_ADMIN_EMAIL must be a valid email address.');
        }

        if ($operatorId !== '' && (mb_strlen($operatorId) > 50 || preg_match('/[\r\n]/', $operatorId))) {
            throw new InvalidArgumentException('PORTAL_ADMIN_OPERATOR_ID must be 1–50 characters with no line breaks when supplied.');
        }

        if (mb_strlen($password) < 12) {
            throw new InvalidArgumentException('PORTAL_ADMIN_PASSWORD must be at least 12 characters.');
        }

        if (User::where('email', $email)->exists()) {
            throw new RuntimeException('An account already uses PORTAL_ADMIN_EMAIL. The seeder will not change an existing account.');
        }

        if ($operatorId !== '' && User::where('operator_id', $operatorId)->exists()) {
            throw new RuntimeException('PORTAL_ADMIN_OPERATOR_ID is already assigned to another account. Choose a unique operator ID.');
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'operator_id' => $operatorId !== '' ? $operatorId : null,
            'is_admin' => true,
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $user->assignRole('super_admin');

        $operatorNote = $operatorId === '' ? ' Financial actions requiring a gateway operator ID will remain unavailable until one is assigned.' : '';
        $this->command?->info("Initial super admin created for {$email}.".$operatorNote);
    }
}
