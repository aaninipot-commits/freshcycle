<?php

use Carbon\Carbon;

if (! function_exists('days_between')) {
    /** Whole days from $from to $to (negative if $to is earlier). */
    function days_between($from, $to): int
    {
        $a = Carbon::parse($from)->startOfDay()->timestamp;
        $b = Carbon::parse($to)->startOfDay()->timestamp;

        return (int) round(($b - $a) / 86400);
    }
}

if (! function_exists('fmt_kg')) {
    function fmt_kg($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') ?: '0';
    }
}

if (! function_exists('fmt_days')) {
    function fmt_days(int $d): string
    {
        if ($d < 0) {
            return 'Overdue';
        }
        if ($d === 0) {
            return 'Today';
        }

        return $d === 1 ? '1 day' : $d.' days';
    }
}

if (! function_exists('setting')) {
    function setting(string $name, $default = null)
    {
        return \App\Models\Setting::get($name, $default);
    }
}

if (! function_exists('fmt_qty')) {
    /** "12 kg", "5 pcs", "1 bundle" */
    function fmt_qty($qty, ?string $unit = 'kg'): string
    {
        return \App\Support\Units::format($qty, $unit ?: 'kg');
    }
}

if (! function_exists('fmt_totals')) {
    /** Totals per unit, for example "2 kg · 5 pcs" */
    function fmt_totals(iterable $totals): string
    {
        return \App\Support\Units::formatTotals($totals);
    }
}
