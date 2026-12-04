<?php

namespace Database\Seeders;

use App\Enums\VehicleStatus;
use App\Models\Driver;
use App\Models\FuelType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Siti Rahmawati',
                'username' => 'kasubag',
                'email' => 'kasubag@simarga.test',
                'phone' => '081200000001',
                'role' => User::ROLE_KASUBAG,
            ],
            [
                'name' => 'Agus Pratama',
                'username' => 'pjgarasi',
                'email' => 'pjgarasi@simarga.test',
                'phone' => '081200000002',
                'role' => User::ROLE_PJ_GARASI,
            ],
            [
                'name' => 'Joko Susilo',
                'username' => 'driver',
                'email' => 'driver@simarga.test',
                'phone' => '081200000003',
                'role' => User::ROLE_DRIVER,
            ],
            [
                'name' => 'Rudi Hartono',
                'username' => 'driver2',
                'email' => 'driver2@simarga.test',
                'phone' => '081200000004',
                'role' => User::ROLE_DRIVER,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'phone' => $account['phone'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$account['role']]);
        }

        $this->seedDrivers();
    }

    private function seedDrivers(): void
    {
        $ambulans = Vehicle::query()
            ->whereHas('vehicleType', fn ($q) => $q->whereIn('slug', ['ambulans', 'ambulans-jenazah']))
            ->orderBy('id')
            ->first();

        $driverUsers = User::query()
            ->whereIn('username', ['driver', 'driver2'])
            ->orderBy('id')
            ->get();

        $simTypes = ['A', 'B1', 'B2'];
        $index = 0;

        foreach ($driverUsers as $user) {
            Driver::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'default_vehicle_id' => $index === 0 ? $ambulans?->id : null,
                    'sim_number' => 'SIM-' . str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    'sim_type' => $simTypes[$index % count($simTypes)],
                    'sim_valid_until' => Carbon::today()->addMonths(18 - ($index * 6)),
                    'phone' => $user->phone,
                    'is_active' => true,
                ]
            );

            $index++;
        }
    }

    public static function sampleVehicles(): array
    {
        return [
            ['AMB-01', 'B 9012 RS', 'ambulans', 'Pertalite', 'Toyota', 'Hiace Ambulance', 2022, 'Putih', 65],
            ['AMB-02', 'B 9013 RS', 'ambulans', 'Pertalite', 'Toyota', 'Hiace Ambulance', 2021, 'Putih', 65],
            ['AMB-03', 'B 9014 RS', 'ambulans-jenazah', 'Solar', 'Isuzu', 'Elf Ambulance', 2020, 'Putih', 80],
            ['OPS-01', 'B 1234 RS', 'mobil-operasional', 'Pertamax', 'Toyota', 'Avanza', 2023, 'Silver', 45],
            ['OPS-02', 'B 1235 RS', 'mobil-operasional', 'Pertamax', 'Daihatsu', 'Xenia', 2022, 'Hitam', 45],
            ['MIN-01', 'B 7788 RS', 'minibus', 'Pertalite', 'Mitsubishi', 'L300', 2019, 'Putih', 60],
            ['MTR-01', 'B 5566 RS', 'motor', 'Pertalite', 'Honda', 'Vario 125', 2023, 'Merah', 5],
            ['MTR-02', 'B 5567 RS', 'motor', 'Pertalite', 'Yamaha', 'Nmax 155', 2022, 'Biru', 6],
            ['TRK-01', 'B 3344 RS', 'truk', 'Solar', 'Isuzu', 'Elf Box', 2018, 'Kuning', 100],
            ['AMB-04', 'B 9015 RS', 'ambulans', 'Pertalite', 'Hyundai', 'Starex Ambulance', 2023, 'Putih', 70],
        ];
    }

    public static function seedVehicles(): void
    {
        foreach (self::sampleVehicles() as $index => [$code, $plate, $typeSlug, $fuelName, $brand, $model, $year, $color, $tank]) {
            $type = VehicleType::query()->where('slug', $typeSlug)->firstOrFail();
            $fuel = FuelType::query()->where('name', $fuelName)->firstOrFail();

            Vehicle::query()->updateOrCreate(
                ['plate_number' => $plate],
                [
                    'unit_code' => $code,
                    'vehicle_type_id' => $type->id,
                    'fuel_type_id' => $fuel->id,
                    'brand' => $brand,
                    'model' => $model,
                    'year' => $year,
                    'color' => $color,
                    'chassis_number' => 'MHF' . str_pad((string) (1000000 + $index), 10, '0', STR_PAD_LEFT),
                    'engine_number' => 'ENG' . str_pad((string) (2000000 + $index), 8, '0', STR_PAD_LEFT),
                    'tank_capacity' => $tank,
                    'initial_odometer' => 0,
                    'last_odometer' => 10000 + ($index * 7500),
                    'status' => VehicleStatus::TERSEDIA,
                ]
            );
        }
    }
}
