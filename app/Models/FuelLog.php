<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FuelLog extends Model
{
    use LogsActivity, SoftDeletes;

    public const VERIFIKASI_PENDING = 'pending';

    public const VERIFIKASI_DISETUJUI = 'disetujui';

    public const VERIFIKASI_DITOLAK = 'ditolak';

    public const ANOMALY_HARGA = 'harga_tidak_wajar';

    public const ANOMALY_KONSUMSI = 'konsumsi_tidak_wajar';

    public const ANOMALY_DUPLIKAT = 'input_ganda';

    public const ANOMALY_ODOMETER = 'odometer_tidak_wajar';

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'fuel_type_id',
        'gas_station_id',
        'filled_at',
        'liters',
        'price_per_liter',
        'total_cost',
        'odometer',
        'distance',
        'consumption',
        'anomaly_flags',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_note',
        'correction_reason',
        'corrected_by',
        'corrected_at',
        'photo_path',
        'notes',
        'period',
    ];

    protected function casts(): array
    {
        return [
            'filled_at' => 'date',
            'liters' => 'decimal:2',
            'price_per_liter' => 'integer',
            'total_cost' => 'integer',
            'odometer' => 'integer',
            'distance' => 'decimal:2',
            'consumption' => 'decimal:2',
            'anomaly_flags' => 'array',
            'verified_at' => 'datetime',
            'corrected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FuelLog $log) {
            if ($log->filled_at && ! $log->period) {
                $log->period = Carbon::parse($log->filled_at)->format('Y-m');
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['vehicle_id', 'liters', 'total_cost', 'odometer', 'verification_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('fuel');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    public function gasStation(): BelongsTo
    {
        return $this->belongsTo(GasStation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::VERIFIKASI_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->verification_status === self::VERIFIKASI_DISETUJUI;
    }

    public function hasAnomaly(): bool
    {
        return ! empty($this->anomaly_flags);
    }

    /**
     * Apakah periode BBM log ini sudah dikunci Kasubag.
     */
    public function isPeriodLocked(): bool
    {
        return $this->period ? FuelPeriodLock::isLocked($this->period) : false;
    }

    public function anomalyLabels(): array
    {
        $map = [
            self::ANOMALY_HARGA => 'Harga/liter tidak wajar',
            self::ANOMALY_KONSUMSI => 'Konsumsi km/L tidak wajar',
            self::ANOMALY_DUPLIKAT => 'Kemungkinan input ganda',
            self::ANOMALY_ODOMETER => 'Odometer tidak wajar',
        ];

        return array_values(array_filter(array_map(
            fn ($flag) => $map[$flag] ?? null,
            $this->anomaly_flags ?? []
        )));
    }

    /**
     * Apakah pengguna boleh mengubah laporan ini (jendela edit 24 jam, belum diverifikasi).
     */
    public function isEditableBy(?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->isKasubag()) {
            return true;
        }

        if ($this->verification_status !== self::VERIFIKASI_PENDING) {
            return false;
        }

        $hours = (int) Setting::get(Setting::FUEL_EDIT_WINDOW_HOURS, 24);

        return $this->created_at !== null && $this->created_at->gt(now()->subHours($hours));
    }

    public function statusLabel(): string
    {
        return match ($this->verification_status) {
            self::VERIFIKASI_DISETUJUI => 'Disetujui',
            self::VERIFIKASI_DITOLAK => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->verification_status) {
            self::VERIFIKASI_DISETUJUI => 'border-emerald-200 bg-emerald-100 text-emerald-800',
            self::VERIFIKASI_DITOLAK => 'border-rose-200 bg-rose-100 text-rose-800',
            default => 'border-amber-200 bg-amber-100 text-amber-800',
        };
    }

    public function scopeForDriver(Builder $query, int $driverId): Builder
    {
        return $query->where('driver_id', $driverId);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('verification_status', self::VERIFIKASI_PENDING);
    }

    public function scopeInPeriod(Builder $query, string $period): Builder
    {
        return $query->where('period', $period);
    }
}
