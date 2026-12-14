<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        $raw = (string) (config('jqfood.promote_admin_emails') ?: env('PROMOTE_ADMIN_EMAILS', ''));
        $emails = collect(preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->filter(fn ($email) => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            return;
        }

        $adminRoleId = DB::table('roles')->where('role_name', 'Admin')->value('role_id');
        $ownerRoleId = DB::table('roles')->where('role_name', 'Owner')->value('role_id');

        if (! $adminRoleId) {
            return;
        }

        foreach ($emails as $email) {
            $user = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $user) {
                continue;
            }

            if ($ownerRoleId && (int) $user->role_id === (int) $ownerRoleId) {
                continue;
            }

            DB::table('users')
                ->where('user_id', $user->user_id)
                ->update([
                    'role_id' => $adminRoleId,
                    'status' => 'Active',
                ]);
        }
    }

    public function down(): void
    {
        // Role promotions are intentional data updates and are not auto-reverted.
    }
};
