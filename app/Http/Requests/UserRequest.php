<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public ?int $ignoreUserId = null;

    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $this->ignoreUserId ?? $user?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [$userId ? 'nullable' : 'required', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in([User::ROLE_KASUBAG, User::ROLE_PJ_GARASI, User::ROLE_DRIVER])],
            'is_active' => ['boolean'],
            // Data driver (wajib bila role driver)
            'sim_number' => ['nullable', 'required_if:role,' . User::ROLE_DRIVER, 'string', 'max:50'],
            'sim_type' => ['nullable', 'required_if:role,' . User::ROLE_DRIVER, 'string', 'max:20'],
            'sim_valid_until' => ['nullable', 'required_if:role,' . User::ROLE_DRIVER, 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role',
            'sim_number' => 'Nomor SIM',
            'sim_type' => 'Jenis SIM',
            'sim_valid_until' => 'Masa berlaku SIM',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
