<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin user
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'phone' => '+1234567888',
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $superAdmin->assignRole('super_admin');

        // Create admin users
        // Create multiple admins

        $admin = User::firstOrCreate(
            ['email' => 'admin@aistechnolabs.com'],
            [
                'name' => 'Admin',
                'username' => 'admin',
                'password' => Hash::make('admin@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin->assignRole('admin');

        // Balawant Singh
        $admin1 = User::firstOrCreate(
            ['email' => 'balawant@aistechnolabs.com'],
            [
                'name' => 'Balawant Singh',
                'username' => 'balawant',
                'password' => Hash::make('balawant@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin1->assignRole('admin');

        // Hermit
        $admin2 = User::firstOrCreate(
            ['email' => 'hermit@aistechnolabs.com'],
            [
                'name' => 'Hermit',
                'username' => 'hermit',
                'password' => Hash::make('hermit@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin2->assignRole('admin');

        // Karol-Admin
        $admin3 = User::firstOrCreate(
            ['email' => 'karol@aistechnolabs.com'],
            [
                'name' => 'Karol-Admin',
                'username' => 'karol',
                'password' => Hash::make('karol@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin3->assignRole('admin');

        // NEHA-ADMIN (HR)
        $admin4 = User::firstOrCreate(
            ['email' => 'neha@aistechnolabs.com'],
            [
                'name' => 'NEHA-ADMIN (HR)',
                'username' => 'neha',
                'password' => Hash::make('neha@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin4->assignRole('admin');

        // Gulam
        $admin5 = User::firstOrCreate(
            ['email' => 'gulam@alliancerecruitmentagency.com'],
            [
                'name' => 'Gulam',
                'username' => 'gulam',
                'password' => Hash::make('gulam@123'),
                'phone' => null,
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $admin5->assignRole('admin');

        // Create agent user under admin
        $agent = User::firstOrCreate(
            ['email' => 'agent@example.com'],
            [
                'name' => 'Agent User', 
                'username' => 'agent',
                'password' => Hash::make('password'),
                'phone' => '+1234567891',
                'status' => 'active',
                'admin_id' => $admin->id,
            ]
        );
        $agent->assignRole('agent');

        // Create additional admin users for testing
        $testAdmin1 = User::firstOrCreate(
            ['email' => 'testadmin@example.com'],
            [
                'name' => 'Test Admin',
                'username' => 'testadmin',
                'password' => Hash::make('password'),
                'phone' => '+1234567895',
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $testAdmin1->assignRole('admin');

        $testAdmin2 = User::firstOrCreate(
            ['email' => 'admin1@test.com'],
            [
                'name' => 'Test Admin 1',
                'username' => 'admin1',
                'password' => Hash::make('password'),
                'phone' => '+1234567896',
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $testAdmin2->assignRole('admin');

        $testAdmin3 = User::firstOrCreate(
            ['email' => 'admin2@test.com'],
            [
                'name' => 'Test Admin 2',
                'username' => 'admin2',
                'password' => Hash::make('password'),
                'phone' => '+1234567897',
                'status' => 'active',
                'admin_id' => null,
            ]
        );
        $testAdmin3->assignRole('admin');

        // Create additional agent users under different admins
        $agents = [
            [
                'name' => 'John Doe',
                'username' => 'john.doe',
                'email' => 'john.doe@example.com',
                'phone' => '+1234567892',
                'admin_id' => $admin1->id,
            ],
            [
                'name' => 'Jane Smith',
                'username' => 'jane.smith',
                'email' => 'jane.smith@example.com',
                'phone' => '+1234567893',
                'admin_id' => $testAdmin1->id,
            ],
            [
                'name' => 'Mike Johnson',
                'username' => 'mike.johnson',
                'email' => 'mike.johnson@example.com',
                'phone' => '+1234567894',
                'admin_id' => $testAdmin2->id,
            ],
            [
                'name' => 'Test Agent 1',
                'username' => 'agent1',
                'email' => 'agent1@test.com',
                'phone' => '+1234567898',
                'admin_id' => $testAdmin2->id,
            ],
            [
                'name' => 'Test Agent 2',
                'username' => 'agent2',
                'email' => 'agent2@test.com',
                'phone' => '+1234567899',
                'admin_id' => $testAdmin3->id,
            ],
        ];

        foreach ($agents as $agentData) {
            $user = User::firstOrCreate(
                ['email' => $agentData['email']],
                [
                    'name' => $agentData['name'],
                    'username' => $agentData['username'],
                    'password' => Hash::make('password'),
                    'phone' => $agentData['phone'],
                    'status' => 'active',
                    'admin_id' => $agentData['admin_id'],
                ]
            );
            $user->assignRole('agent');
        }
    }
}
