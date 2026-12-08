<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        $ownerRoleId = DB::table('roles')->where('role_name', 'Owner')->value('role_id');
        if (! $ownerRoleId) {
            return;
        }

        $owner = DB::table('users')
            ->where('role_id', $ownerRoleId)
            ->orderBy('user_id')
            ->first();

        if (! $owner) {
            return;
        }

        $email = strtolower(trim((string) (config('jqfood.owner_email') ?: env('OWNER_EMAIL') ?: env('JQ_OWNER_EMAIL'))));
        $password = (string) (config('jqfood.owner_password') ?: env('OWNER_PASSWORD') ?: env('JQ_OWNER_PASSWORD'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        if ($password === '' || mb_strlen($password) < 12 || strtolower($password) === 'password') {
            return;
        }

        $emailInUse = DB::table('users')
            ->where('email', $email)
            ->where('user_id', '!=', $owner->user_id)
            ->exists();

        if ($emailInUse) {
            return;
        }

        DB::table('users')
            ->where('user_id', $owner->user_id)
            ->update([
                'email' => $email,
                'password_hash' => Hash::make($password),
                'status' => 'Active',
                'remember_token' => Str::random(60),
            ]);

        $staffRoleIds = DB::table('roles')
            ->whereIn('role_name', ['Admin', 'Owner'])
            ->pluck('role_id');

        if ($staffRoleIds->isNotEmpty()) {
            $staffUserIds = DB::table('users')
                ->whereIn('role_id', $staffRoleIds)
                ->pluck('user_id');

            foreach ($staffUserIds as $staffUserId) {
                DB::table('users')
                    ->where('user_id', $staffUserId)
                    ->update(['remember_token' => Str::random(60)]);
            }
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
    }

    public function down(): void
    {
        // Credential rotation is intentionally irreversible.
    }
};
