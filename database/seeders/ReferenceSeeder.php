<?php

namespace Database\Seeders;

use App\Models\FuelType;
use App\Models\GasStation;
use App\Models\ProblemCategory;
use App\Models\ServiceType;
use App\Models\VehicleType;
use App\Models\Workshop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $vehicleTypes = ['Ambulans', 'Ambulans Jenazah', 'Mobil Operasional', 'Minibus', 'Motor', 'Truk'];

        foreach ($vehicleTypes as $name) {
            VehicleType::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }

        $fuelTypes = [
            ['Pertalite', 10000, 8000, 14000],
            ['Pertamax', 13500, 11000, 18000],
            ['Solar', 6800, 5000, 10000],
            ['Dexlite', 15000, 12000, 20000],
            ['Pertamina Dex', 16000, 13000, 21000],
        ];

        foreach ($fuelTypes as [$name, $price, $min, $max]) {
            FuelType::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'default_price_per_liter' => $price,
                    'min_reasonable_price' => $min,
                    'max_reasonable_price' => $max,
                    'is_active' => true,
                ]
            );
        }

        $stations = [
            ['SPBU 31.123.456', '31123456', 'Jl. Raya Merdeka No. 10'],
            ['SPBU 31.234.567', '31234567', 'Jl. Diponegoro No. 45'],
            ['SPBU 31.345.678', '31345678', 'Jl. Ahmad Yani No. 88'],
            ['Pertashop Garasi RS', 'PTS-01', 'Area Garasi RS'],
        ];

        foreach ($stations as [$name, $code, $address]) {
            GasStation::query()->updateOrCreate(
                ['name' => $name],
                ['code' => $code, 'address' => $address, 'is_active' => true]
            );
        }

        $workshops = [
            ['Bengkel Resmi Astra', '021-5551234', 'Jl. Industri No. 12', 'Budi'],
            ['Bengkel Mitra Garasi', '021-5559876', 'Jl. Garasi No. 3', 'Slamet'],
            ['Bengkel Ban Sejahtera', '021-5554321', 'Jl. Ban Raya No. 7', 'Herman'],
        ];

        foreach ($workshops as [$name, $phone, $address, $pic]) {
            Workshop::query()->updateOrCreate(
                ['name' => $name],
                ['phone' => $phone, 'address' => $address, 'pic_name' => $pic, 'is_active' => true]
            );
        }

        $categories = ['Mesin', 'Rem', 'Ban', 'Kelistrikan', 'AC', 'Body', 'Sirene & Lampu Ambulans', 'Lainnya'];

        foreach ($categories as $name) {
            ProblemCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }

        $serviceTypes = [
            ['Servis Berkala', 5000, 6],
            ['Perbaikan', null, null],
            ['Ganti Ban', 40000, null],
            ['Ganti Oli', 5000, 6],
            ['Servis AC', null, 12],
            ['Ganti Aki', null, 24],
        ];

        foreach ($serviceTypes as [$name, $km, $months]) {
            ServiceType::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'default_interval_km' => $km, 'default_interval_months' => $months, 'is_active' => true]
            );
        }
    }
}
