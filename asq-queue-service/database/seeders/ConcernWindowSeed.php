<?php

namespace Database\Seeders;

use App\Models\ConcernWindow;
use Illuminate\Database\Seeder;

class ConcernWindowSeed extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $concernWindowData = [
            // jb mar e reg
            [
                'window_id' => 1,
                'concern_id' => 1,
            ],
            [
                'window_id' => 1,
                'concern_id' => 2,
            ],
            [
                'window_id' => 1,
                'concern_id' => 3,
            ],
            [
                'window_id' => 1,
                'concern_id' => 4,
            ],
            [
                'window_id' => 1,
                'concern_id' => 5,
            ],
            // jb hrm reg
            [
                'window_id' => 2,
                'concern_id' => 1,
            ],
            [
                'window_id' => 2,
                'concern_id' => 2,
            ],
            [
                'window_id' => 2,
                'concern_id' => 3,
            ],
            [
                'window_id' => 2,
                'concern_id' => 4,
            ],
            [
                'window_id' => 2,
                'concern_id' => 6,
            ],
            // jb nautical reg
            [
                'window_id' => 3,
                'concern_id' => 1,
            ],
            [
                'window_id' => 3,
                'concern_id' => 2,
            ],
            [
                'window_id' => 3,
                'concern_id' => 3,
            ],
            [
                'window_id' => 3,
                'concern_id' => 4,
            ],
            [
                'window_id' => 3,
                'concern_id' => 7,
            ],
            // deans w1
            [
                'window_id' => 4,
                'concern_id' => 8,
            ],
            [
                'window_id' => 4,
                'concern_id' => 9,
            ],
            [
                'window_id' => 4,
                'concern_id' => 10,
            ],
            // deans w2
            [
                'window_id' => 5,
                'concern_id' => 8,
            ],
            [
                'window_id' => 5,
                'concern_id' => 9,
            ],
            [
                'window_id' => 5,
                'concern_id' => 11,
            ],
            // deans w3
            [
                'window_id' => 6,
                'concern_id' => 8,
            ],
            [
                'window_id' => 6,
                'concern_id' => 9,
            ],
            [
                'window_id' => 6,
                'concern_id' => 12,
            ],
            // accounting w1
            [
                'window_id' => 7,
                'concern_id' => 13,
            ],
            [
                'window_id' => 7,
                'concern_id' => 14,
            ],
            [
                'window_id' => 7,
                'concern_id' => 15,
            ],
            [
                'window_id' => 7,
                'concern_id' => 16,
            ],
            [
                'window_id' => 7,
                'concern_id' => 17,
            ],
            // accounting w2
            [
                'window_id' => 8,
                'concern_id' => 13,
            ],
            [
                'window_id' => 8,
                'concern_id' => 14,
            ],
            [
                'window_id' => 8,
                'concern_id' => 15,
            ],
            [
                'window_id' => 8,
                'concern_id' => 16,
            ],
            [
                'window_id' => 8,
                'concern_id' => 17,
            ],
            // accounting w3
            [
                'window_id' => 9,
                'concern_id' => 13,
            ],
            [
                'window_id' => 9,
                'concern_id' => 14,
            ],
            [
                'window_id' => 9,
                'concern_id' => 15,
            ],
            [
                'window_id' => 9,
                'concern_id' => 16,
            ],
            [
                'window_id' => 9,
                'concern_id' => 17,
            ],
            // guidance window 1
            [
                'window_id' => 11,
                'concern_id' => 18,
            ],
            [
                'window_id' => 11,
                'concern_id' => 19,
            ],
            // guidance window 2
            [
                'window_id' => 12,
                'concern_id' => 18,
            ],
            [
                'window_id' => 12,
                'concern_id' => 19,
            ],
            // clinic window 1
            [
                'window_id' => 13,
                'concern_id' => 20,
            ],
            [
                'window_id' => 13,
                'concern_id' => 21,
            ],
            // clinic window 2
            [
                'window_id' => 14,
                'concern_id' => 20,
            ],
            [
                'window_id' => 14,
                'concern_id' => 21,
            ],
            // nrotc window 1
            [
                'window_id' => 15,
                'concern_id' => 22,
            ],
            [
                'window_id' => 15,
                'concern_id' => 23,
            ],
            // nrotc window 2
            [
                'window_id' => 16,
                'concern_id' => 22,
            ],
            [
                'window_id' => 16,
                'concern_id' => 23,
            ],
            // mis window 1
            [
                'window_id' => 17,
                'concern_id' => 24,
            ],
            [
                'window_id' => 17,
                'concern_id' => 25,
            ],
            // mis window 2
            [
                'window_id' => 18,
                'concern_id' => 24,
            ],
            [
                'window_id' => 18,
                'concern_id' => 25,
            ],
        ];

        foreach ($concernWindowData as $concernWindow) {
            ConcernWindow::create($concernWindow);
        }
    }
}
