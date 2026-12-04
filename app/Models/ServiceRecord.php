<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceRecord extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'service_request_id',
        'vehicle_id',
        'service_type_id',
        'workshop_id',
        'recorded_by',
        'service_date',
        'odometer',
        'description',
        'cost',
        'invoice_number',
        'next_service_date',
        'next_service_odometer',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'odometer' => 'integer',
            'cost' => 'integer',
            'next_service_date' => 'date',
            'next_service_odometer' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['vehicle_id', 'service_date', 'cost', 'odometer'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('service');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForVehicle(Builder $query, int $vehicleId): Builder
    {
        return $query->where('vehicle_id', $vehicleId);
    }
}
