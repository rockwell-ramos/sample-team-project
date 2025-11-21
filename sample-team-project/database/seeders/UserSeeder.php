<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $teamA = Team::create(['name' => 'Team A']);
        $teamB = Team::create(['name' => 'Team B']);

        // System Admin
        User::create([
            'name' => 'System Admin',
            'email' => 'sysadmin@example.com',
            'password' => Hash::make('password'),
            'role' => 'system_admin',
            'team_id' => null
        ]);

        // Team Admin
        User::create([
            'name' => 'Team Admin',
            'email' => 'teamadmin@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_admin',
            'team_id' => $teamA->id
        ]);

        // Team Member
        User::create([
            'name' => 'Team Member',
            'email' => 'teammember@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_member',
            'team_id' => $teamA->id
        ]);
    }
}
