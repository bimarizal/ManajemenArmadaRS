<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ProblemReport extends Model
{
    use LogsActivity, SoftDeletes;

    public const SEVERITY_RINGAN = 'ringan';

    public const SEVERITY_BERAT = 'berat';

    public const STATUS_BARU = 'baru';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'reported_by',
        'problem_category_id',
        'severity',
        'title',
        'description',
        'status',
        'vehicle_grounded',
        'verified_by',
        'verified_at',
        'verification_note',
        'resolved_at',
        'resolution_note',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'vehicle_grounded' => 'boolean',
            'verified_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['vehicle_id', 'severity', 'status', 'vehicle_grounded'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('problem');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProblemCategory::class, 'problem_category_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function isHeavy(): bool
    {
        return $this->severity === self::SEVERITY_BERAT;
    }

    public function severityLabel(): string
    {
        return $this->isHeavy() ? 'Berat' : 'Ringan';
    }

    public function severityBadgeClass(): string
    {
        return $this->isHeavy()
            ? 'border-rose-200 bg-rose-100 text-rose-800'
            : 'border-amber-200 bg-amber-100 text-amber-800';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DIVERIFIKASI => 'Diverifikasi',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DITOLAK => 'Ditolak',
            default => 'Baru',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIVERIFIKASI => 'border-sky-200 bg-sky-100 text-sky-800',
            self::STATUS_SELESAI => 'border-emerald-200 bg-emerald-100 text-emerald-800',
            self::STATUS_DITOLAK => 'border-slate-200 bg-slate-100 text-slate-600',
            default => 'border-amber-200 bg-amber-100 text-amber-800',
        };
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_BARU, self::STATUS_DIVERIFIKASI]);
    }

    public function scopeForDriver(Builder $query, int $driverId): Builder
    {
        return $query->where('driver_id', $driverId);
    }
}
