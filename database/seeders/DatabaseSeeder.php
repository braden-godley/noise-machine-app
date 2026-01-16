<?php

namespace Database\Seeders;

use App\Models\NoiseMachine;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'braden@bgodley.com',
            'password' => Hash::make('qnc7hak@jtu3YWU-emt'),
        ]);

        // Initialize the NoiseMachine singleton
        NoiseMachine::instance();
    }
}
