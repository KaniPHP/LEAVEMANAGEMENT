<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\LeaveType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        LeaveType::updateOrCreate(['code' => 'CL'], ['name' => 'Casual Leave', 'default_days' => 1]);
        LeaveType::updateOrCreate(['code' => 'SL'], ['name' => 'Sick Leave', 'default_days' => 1]);
        LeaveType::updateOrCreate(['code' => 'EL'], ['name' => 'Earned Leave', 'default_days' => 12]);

        $balances = ['CL' => 1, 'SL' => 1, 'EL' => 12];

        User::updateOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Ava Simmons',
                'department' => 'Human Resources',
                'designation' => 'HR Manager',
                'is_admin' => true,
                'leave_balances' => $balances,
                'password' => 'password',
            ]
        );

        $employees = [
            ['James Taylor', 'james@peoplehub.com', 'Engineering', 'Frontend Developer'],
            ['Mia Lewis', 'mia@peoplehub.com', 'People', 'People Manager'],
            ['Ethan Clark', 'ethan@peoplehub.com', 'Finance', 'Accountant'],
            ['Noah Wilson', 'noah@peoplehub.com', 'Marketing', 'Content Strategist'],
            ['Olivia Martin', 'olivia@peoplehub.com', 'Design', 'Product Designer'],
        ];

        foreach ($employees as [$name, $email, $department, $designation]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'department' => $department,
                    'designation' => $designation,
                    'is_admin' => false,
                    'leave_balances' => $balances,
                    'password' => 'password',
                ]
            );
        }
    }
}
