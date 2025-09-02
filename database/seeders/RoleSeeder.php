<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'Investor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Entrepreneur', 'guard_name' => 'web']);
    }
}
