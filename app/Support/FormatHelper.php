<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class FormatHelper
{
    public static function rupiah(int|float|string|null $amount, bool $withSymbol = true): string
    {
        if ($amount === null || $amount === '') {
            return $withSymbol ? 'Rp 0' : '0';
        }

        $formatted = number_format((float) $amount, 0, ',', '.');

        return $withSymbol ? 'Rp ' . $formatted : $formatted;
    }

    public static function number(int|float|string|null $value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return number_format((float) $value, $decimals, ',', '.');
    }

    public static function date(CarbonInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $carbon->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y');
    }

    public static function dateTime(CarbonInterface|string|null $dateTime): string
    {
        if (! $dateTime) {
            return '-';
        }

        $carbon = $dateTime instanceof CarbonInterface ? $dateTime : Carbon::parse($dateTime);

        return $carbon->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y H:i');
    }
}
