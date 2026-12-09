<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoErpSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UnitSeeder::class);

        $accounts = [
            ['name' => 'Admin StockDZ', 'email' => 'admin@stockdz.local', 'role' => 'admin'],
            ['name' => 'Gestionnaire Stock', 'email' => 'manager@stockdz.local', 'role' => 'manager'],
            ['name' => 'Vendeur Commercial', 'email' => 'seller@stockdz.local', 'role' => 'seller'],
        ];

        foreach ($accounts as $acc) {
            $user = User::firstOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $user->forceFill(['role' => $acc['role']])->save();
        }

        Warehouse::firstOrCreate(
            ['code' => 'ALG-01'],
            [
                'name' => 'Dépôt Central Alger',
                'address' => 'Zone Industrielle Rouiba',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        Supplier::firstOrCreate(
            ['name' => 'Fournisseur Principal DZ'],
            ['city' => 'Alger', 'phone' => '0550000001', 'is_active' => true]
        );

        Customer::firstOrCreate(
            ['name' => 'Client Comptoir'],
            ['city' => 'Alger', 'phone' => '0550000002', 'is_active' => true]
        );

        AppSetting::setValue('company_name', 'StockDZ');
        AppSetting::setValue('currency', 'DZD');
        AppSetting::setValue('allow_negative_stock', '0');
        AppSetting::setValue('default_tax_rate', '19');
    }
}
