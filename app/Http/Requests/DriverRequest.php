<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DriverRequest extends FormRequest
{
    public ?int $existingUserId = null;

    public function authorize(): bool
    {
        return $this->user()?->can('drivers.manage') ?? false;
    }

    public function rules(): array
    {
        $userId = $this->existingUserId ?? $this->route('driver')?->user_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$userId ? 'nullable' : 'required', 'string', Password::min(8)->letters()->numbers()],
            'sim_number' => ['required', 'string', 'max:50'],
            'sim_type' => ['required', 'string', 'max:20'],
            'sim_valid_until' => ['required', 'date'],
            'phone' => ['required', 'string', 'max:20'],
            'default_vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah dipakai.',
            'email.unique' => 'Email sudah dipakai pengguna lain.',
            'password' => 'Password minimal 8 karakter dan terdiri dari huruf dan angka.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama driver',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'sim_number' => 'Nomor SIM',
            'sim_type' => 'Jenis SIM',
            'sim_valid_until' => 'Masa berlaku SIM',
            'phone' => 'No. HP',
            'default_vehicle_id' => 'Unit default',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public static function roleName(): string
    {
        return User::ROLE_DRIVER;
    }
}
