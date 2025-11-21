<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Team;
use Illuminate\Support\Facades\Hash;

class TeamAndUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teamA = Team::create(['name' => 'Team A']);
        $teamB = Team::create(['name' => 'Team B']);

        User::create([
            'name' => 'System Admin',
            'email' => 'system_admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'system_admin',
        ]);

        User::create([
            'name' => 'Team A Admin',
            'email' => 'team_a_admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_admin',
            'team_id' => $teamA->id,
        ]);

        User::create([
            'name' => 'Team A Member',
            'email' => 'team_a_member@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_member',
            'team_id' => $teamA->id,
        ]);

        User::create([
            'name' => 'Team B Admin',
            'email' => 'team_b_admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_admin',
            'team_id' => $teamB->id,
        ]);

        User::create([
            'name' => 'Team B Member',
            'email' => 'team_b_member@example.com',
            'password' => Hash::make('password'),
            'role' => 'team_member',
            'team_id' => $teamB->id,
        ]);
    }
}
