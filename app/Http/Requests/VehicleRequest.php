<?php

namespace App\Http\Requests;

use App\Enums\VehicleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public ?int $ignoreId = null;

    public function authorize(): bool
    {
        return $this->user()?->can('vehicles.manage') ?? false;
    }

    public function rules(): array
    {
        $vehicleId = $this->ignoreId ?? $this->route('vehicle')?->id;

        return [
            'unit_code' => ['required', 'string', 'max:30', Rule::unique('vehicles', 'unit_code')->ignore($vehicleId)],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($vehicleId)],
            'vehicle_type_id' => ['required', 'integer', Rule::exists('vehicle_types', 'id')],
            'fuel_type_id' => ['required', 'integer', Rule::exists('fuel_types', 'id')],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1980', 'max:' . (now()->year + 1)],
            'color' => ['nullable', 'string', 'max:50'],
            'chassis_number' => ['nullable', 'string', 'max:100'],
            'engine_number' => ['nullable', 'string', 'max:100'],
            'tank_capacity' => ['nullable', 'numeric', 'min:1', 'max:999'],
            'initial_odometer' => ['required', 'integer', 'min:0', 'max:9999999'],
            'last_odometer' => ['required', 'integer', 'min:0', 'max:9999999', 'gte:initial_odometer'],
            'status' => ['required', Rule::in(array_keys(VehicleStatus::options()))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'unit_code.unique' => 'Kode unit sudah dipakai kendaraan lain.',
            'plate_number.unique' => 'Nomor polisi sudah terdaftar.',
            'last_odometer.gte' => 'Odometer terakhir tidak boleh lebih kecil dari odometer awal.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'unit_code' => 'Kode unit',
            'plate_number' => 'Nomor polisi',
            'vehicle_type_id' => 'Jenis kendaraan',
            'fuel_type_id' => 'Jenis BBM',
            'year' => 'Tahun',
            'initial_odometer' => 'Odometer awal',
            'last_odometer' => 'Odometer terakhir',
            'status' => 'Status',
            'photo' => 'Foto kendaraan',
        ];
    }
}
