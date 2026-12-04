<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Vehicle extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'unit_code',
        'plate_number',
        'vehicle_type_id',
        'fuel_type_id',
        'brand',
        'model',
        'year',
        'color',
        'chassis_number',
        'engine_number',
        'tank_capacity',
        'initial_odometer',
        'last_odometer',
        'photo_path',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'tank_capacity' => 'decimal:2',
            'initial_odometer' => 'integer',
            'last_odometer' => 'integer',
            'status' => VehicleStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['unit_code', 'plate_number', 'status', 'last_odometer', 'vehicle_type_id', 'fuel_type_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('vehicle');
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VehicleUsage::class);
    }

    public function activeUsage()
    {
        return $this->hasOne(VehicleUsage::class)->where('status', VehicleUsage::STATUS_ACTIVE);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function latestServiceRecord()
    {
        return $this->hasOne(ServiceRecord::class)->latestOfMany('service_date');
    }

    public function problemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class);
    }

    public function openProblemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class)->whereIn('status', [
            ProblemReport::STATUS_BARU,
            ProblemReport::STATUS_DIVERIFIKASI,
        ]);
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    public function displayName(): string
    {
        return trim(($this->unit_code ? $this->unit_code . ' — ' : '') . $this->plate_number);
    }

    public function isAvailable(): bool
    {
        return $this->status === VehicleStatus::TERSEDIA;
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', VehicleStatus::TERSEDIA->value);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->whereNotIn('status', [VehicleStatus::NONAKTIF->value]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('plate_number', 'like', "%{$term}%")
                ->orWhere('unit_code', 'like', "%{$term}%")
                ->orWhere('brand', 'like', "%{$term}%")
                ->orWhere('model', 'like', "%{$term}%");
        });
    }
}
