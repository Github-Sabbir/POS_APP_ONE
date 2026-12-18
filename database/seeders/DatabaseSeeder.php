<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Never create fake business records or a publicly known default admin account.
     * Create the first administrator through a protected deployment/setup procedure.
     */
    public function run(): void
    {
        // Intentionally empty. Production business data must be entered by authorized users.
    }
}
