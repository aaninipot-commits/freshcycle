<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetAdmin extends Command
{
    protected $signature = 'freshcycle:reset-admin {password=Admin@123}';

    protected $description = 'Create or repair the admin account (admin@freshcycle.com)';

    public function handle(): int
    {
        $password = (string) $this->argument('password');

        $user = User::updateOrCreate(
            ['email' => 'admin@freshcycle.com'],
            [
                'name' => 'System Administrator', 'password' => $password, 'role' => 'admin', 'status' => 'active',
                'status_reason' => null, 'must_change_password' => false, 'contact_number' => '09123456789',
            ]
        );
        $user->refresh();

        $this->info('Admin account is ready.');
        $this->line('Email    : '.$user->email);
        $this->line('Password : '.$password);
        $this->line('Role     : '.$user->role);
        $this->line('Status   : '.$user->status);
        $this->line('Password check: '.(Hash::check($password, $user->password) ? 'OK' : 'FAILED'));

        return self::SUCCESS;
    }
}
