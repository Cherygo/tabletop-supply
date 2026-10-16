<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateDemoAdmin extends Command
{
    protected $signature = 'demo:admin';

    protected $description = 'Create the local demo administrator (admin / admin)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('The default demo administrator may only be created locally or in testing.');

            return self::FAILURE;
        }
        if ($existing = User::where('username', 'admin')->first()) {
            if (! $existing->is_admin) {
                $this->error('The admin username already belongs to a non-administrator. No account was changed.');

                return self::FAILURE;
            }
            $this->info('The admin account already exists. Its credentials were preserved.');

            return self::SUCCESS;
        }
        if (User::where('email', 'admin@example.test')->exists()) {
            $this->error('admin@example.test already belongs to an account. No account was changed.');

            return self::FAILURE;
        }
        $admin = new User;
        $admin->forceFill(['name' => 'Administrator', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'admin', 'is_admin' => true])->save();
        $this->info('Local administrator created. Sign in at /admin with username admin and password admin.');

        return self::SUCCESS;
    }
}
