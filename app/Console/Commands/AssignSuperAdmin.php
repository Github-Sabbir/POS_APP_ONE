<?php
namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class AssignSuperAdmin extends Command
{
    protected $signature = 'pos:assign-super-admin {email : Existing administrator email}';
    protected $description = 'Grant the Super Admin role to an existing user after explicit console confirmation';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();
        if (!$user) { $this->error('User not found.'); return self::FAILURE; }
        if (!$this->confirm("Grant full Super Admin access to {$user->email}?")) return self::FAILURE;

        $role = Role::firstOrCreate(['name' => 'Super Admin'], ['description' => 'Full system administration', 'is_system' => true]);
        $keys = [
            'products.view','products.create','products.update','products.delete','inventory.adjust',
            'sales.view','sales.create','sales.returns','purchases.view','purchases.create','customers.manage',
            'suppliers.manage','expenses.manage','settings.manage','users.manage','reports.view','backups.manage','directories.view','directories.manage','hardware.manage','payments.manage','roles.manage',
        ];
        foreach ($keys as $key) Permission::firstOrCreate(['key' => $key], ['module' => explode('.', $key)[0], 'description' => ucfirst(str_replace('.', ' ', $key))]);
        $role->permissions()->syncWithoutDetaching(Permission::whereIn('key', $keys)->pluck('id'));
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info('Super Admin role assigned.');
        return self::SUCCESS;
    }
}
