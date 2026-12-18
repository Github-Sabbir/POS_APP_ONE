<?php
namespace App\Console\Commands;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'pos:create-admin';
    protected $description = 'Create the first POS Master administrator without a default password';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator name'));
        $email = strtolower(trim((string) $this->ask('Administrator email')));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A name and valid email address are required.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('That email address already exists.');
            return self::FAILURE;
        }
        $password = (string) $this->secret('Choose a strong password (input hidden)');
        if (strlen($password) < 12) {
            $this->error('Use at least 12 characters for the administrator password.');
            return self::FAILURE;
        }
        $confirm = (string) $this->secret('Confirm password');
        if (!hash_equals($password, $confirm)) {
            $this->error('Passwords do not match.');
            return self::FAILURE;
        }
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $role = Role::firstOrCreate(['name' => 'Super Admin'], ['description' => 'Full system administration', 'is_system' => true]);
        $keys = ['products.view','products.create','products.update','products.delete','inventory.adjust','sales.view','sales.create','sales.returns','purchases.view','purchases.create','customers.manage','suppliers.manage','expenses.manage','settings.manage','users.manage','reports.view','directories.view','directories.manage'];
        foreach ($keys as $key) Permission::firstOrCreate(['key' => $key], ['module' => explode('.', $key)[0], 'description' => ucfirst(str_replace('.', ' ', $key))]);
        $role->permissions()->syncWithoutDetaching(Permission::whereIn('key', $keys)->pluck('id'));
        $user->roles()->attach($role->id);
        $this->info('Administrator account created. Keep the credentials secure.');
        return self::SUCCESS;
    }
}
