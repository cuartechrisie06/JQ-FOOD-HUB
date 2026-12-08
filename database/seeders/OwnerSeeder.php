<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class OwnerSeeder extends Seeder
{
    private const BLOCKED_PASSWORDS = [
        'password',
        'password123',
        'admin',
        'admin123',
        'owner123',
        '12345678',
        '123456789012',
        'qwerty123456',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ownerRole = Role::where('role_name', 'Owner')->firstOrFail();

        // Never overwrite an existing Owner's credentials during routine seeding.
        // Use `php artisan owner:rotate` to intentionally rotate Owner credentials.
        if (User::where('role_id', $ownerRole->role_id)->exists()) {
            return;
        }

        $email = trim((string) (config('jqfood.owner_email') ?: env('OWNER_EMAIL') ?: env('JQ_OWNER_EMAIL')));
        $name = trim((string) (config('jqfood.owner_name') ?: env('OWNER_NAME') ?: env('JQ_OWNER_NAME') ?: 'JQ Food Hub Owner'));
        $password = (string) (config('jqfood.owner_password') ?: env('OWNER_PASSWORD') ?: env('JQ_OWNER_PASSWORD'));
        $phone = trim((string) (config('jqfood.owner_phone') ?: env('OWNER_PHONE') ?: env('JQ_OWNER_PHONE') ?: ''));
        $address = trim((string) (config('jqfood.owner_address') ?: env('OWNER_ADDRESS') ?: env('JQ_OWNER_ADDRESS') ?: 'Villa Patricia Subd., Mankilam, Tagum City'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid OWNER_EMAIL must be configured in .env before seeding.');
        }

        if ($password === '') {
            throw new RuntimeException('OWNER_PASSWORD must be configured in .env before seeding.');
        }

        if (mb_strlen($password) < 12 || in_array(strtolower($password), self::BLOCKED_PASSWORDS, true)) {
            throw new RuntimeException('OWNER_PASSWORD must be at least 12 characters and cannot use a default/weak password.');
        }

        $user = User::create([
            'role_id' => $ownerRole->role_id,
            'full_name' => $name,
            'email' => strtolower($email),
            'phone' => $phone,
            'password_hash' => Hash::make($password),
            'address' => $address,
            'customer_type' => 'Individual',
            'business_name' => null,
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $user->setRememberToken(Str::random(60));
        $user->save();
    }
}
