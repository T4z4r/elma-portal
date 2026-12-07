<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UsersSeeder extends Seeder
{
    /**
     * Optional internal accounts. Set *_NAME, *_EMAIL, and *_PASSWORD
     * environment values for each access level to provision an account.
     */
    private const ACCOUNTS = [
        'CEO' => 'ceo_admin',
        'FINANCE' => 'finance_admin',
        'SUPER_ADMIN' => 'super_admin',
    ];

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        foreach (self::ACCOUNTS as $prefix => $role) {
            $name = trim((string) env('PORTAL_'.$prefix.'_NAME'));
            $email = Str::lower(trim((string) env('PORTAL_'.$prefix.'_EMAIL')));
            $password = (string) env('PORTAL_'.$prefix.'_PASSWORD');
            $operatorId = trim((string) env('PORTAL_'.$prefix.'_OPERATOR_ID'));

            if ($name === '' && $email === '' && $password === '') {
                continue;
            }

            if ($name === '' || $email === '' || $password === '') {
                $this->command?->warn("{$prefix} account not seeded. Set PORTAL_{$prefix}_NAME, PORTAL_{$prefix}_EMAIL, and PORTAL_{$prefix}_PASSWORD together.");
                continue;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("PORTAL_{$prefix}_EMAIL must be a valid email address.");
            }
            if (mb_strlen($password) < 12) {
                throw new InvalidArgumentException("PORTAL_{$prefix}_PASSWORD must be at least 12 characters.");
            }
            if ($operatorId !== '' && (mb_strlen($operatorId) > 50 || preg_match('/[\r\n]/', $operatorId))) {
                throw new InvalidArgumentException("PORTAL_{$prefix}_OPERATOR_ID must be 1–50 characters with no line breaks.");
            }

            $user = User::query()->where('email', $email)->first();
            if ($user) {
                $user->forceFill(['is_admin' => true, 'role' => $role])->save();
                $user->syncRoles([$role]);
                $this->command?->info("Existing internal user {$email} synchronized to {$role}; password left unchanged.");
                continue;
            }

            if ($operatorId !== '' && User::query()->where('operator_id', $operatorId)->exists()) {
                throw new InvalidArgumentException("PORTAL_{$prefix}_OPERATOR_ID is already assigned to another user.");
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'operator_id' => $operatorId !== '' ? $operatorId : null,
                'is_admin' => true,
                'role' => $role,
                'is_active' => true,
                'password_change_required' => true,
            ]);
            $user->syncRoles([$role]);

            $this->command?->info("Created {$role} user for {$email}; password change is required at first sign-in.");
        }
    }
}
