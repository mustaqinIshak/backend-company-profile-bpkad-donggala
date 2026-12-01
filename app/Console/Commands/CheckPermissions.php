<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Admin;

class CheckPermissions extends Command
{
    protected $signature = 'check:permissions {email}';
    protected $description = 'Check permissions for a user';

    public function handle()
    {
        $email = $this->argument('email');
        $user = Admin::where('email', $email)->first();

        if (!$user) {
            $this->error("User '{$email}' not found");
            return 1;
        }

        $this->info("\n=================================================");
        $this->info("User: {$user->name} (ID: {$user->id})");
        $this->info("Email: {$user->email}");
        $this->info("=================================================\n");

        $roles = $user->roles->pluck('name')->toArray();
        $this->info("ROLES (" . count($roles) . "):");
        foreach ($roles as $role) {
            $this->line("  - {$role}");
        }

        $permissions = $user->getPermissions()->toArray();
        $this->info("\nPERMISSIONS (" . count($permissions) . "):");
        foreach ($permissions as $perm) {
            $this->line("  - {$perm}");
        }

        $this->info("\n=================================================");

        return 0;
    }
}
