<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdminUsers extends Command
{
    protected $signature = 'admins:promote
        {--email=* : Email address(es) to promote to Admin (defaults to PROMOTE_ADMIN_EMAILS)}';

    protected $description = 'Promote existing customer accounts to the Admin role without altering Owner accounts.';

    public function handle(): int
    {
        $adminRole = Role::where('role_name', 'Admin')->first();
        $ownerRole = Role::where('role_name', 'Owner')->first();

        if (! $adminRole) {
            $this->error('Admin role does not exist. Run migrations and RoleSeeder first.');

            return self::FAILURE;
        }

        $emails = collect((array) $this->option('email'));
        if ($emails->isEmpty()) {
            $raw = (string) (config('jqfood.promote_admin_emails') ?: env('PROMOTE_ADMIN_EMAILS', ''));
            $emails = collect(preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        }

        $emails = $emails
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->filter(fn ($email) => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            $this->info('No valid email addresses provided to promote.');

            return self::SUCCESS;
        }

        $promoted = 0;

        foreach ($emails as $email) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if (! $user) {
                $this->warn("No user found for {$email}; skipped.");
                continue;
            }

            if ($ownerRole && (int) $user->role_id === (int) $ownerRole->role_id) {
                $this->warn("Skipping Owner account {$email}.");
                continue;
            }

            $user->role_id = $adminRole->role_id;
            $user->status = 'Active';
            $user->save();

            $promoted++;
            $this->info("Promoted {$user->full_name} ({$user->email}) to Admin.");
        }

        $this->info("Done. Promoted {$promoted} account(s) to Admin.");

        return self::SUCCESS;
    }
}
