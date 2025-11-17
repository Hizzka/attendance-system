<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'emp_no' => 'EMP001',
            'first_name' => 'Admin',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'department' => 'IT',
            'position' => 'Administrator',
            'status' => 'Active',
            'date_hired' => now()
        ]);

        $employees = [
            ['EMP002', 'John', 'A', 'Smith', 'john.smith@example.com', 'HR', 'HR Assistant'],
            ['EMP003', 'Maria', 'L', 'Gonzales', 'maria.g@example.com', 'Finance', 'Accountant'],
            ['EMP004', 'David', 'R', 'Santos', 'david.s@example.com', 'IT', 'Tech Support'],
            ['EMP005', 'Anna', 'C', 'Reyes', 'anna.r@example.com', 'Marketing', 'Marketing Specialist'],
            ['EMP006', 'Mark', 'T', 'Lopez', 'mark.l@example.com', 'Operations', 'Operations Staff'],
            ['EMP007', 'Sophia', 'B', 'Cruz', 'sophia.c@example.com', 'Sales', 'Sales Associate'],
            ['EMP008', 'Paul', 'E', 'Torres', 'paul.t@example.com', 'IT', 'Web Developer'],
            ['EMP009', 'Ella', 'D', 'Flores', 'ella.f@example.com', 'Finance', 'Payroll Associate'],
            ['EMP010', 'Chris', 'M', 'Garcia', 'chris.g@example.com', 'Admin', 'Office Staff'],
            ['EMP011', 'Jayson', 'K', 'Morales', 'jayson.m@example.com', 'Warehouse', 'Warehouse Staff'],
            ['EMP012', 'Grace', 'H', 'Villanueva', 'grace.v@example.com', 'HR', 'Recruitment Officer'],
            ['EMP013', 'Liam', 'P', 'Ramirez', 'liam.r@example.com', 'IT', 'Systems Analyst'],
            ['EMP014', 'Aria', 'Q', 'Bautista', 'aria.b@example.com', 'Sales', 'Sales Clerk'],
            ['EMP015', 'Kyle', 'J', 'Navarro', 'kyle.n@example.com', 'Marketing', 'SEO Specialist'],
            ['EMP016', 'Jenna', 'S', 'Pascual', 'jenna.p@example.com', 'Purchasing', 'Purchasing Assistant'],
            ['EMP017', 'Jake', 'T', 'Mendoza', 'jake.m@example.com', 'Operations', 'Operations Clerk'],
            ['EMP018', 'Rica', 'Y', 'Diaz', 'rica.d@example.com', 'Finance', 'Billing Specialist'],
            ['EMP019', 'Nathan', 'U', 'Castillo', 'nathan.c@example.com', 'Support', 'Customer Support'],
            ['EMP020', 'Alexa', 'V', 'De Leon', 'alexa.d@example.com', 'Legal', 'Legal Assistant'],
        ];

        foreach ($employees as $emp) {
            User::create([
                'emp_no' => $emp[0],
                'first_name' => $emp[1],
                'middle_name' => $emp[2],
                'last_name' => $emp[3],
                'email' => $emp[4],
                'password' => Hash::make('password123'),
                'role' => 'employee',
                'department' => $emp[5],
                'position' => $emp[6],
                'status' => 'Active',
                'date_hired' => now()
            ]);
        }

        echo "Users seeded successfully!\n";
        echo "Admin Login: admin@example.com / password123\n";
    }
}
