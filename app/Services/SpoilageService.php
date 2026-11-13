<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Batch;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Models\WasteRecord;
use App\Models\ConditionLog;

class SpoilageService
{
    public const ORDER = ['Low' => 0, 'Moderate' => 1, 'High' => 2, 'Critical' => 3];

    public static function level(Batch $b, int $warn, int $critical): string
    {
        if ($b->condition === 'Spoiled') {
            return 'Critical';
        }
        $d = $b->daysLeft();
        if ($d <= $critical) {
            $level = 'Critical';
        } elseif ($d <= $warn) {
            $level = 'High';
        } elseif ($d <= $warn + 2) {
            $level = 'Moderate';
        } else {
            $level = 'Low';
        }
        $min = match ($b->condition) {
            'Overripe', 'Damaged' => $d <= $warn ? 'Critical' : 'High',
            'Ripe' => 'Moderate',
            default => 'Low',
        };

        return self::ORDER[$min] > self::ORDER[$level] ? $min : $level;
    }

        /** Order of the conditions: a fruit's condition only moves forward, never back to "fresher". */
        public const RANK = ['Fresh' => 0, 'Slightly Ripe' => 1, 'Ripe' => 2, 'Overripe' => 3, 'Damaged' => 3, 'Spoiled' => 4];

        /** The condition a batch should have today, based on how much of its shelf life has passed. */
        public static function targetCondition(Batch $b): string
        {
            $d = $b->daysLeft();
            if ($d < 0) {
                return 'Spoiled';
            }
            if ($d === 0) {
                return 'Overripe';
            }
            $shelf = max(1, (int) $b->shelf_life_days);
            $r = max(0, ($shelf - $d) / $shelf);
    
            return match (true) {
                $r >= 0.9 => 'Overripe',
                $r >= 0.65 => 'Ripe',
                $r >= 0.35 => 'Slightly Ripe',
                default => 'Fresh',
            };
        }
    
        /** Moves the batch's condition forward when the fruit has aged. Returns true when it changed. */
        public static function ageBatch(Batch $b): bool
        {
            if ($b->quantity_remaining <= 0) {
                return false;
            }
            $target = self::targetCondition($b);
            if ((self::RANK[$target] ?? 0) <= (self::RANK[$b->condition] ?? 0)) {
                return false;
            }
            $b->condition = $target;
            $b->save();
            ConditionLog::create(['batch_id' => $b->id, 'condition' => $target, 'note' => 'Updated automatically as the fruit aged']);
    
            return true;
        }
    
        public static function ageConditions(User $u): void
        {
            foreach (Batch::where('user_id', $u->id)->where('quantity_remaining', '>', 0)->get() as $b) {
                self::ageBatch($b);
            }
        }

    public static function stock(User $u)
    {
        $batches = Batch::with('fruitType')->where('user_id', $u->id)->where('quantity_remaining', '>', 0)->get();
        foreach ($batches as $b) {
            self::ageBatch($b);
            $b->risk = self::level($b, (int) $u->warn_days, (int) $u->critical_days);
        }

        return $batches;
    }

    public static function reason(Batch $b): string
    {
        $d = $b->daysLeft();

        return match (true) {
            $b->condition === 'Spoiled' => 'Already spoiled, remove from stock',
            $b->condition === 'Damaged' => 'Bruised skin, high mold risk',
            $b->condition === 'Overripe' => 'Overripe, sell today',
            $d < 0 => 'Past its spoilage date',
            $d === 0 => 'Spoils today',
            $d === 1 => 'Spoils in 1 day',
            default => 'Spoils in '.$d.' days',
        };
    }

    public static function sync(User $u): void
    {
        if (! $u->notify_spoilage) {
            return;
        }
        foreach (self::stock($u) as $b) {
            if (! in_array($b->risk, ['Critical', 'High', 'Moderate'], true)) {
                continue;
            }
            $d = $b->daysLeft();
            $name = $b->fruitType->name.' — Batch '.$b->label();
            $msg = match (true) {
                $b->condition === 'Spoiled' => $name.' is spoiled',
                $b->condition === 'Damaged' => $name.' is damaged, high mold risk',
                $b->condition === 'Overripe' => $name.' is overripe, sell it today',
                $d < 0 => $name.' is past its spoilage date',
                $d === 0 => $name.' spoils today',
                $d === 1 => $name.' spoils in 1 day',
                default => $name.' spoils in '.$d.' days',
            };
            $key = 'spoil:'.$b->id.':'.$b->risk.':'.$b->condition.':'.$d;
            AppNotification::firstOrCreate(
                ['user_id' => $u->id, 'dedupe_key' => $key],
                [
                    'type' => in_array($b->risk, ['Critical', 'High'], true) ? 'critical' : 'warning',
                    'message' => $msg,
                    'link' => route('vendor.alerts', [], false),
                ]
            );
        }
    }

    public static function priority(User $u)
    {
        $stock = self::stock($u)->filter(fn ($b) => $b->condition !== 'Spoiled');
        $sold7 = Sale::where('user_id', $u->id)->where('sold_at', '>=', now()->subDays(7))
            ->selectRaw('batch_id, SUM(quantity_kg) as kg')->groupBy('batch_id')->pluck('kg', 'batch_id');
        $weights = ['Fresh' => 0, 'Slightly Ripe' => 1, 'Ripe' => 2, 'Overripe' => 4, 'Damaged' => 4];

        foreach ($stock as $b) {
            $d = max(0, $b->daysLeft());
            $age = $b->batchAge();
            $sold = (float) ($sold7[$b->id] ?? 0);
            $rem = (float) $b->quantity_remaining;
            $ratio = ($rem + $sold) > 0 ? $sold / ($rem + $sold) : 0;
            $slow = $ratio < 0.3 && $age >= 2;
            $b->slow = $slow;
            $b->score = (10 - min($d, 10)) * 4 + ($weights[$b->condition] ?? 0) * 5 + min($age, 14) + ($slow ? 4 : 0) + min($rem / 10, 3);
        }

        return $stock->sortByDesc('score')->values();
    }

    public static function summaries(User $u): void
    {
        if ($u->notify_sales) {
            $y = today()->subDay();
            $sales = Sale::with('batch')->where('user_id', $u->id)->whereDate('sold_at', $y)->get();
            if ($sales->count() > 0) {
                $totals = $sales->groupBy(fn ($s) => $s->batch->unit)->map(fn ($g) => (float) $g->sum('quantity_kg'));
                AppNotification::firstOrCreate(
                    ['user_id' => $u->id, 'dedupe_key' => 'daily:'.$y->toDateString()],
                    ['type' => 'report', 'message' => 'Yesterday you sold '.fmt_totals($totals).' in '.$sales->count().' sale'.($sales->count() === 1 ? '' : 's'), 'link' => route('vendor.sales', [], false)]
                );
            }
        }
        if ($u->notify_waste) {
            $from = today()->startOfWeek()->subWeek();
            $to = today()->startOfWeek()->subDay()->endOfDay();
            $records = WasteRecord::with('batch')->where('user_id', $u->id)->whereBetween('wasted_at', [$from, $to])->get();
            $totals = $records->groupBy(fn ($w) => $w->batch->unit)->map(fn ($g) => (float) $g->sum('quantity_kg'));
            AppNotification::firstOrCreate(
                ['user_id' => $u->id, 'dedupe_key' => 'weekly:'.$from->toDateString()],
                ['type' => 'report', 'message' => $records->isEmpty() ? 'Your weekly waste report is ready: no waste last week. Great job!' : 'Your weekly waste report is ready: '.fmt_totals($totals).' wasted last week', 'link' => route('vendor.reports', [], false)]
            );
        }
    }

    public static function adminSummary(User $admin): void
    {
        if (Setting::get('admin_notify_weekly', '0') !== '1') {
            return;
        }
        $from = today()->startOfWeek()->subWeek();
        $to = today()->startOfWeek()->subDay()->endOfDay();
        $newVendors = User::vendors()->whereBetween('created_at', [$from, $to])->count();
        $batches = Batch::whereBetween('created_at', [$from, $to])->count();
        $waste = WasteRecord::whereBetween('wasted_at', [$from, $to])->count();

        AppNotification::firstOrCreate(
            ['user_id' => $admin->id, 'dedupe_key' => 'platform-weekly:'.$from->toDateString()],
            ['type' => 'report', 'message' => 'Weekly platform report: '.$newVendors.' new vendor'.($newVendors === 1 ? '' : 's').', '.$batches.' batch'.($batches === 1 ? '' : 'es').' recorded, '.$waste.' waste record'.($waste === 1 ? '' : 's'), 'link' => route('admin.reports', [], false)]
        );
    }
}
