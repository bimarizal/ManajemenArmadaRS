<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceRequest extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_MENDESAK = 'mendesak';

    protected $fillable = [
        'request_number',
        'vehicle_id',
        'service_type_id',
        'workshop_id',
        'requested_by',
        'title',
        'description',
        'estimated_cost',
        'requested_date',
        'priority',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost' => 'integer',
            'requested_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['vehicle_id', 'status', 'estimated_cost', 'priority'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('service');
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceRequest $model) {
            if (! $model->request_number) {
                $model->request_number = static::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        $prefix = 'SRV-'.now()->format('Ym').'-';
        $last = static::withTrashed()
            ->where('request_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('request_number');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

    public function canBeCompleted(): bool
    {
        return in_array($this->status, [self::STATUS_DISETUJUI, self::STATUS_SELESAI], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_REVISI => 'Perlu Revisi',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => 'Menunggu Persetujuan',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'border-emerald-200 bg-emerald-100 text-emerald-800',
            self::STATUS_DITOLAK => 'border-rose-200 bg-rose-100 text-rose-800',
            self::STATUS_REVISI => 'border-amber-200 bg-amber-100 text-amber-800',
            self::STATUS_SELESAI => 'border-sky-200 bg-sky-100 text-sky-800',
            self::STATUS_DIBATALKAN => 'border-slate-200 bg-slate-100 text-slate-600',
            default => 'border-amber-200 bg-amber-100 text-amber-800',
        };
    }

    public function priorityLabel(): string
    {
        return $this->priority === self::PRIORITY_MENDESAK ? 'Mendesak' : 'Normal';
    }

    public function priorityBadgeClass(): string
    {
        return $this->priority === self::PRIORITY_MENDESAK
            ? 'border-rose-200 bg-rose-100 text-rose-800'
            : 'border-slate-200 bg-slate-100 text-slate-600';
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIAJUKAN);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        // PJ Garasi melihat semua pengajuan; driver tidak mengakses modul ini.
        return $query;
    }
}
