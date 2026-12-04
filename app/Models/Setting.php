<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'label'];

    public const HOSPITAL_NAME = 'hospital_name';

    public const HOSPITAL_LOGO = 'hospital_logo';

    public const REMINDER_DOCUMENT_DAYS = 'reminder_document_days';

    public const REMINDER_SERVICE_KM = 'reminder_service_km';

    public const REMINDER_SERVICE_DAYS = 'reminder_service_days';

    public const AUTO_APPROVE_THRESHOLD = 'auto_approve_threshold';

    public const ANOMALY_PRICE_MIN = 'anomaly_price_min';

    public const ANOMALY_PRICE_MAX = 'anomaly_price_max';

    public const ANOMALY_CONSUMPTION_TOLERANCE = 'anomaly_consumption_tolerance';

    public const ANOMALY_DUPLICATE_MINUTES = 'anomaly_duplicate_minutes';

    public const FUEL_EDIT_WINDOW_HOURS = 'fuel_edit_window_hours';


    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever('setting.' . $key, function () use ($key, $default) {
            $setting = static::query()->where('key', $key)->first();

            return $setting?->value ?? $default;
        });
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (string) $value]
        );

        Cache::forget('setting.' . $key);
    }

    public static function getArray(string $key, array $default = []): array
    {
        $value = static::get($key);

        if (! $value) {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    public static function hospitalName(): string
    {
        return (string) static::get(self::HOSPITAL_NAME, 'Rumah Sakit Umum Daerah');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q->where('key', 'like', "%{$term}%")
            ->orWhere('value', 'like', "%{$term}%"));
    }
}
