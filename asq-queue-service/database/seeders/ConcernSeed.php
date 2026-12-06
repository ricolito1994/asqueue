<?php

namespace Database\Seeders;

use App\Models\Concern;
use Illuminate\Database\Seeder;

class ConcernSeed extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $concernData = [
            // registrar
            [
                'name' => 'Checking Grades',
                'description' => 'Checking grades.',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Certificate of good moral.',
                'description' => 'Application for Certificate of good moral.',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'Various Enrollment services.',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Transcript of Records',
                'description' => 'Transcript of records request.',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Special case MAR-E',
                'description' => 'For special cases for MAR-E course',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Special case HRM',
                'description' => 'For special cases for HRM course',
                'company_id' => 1,
                'department_id' => 1,
            ],
            [
                'name' => 'Special case Nautical',
                'description' => 'For special cases for Nautical course',
                'company_id' => 1,
                'department_id' => 1,
            ],

            // deans
            [
                'name' => 'Checking Grades',
                'description' => 'Checking grades.',
                'company_id' => 1,
                'department_id' => 2,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'Various Enrollment services.',
                'company_id' => 1,
                'department_id' => 2,
            ],
            [
                'name' => 'Special case MAR-E',
                'description' => 'For special cases for MAR-E course',
                'company_id' => 1,
                'department_id' => 2,
            ],
            [
                'name' => 'Special case HRM',
                'description' => 'For special cases for HRM course',
                'company_id' => 1,
                'department_id' => 2,
            ],
            [
                'name' => 'Special case Nautical',
                'description' => 'For special cases for Nautical course',
                'company_id' => 1,
                'department_id' => 2,
            ],

            // accounting
            [
                'name' => 'Payment',
                'description' => 'Various Accounting services.',
                'company_id' => 1,
                'department_id' => 3,
            ],
            [
                'name' => 'Statement Of Accounts',
                'description' => 'Check student balances.',
                'company_id' => 1,
                'department_id' => 3,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'Enrollment payment services.',
                'company_id' => 1,
                'department_id' => 3,
            ],
            [
                'name' => 'Other Payments',
                'description' => 'Various Accounting services.',
                'company_id' => 1,
                'department_id' => 3,
            ],
            [
                'name' => 'Clearance',
                'description' => 'Clear if no balance.',
                'company_id' => 1,
                'department_id' => 3,
            ],

            // Guidance
            [
                'name' => 'Guidance Service 1',
                'description' => 'Various Guidance services.',
                'company_id' => 1,
                'department_id' => 4,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'For Enrollment',
                'company_id' => 1,
                'department_id' => 4,
            ],

            // clinic
            [
                'name' => 'Check Up',
                'description' => 'Health Checkup',
                'company_id' => 1,
                'department_id' => 5,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'For Enrollment',
                'company_id' => 1,
                'department_id' => 5,
            ],

            // NROTC
            [
                'name' => 'NROTC Service',
                'description' => 'NROTC Various Services',
                'company_id' => 1,
                'department_id' => 6,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'For Enrollment',
                'company_id' => 1,
                'department_id' => 6,
            ],

            // MIS
            [
                'name' => 'MIS',
                'description' => 'MIS Various Services',
                'company_id' => 1,
                'department_id' => 7,
            ],
            [
                'name' => 'Enrollment',
                'description' => 'For Enrollment',
                'company_id' => 1,
                'department_id' => 7,
            ],
        ];

        foreach ($concernData as $concern) {
            Concern::create($concern);
        }
    }
}
