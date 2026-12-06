<?php

namespace Database\Seeders;

use App\Models\Window;
use Illuminate\Database\Seeder;

class WindowSeed extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $windowData = [
            // registrar
            [
                'name' => 'Window 1 MAR-E',
                'description' => 'For Maritime Engineering Students',
                'company_id' => 1,
                'department_id' => 1,
                'assigned_to' => 1,
            ],
            [
                'name' => 'Window 2 HRM',
                'description' => 'For Hotel Restaurant Management Students.',
                'company_id' => 1,
                'department_id' => 1,
                'assigned_to' => 2,
            ],
            [
                'name' => 'Window 3 MT',
                'description' => 'For Marine Transportation Students.',
                'company_id' => 1,
                'department_id' => 1,
                'assigned_to' => 3,
            ],
            // deans
            [
                'name' => 'Window 1 MAR-E',
                'description' => 'For Maritime Engineering Students',
                'company_id' => 1,
                'department_id' => 2,
                'assigned_to' => 5,
            ],
            [
                'name' => 'Window 2 HRM',
                'description' => 'For Hotel Restaurant Management Students.',
                'company_id' => 1,
                'department_id' => 2,
                'assigned_to' => 6,
            ],
            [
                'name' => 'Window 3 MT',
                'description' => 'For Nautical Engineering Students.',
                'company_id' => 1,
                'department_id' => 2,
                'assigned_to' => 7,
            ],
            // accounting
            [
                'name' => 'Window 1',
                'description' => 'Accounting Concerns',
                'company_id' => 1,
                'department_id' => 3,
                'assigned_to' => 9,
            ],
            [
                'name' => 'Window 2',
                'description' => 'Accounting Concerns',
                'company_id' => 1,
                'department_id' => 3,
                'assigned_to' => 10,
            ],
            [
                'name' => 'Window 3',
                'description' => 'Accounting Concerns',
                'company_id' => 1,
                'department_id' => 3,
                'assigned_to' => 11,
            ],
            [
                'name' => 'Window 4',
                'description' => 'Accounting Concerns',
                'company_id' => 1,
                'department_id' => 3,
                'assigned_to' => 12,
            ],
            // guidance
            [
                'name' => 'Window 1',
                'description' => 'Guidance Concerns',
                'company_id' => 1,
                'department_id' => 4,
                'assigned_to' => 14,
            ],
            [
                'name' => 'Window 2',
                'description' => 'Guidance Concerns',
                'company_id' => 1,
                'department_id' => 4,
                'assigned_to' => 15,
            ],
            // clinic
            [
                'name' => 'Window 1',
                'description' => 'Clinic Concerns',
                'company_id' => 1,
                'department_id' => 5,
                'assigned_to' => 17,
            ],
            [
                'name' => 'Window 2',
                'description' => 'Clinic Concerns',
                'company_id' => 1,
                'department_id' => 5,
                'assigned_to' => 18,
            ],
            // nrotc
            [
                'name' => 'Window 1',
                'description' => 'NROTC Concerns',
                'company_id' => 1,
                'department_id' => 6,
                'assigned_to' => 20,
            ],
            [
                'name' => 'Window 2',
                'description' => 'NROTC Concerns',
                'company_id' => 1,
                'department_id' => 6,
                'assigned_to' => 21,
            ],
            // nrotc
            [
                'name' => 'Window 1',
                'description' => 'MIS Concerns',
                'company_id' => 1,
                'department_id' => 7,
                'assigned_to' => 23,
            ],
            [
                'name' => 'Window 2',
                'description' => 'MIS Concerns',
                'company_id' => 1,
                'department_id' => 7,
                'assigned_to' => 24,
            ],
        ];

        foreach ($windowData as $window) {
            Window::create($window);
        }
    }
}
