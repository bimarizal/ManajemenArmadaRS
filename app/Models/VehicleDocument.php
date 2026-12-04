<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class VehicleDocument extends Model
{
    use LogsActivity, SoftDeletes;

    public const TYPE_STNK = 'stnk';

    public const TYPE_PAJAK = 'pajak';

    public const TYPE_KIR = 'kir';

    public const TYPE_ASURANSI = 'asuransi';

    public const TYPE_LAINNYA = 'lainnya';

    protected $fillable = [
        'vehicle_id',
        'document_type',
        'document_number',
        'issuer',
        'issued_date',
        'expired_date',
        'cost',
        'file_path',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expired_date' => 'date',
            'cost' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['vehicle_id', 'document_type', 'expired_date', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('document');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_STNK => 'STNK',
            self::TYPE_PAJAK => 'Pajak Kendaraan',
            self::TYPE_KIR => 'KIR',
            self::TYPE_ASURANSI => 'Asuransi',
            self::TYPE_LAINNYA => 'Lainnya',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->document_type] ?? ucfirst($this->document_type);
    }

    public function daysUntilExpiry(): int
    {
        return (int) Carbon::today()->diffInDays($this->expired_date, false);
    }

    public function isExpired(): bool
    {
        return $this->expired_date && $this->expired_date->isPast();
    }

    public function expiryBadgeClass(): string
    {
        $days = $this->daysUntilExpiry();

        return match (true) {
            $days < 0 => 'border-rose-200 bg-rose-100 text-rose-800',
            $days <= 14 => 'border-orange-200 bg-orange-100 text-orange-800',
            $days <= 60 => 'border-amber-200 bg-amber-100 text-amber-800',
            default => 'border-emerald-200 bg-emerald-100 text-emerald-800',
        };
    }

    public function expiryLabel(): string
    {
        $days = $this->daysUntilExpiry();

        return match (true) {
            $days < 0 => 'Lewat '.abs($days).' hari',
            $days === 0 => 'Jatuh tempo hari ini',
            default => $days.' hari lagi',
        };
    }

    /**
     * URL unduhan berkas dokumen.
     *
     * Berkas disimpan di disk privat sehingga tidak punya URL langsung;
     * tautan diarahkan ke route ber-otorisasi yang memeriksa izin.
     */
    public function fileUrl(): ?string
    {
        return $this->file_path
            ? route('documents.download', $this)
            : null;
    }

    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('expired_date', '<=', Carbon::today()->addDays($days))
            ->whereDate('expired_date', '>=', Carbon::today());
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereDate('expired_date', '<', Carbon::today());
    }
}
