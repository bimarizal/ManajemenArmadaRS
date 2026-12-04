<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SettingForm extends Component
{
    public string $hospital_name = '';

    public string $reminder_document_days = '';

    public string $reminder_service_days = '';

    public string $reminder_service_km = '';

    public string $auto_approve_threshold = '';

    public string $anomaly_price_min = '';

    public string $anomaly_price_max = '';

    public string $anomaly_consumption_tolerance = '';

    public string $anomaly_duplicate_minutes = '';

    public string $fuel_edit_window_hours = '';

    public function mount(): void
    {
        Gate::authorize('settings.manage');

        $this->hospital_name = (string) Setting::get(Setting::HOSPITAL_NAME, 'Rumah Sakit Umum Daerah');
        $this->reminder_document_days = (string) Setting::get(Setting::REMINDER_DOCUMENT_DAYS, '60,30,14,7,0');
        $this->reminder_service_days = (string) Setting::get(Setting::REMINDER_SERVICE_DAYS, '14');
        $this->reminder_service_km = (string) Setting::get(Setting::REMINDER_SERVICE_KM, '5000');
        $this->auto_approve_threshold = (string) Setting::get(Setting::AUTO_APPROVE_THRESHOLD, '0');
        $this->anomaly_price_min = (string) Setting::get(Setting::ANOMALY_PRICE_MIN, '5000');
        $this->anomaly_price_max = (string) Setting::get(Setting::ANOMALY_PRICE_MAX, '25000');
        $this->anomaly_consumption_tolerance = (string) Setting::get(Setting::ANOMALY_CONSUMPTION_TOLERANCE, '40');
        $this->anomaly_duplicate_minutes = (string) Setting::get(Setting::ANOMALY_DUPLICATE_MINUTES, '30');
        $this->fuel_edit_window_hours = (string) Setting::get(Setting::FUEL_EDIT_WINDOW_HOURS, '24');
    }

    public function save(): void
    {
        Gate::authorize('settings.manage');

        $validated = $this->validate([
            'hospital_name' => ['required', 'string', 'max:150'],
            'reminder_document_days' => ['required', 'string', 'regex:/^\d+(\s*,\s*\d+)*$/'],
            'reminder_service_days' => ['required', 'integer', 'min:1', 'max:365'],
            'reminder_service_km' => ['required', 'integer', 'min:100', 'max:100000'],
            'auto_approve_threshold' => ['required', 'integer', 'min:0', 'max:999999999'],
            'anomaly_price_min' => ['required', 'integer', 'min:1'],
            'anomaly_price_max' => ['required', 'integer', 'gte:anomaly_price_min'],
            'anomaly_consumption_tolerance' => ['required', 'integer', 'min:1', 'max:100'],
            'anomaly_duplicate_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'fuel_edit_window_hours' => ['required', 'integer', 'min:1', 'max:168'],
        ], [
            'hospital_name.required' => 'Nama rumah sakit wajib diisi.',
            'reminder_document_days.required' => 'Titik pengingat dokumen wajib diisi.',
            'reminder_document_days.regex' => 'Format titik pengingat: angka dipisah koma, contoh 60,30,14,7,0.',
            'anomaly_price_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
            'fuel_edit_window_hours.required' => 'Batas waktu edit wajib diisi.',
        ]);

        $keys = [
            Setting::HOSPITAL_NAME => 'hospital_name',
            Setting::REMINDER_DOCUMENT_DAYS => 'reminder_document_days',
            Setting::REMINDER_SERVICE_DAYS => 'reminder_service_days',
            Setting::REMINDER_SERVICE_KM => 'reminder_service_km',
            Setting::AUTO_APPROVE_THRESHOLD => 'auto_approve_threshold',
            Setting::ANOMALY_PRICE_MIN => 'anomaly_price_min',
            Setting::ANOMALY_PRICE_MAX => 'anomaly_price_max',
            Setting::ANOMALY_CONSUMPTION_TOLERANCE => 'anomaly_consumption_tolerance',
            Setting::ANOMALY_DUPLICATE_MINUTES => 'anomaly_duplicate_minutes',
            Setting::FUEL_EDIT_WINDOW_HOURS => 'fuel_edit_window_hours',
        ];

        foreach ($keys as $settingKey => $field) {
            Setting::put($settingKey, $validated[$field]);
        }

        activity('setting')->causedBy(auth()->user())
            ->withProperties(['diubah' => array_keys($keys)])
            ->log('Memperbarui pengaturan sistem');

        session()->flash('success', 'Pengaturan berhasil disimpan.');
    }

    public function render()
    {
        return view('livewire.settings.setting-form')->title('Pengaturan');
    }
}
