<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RotateOwnerCredentials extends Command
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

    protected $signature = 'owner:rotate
        {--email= : New Owner email address (defaults to OWNER_EMAIL from config/.env)}
        {--password= : New Owner password (defaults to OWNER_PASSWORD from config/.env)}
        {--name= : Optional Owner full name}
        {--logout-all : Terminate all active sessions in the database and rotate all staff remember tokens}';

    protected $description = 'Rotate the Owner account email/password and revoke active sessions.';

    public function handle(): int
    {
        $ownerRole = Role::where('role_name', 'Owner')->first();
        if (! $ownerRole) {
            $this->error('Owner role does not exist. Run migrations and RoleSeeder first.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) ($this->option('email') ?: config('jqfood.owner_email') ?: env('OWNER_EMAIL') ?: env('JQ_OWNER_EMAIL'))));
        $password = (string) ($this->option('password') ?: config('jqfood.owner_password') ?: env('OWNER_PASSWORD') ?: env('JQ_OWNER_PASSWORD'));
        $name = trim((string) ($this->option('name') ?: config('jqfood.owner_name') ?: env('OWNER_NAME') ?: env('JQ_OWNER_NAME') ?: 'JQ Food Hub Owner'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email is required via --email or OWNER_EMAIL.');

            return self::FAILURE;
        }

        if ($password === '' || mb_strlen($password) < 12 || in_array(strtolower($password), self::BLOCKED_PASSWORDS, true)) {
            $this->error('Password must be at least 12 characters and cannot use a weak/default value.');

            return self::FAILURE;
        }

        $owner = User::where('role_id', $ownerRole->role_id)->orderBy('user_id')->first();

        $conflict = User::where('email', $email)
            ->when($owner, fn ($q) => $q->where('user_id', '!=', $owner->user_id))
            ->exists();

        if ($conflict) {
            $this->error("Another account already uses the email {$email}.");

            return self::FAILURE;
        }

        DB::transaction(function () use (&$owner, $ownerRole, $email, $password, $name): void {
            if ($owner) {
                $owner->email = $email;
                $owner->password_hash = Hash::make($password);
                $owner->status = 'Active';
                if ($this->option('name')) {
                    $owner->full_name = $name;
                }
                $owner->setRememberToken(Str::random(60));
                $owner->save();
            } else {
                $owner = User::create([
                    'role_id' => $ownerRole->role_id,
                    'full_name' => $name,
                    'email' => $email,
                    'phone' => (string) (config('jqfood.owner_phone') ?: ''),
                    'password_hash' => Hash::make($password),
                    'address' => (string) (config('jqfood.owner_address') ?: 'Villa Patricia Subd., Mankilam, Tagum City'),
                    'customer_type' => 'Individual',
                    'business_name' => null,
                    'status' => 'Active',
                    'created_at' => now(),
                ]);
                $owner->setRememberToken(Str::random(60));
                $owner->save();
            }

            if ($this->option('logout-all')) {
                $staffRoleIds = Role::whereIn('role_name', ['Admin', 'Owner'])->pluck('role_id');
                User::whereIn('role_id', $staffRoleIds)->each(function (User $staffUser): void {
                    $staffUser->setRememberToken(Str::random(60));
                    $staffUser->save();
                });

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->delete();
                }
            } elseif (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $owner->user_id)->delete();
            }
        });

        $this->info("Owner credentials updated for {$owner->email} (user_id: {$owner->user_id}).");
        $this->info($this->option('logout-all')
            ? 'All active database sessions and Admin/Owner remember tokens were revoked.'
            : 'Active sessions and remember token for the Owner account were revoked.');

        return self::SUCCESS;
    }
}
