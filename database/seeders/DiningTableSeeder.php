<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use Illuminate\Database\Seeder;

class DiningTableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            DiningTable::firstOrCreate(
                ['number' => $i],
                ['label' => "Meja {$i}", 'is_active' => true],
            );
        }
    }
}
