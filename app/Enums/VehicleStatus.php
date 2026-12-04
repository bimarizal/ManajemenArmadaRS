<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case TERSEDIA = 'tersedia';
    case SEDANG_DIPAKAI = 'sedang_dipakai';
    case DALAM_SERVIS = 'dalam_servis';
    case RUSAK = 'rusak';
    case NONAKTIF = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::TERSEDIA => 'Tersedia',
            self::SEDANG_DIPAKAI => 'Sedang Dipakai',
            self::DALAM_SERVIS => 'Dalam Servis',
            self::RUSAK => 'Rusak / Tidak Layak Jalan',
            self::NONAKTIF => 'Nonaktif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::TERSEDIA => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::SEDANG_DIPAKAI => 'bg-sky-100 text-sky-800 border-sky-200',
            self::DALAM_SERVIS => 'bg-amber-100 text-amber-800 border-amber-200',
            self::RUSAK => 'bg-rose-100 text-rose-800 border-rose-200',
            self::NONAKTIF => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [
            $status->value => $status->label(),
        ])->all();
    }
}
