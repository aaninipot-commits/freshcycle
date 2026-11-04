<?php

namespace App\Support;

use Carbon\Carbon;

class Period
{
    public static function options(): array
    {
        return ['today' => 'Today', 'month' => 'This month', 'last_month' => 'Last month', '30' => 'Last 30 days', 'year' => 'This year'];
    }

    public static function key(?string $key): string
    {
        return array_key_exists((string) $key, self::options()) ? $key : 'month';
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function range(string $key): array
    {
        return match ($key) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            '30' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    /** Time buckets used by trend charts: weekly (or monthly for a year). */
    public static function buckets(string $key, Carbon $start, Carbon $end): array
    {
        $out = [];
        if ($key === 'today') {
            foreach ([['12–4 AM', 0], ['4–8 AM', 4], ['8 AM–12', 8], ['12–4 PM', 12], ['4–8 PM', 16], ['8 PM–12', 20]] as [$label, $h]) {
                $s = $start->copy()->setTime($h, 0);
                $out[] = ['label' => $label, 'start' => $s, 'end' => $s->copy()->addHours(4)->subSecond()];
            }

            return $out;
        }
        if ($key === 'year') {
            for ($m = 1; $m <= now()->month; $m++) {
                $s = Carbon::create(now()->year, $m, 1)->startOfMonth();
                $out[] = ['label' => $s->format('M'), 'start' => $s, 'end' => $s->copy()->endOfMonth()];
            }

            return $out;
        }
        $s = $start->copy();
        $i = 1;
        while ($s->lte($end) && $i <= 5) {
            $e = $s->copy()->addDays(6)->endOfDay();
            if ($e->gt($end)) {
                $e = $end->copy();
            }
            $out[] = ['label' => 'Week '.$i, 'start' => $s->copy(), 'end' => $e];
            $s = $s->copy()->addDays(7)->startOfDay();
            $i++;
        }

        return $out;
    }

    /** Text such as "Nov 1 – Nov 30, 2026" so people can see exactly which days a report covers. */
    public static function describe(string $key, Carbon $start, Carbon $end): string
    {
        if ($key === 'today') {
            return $start->format('M j, Y');
        }

        return $start->format('M j').' – '.$end->format('M j, Y');
    }
}
