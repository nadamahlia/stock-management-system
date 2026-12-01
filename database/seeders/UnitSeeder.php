<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Pièce', 'symbol' => 'pcs', 'allows_decimal' => false],
            ['name' => 'Mètre', 'symbol' => 'm', 'allows_decimal' => true],
            ['name' => 'Kilogramme', 'symbol' => 'kg', 'allows_decimal' => true],
            ['name' => 'Litre', 'symbol' => 'L', 'allows_decimal' => true],
            ['name' => 'Boîte', 'symbol' => 'box', 'allows_decimal' => false],
        ];

        foreach ($units as $unit) {
            Unit::firstOrCreate(
                ['symbol' => $unit['symbol']],
                [
                    'name' => $unit['name'],
                    'allows_decimal' => $unit['allows_decimal'],
                    'is_active' => true,
                ],
            );
        }
    }
}
