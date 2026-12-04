<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Kunci rekap BBM bulanan.
 *
 * Selama sebuah periode (YYYY-MM) terkunci, verifikasi dan koreksi BBM
 * pada periode tersebut ditolak agar angka rekap tidak berubah.
 */
class FuelPeriodLock extends Model
{
    protected $fillable = ['period', 'locked_by', 'locked_at', 'note'];

    protected function casts(): array
    {
        return [
            'locked_at' => 'datetime',
        ];
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public static function isLocked(string $period): bool
    {
        return Cache::remember(
            'fuel.lock.'.$period,
            now()->addMinutes(10),
            fn () => static::query()->where('period', $period)->exists()
        );
    }

    public static function lockPeriod(string $period, ?User $user, ?string $note = null): self
    {
        $lock = static::query()->updateOrCreate(
            ['period' => $period],
            ['locked_by' => $user?->id, 'locked_at' => now(), 'note' => $note]
        );

        Cache::forget('fuel.lock.'.$period);

        return $lock;
    }

    public static function unlockPeriod(string $period): void
    {
        static::query()->where('period', $period)->delete();
        Cache::forget('fuel.lock.'.$period);
    }

    /**
     * Label periode ramah: "Desember 2026".
     */
    public function periodLabel(): string
    {
        return Carbon::createFromFormat('Y-m', $this->period)->translatedFormat('F Y');
    }

    public function scopeForPeriod(Builder $query, string $period): Builder
    {
        return $query->where('period', $period);
    }
}
