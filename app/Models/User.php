<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes;

    public const ROLE_KASUBAG = 'kasubag';

    public const ROLE_PJ_GARASI = 'pj_garasi';

    public const ROLE_DRIVER = 'driver';

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'username', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user');
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    /**
     * Unit yang boleh dipakai driver: unit default + unit yang sedang dipakai.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Vehicle>
     */
    public function assignedVehicles()
    {
        $driver = $this->driver;

        if (! $driver) {
            return collect();
        }

        $ids = \App\Models\VehicleUsage::query()
            ->where('driver_id', $driver->id)
            ->where('status', \App\Models\VehicleUsage::STATUS_AKTIF)
            ->pluck('vehicle_id')
            ->push($driver->default_vehicle_id)
            ->filter()
            ->unique();

        return \App\Models\Vehicle::query()->whereIn('id', $ids)->orderBy('unit_code')->get();
    }

    public function isKasubag(): bool
    {
        return $this->hasRole(self::ROLE_KASUBAG);
    }

    public function isPjGarasi(): bool
    {
        return $this->hasRole(self::ROLE_PJ_GARASI);
    }

    public function isDriver(): bool
    {
        return $this->hasRole(self::ROLE_DRIVER);
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->isKasubag() => 'Kasubag Rumah Tangga',
            $this->isPjGarasi() => 'Penanggung Jawab Garasi',
            $this->isDriver() => 'Driver',
            default => '-',
        };
    }

    public function dashboardRoute(): string
    {
        return match (true) {
            $this->isKasubag() => 'kasubag.dashboard',
            $this->isPjGarasi() => 'pj.dashboard',
            default => 'driver.dashboard',
        };
    }
}
