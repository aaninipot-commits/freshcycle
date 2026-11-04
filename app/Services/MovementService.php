<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Sale;
use App\Models\User;
use App\Models\WasteRecord;
use Illuminate\Support\Collection;

class MovementService
{
    /**
     * Every stock movement of a vendor (received, sold, wasted), newest first.
     *
     * @param  string|null  $type  received | sold | wasted
     */
    public static function events(User $u, ?string $type = null, ?string $q = null): Collection
    {
        $rows = collect();
        $q = $q ? trim($q) : null;
        $match = fn (string $fruit) => ! $q || stripos($fruit, $q) !== false;

        if (! $type || $type === 'received') {
            foreach (Batch::with('fruitType')->where('user_id', $u->id)->get() as $b) {
                if ($match($b->fruitType->name)) {
                    $rows->push(['at' => $b->date_received->copy()->startOfDay(), 'has_time' => false, 'fruit' => $b->fruitType->name,
                        'batch' => $b->label(), 'unit' => $b->unit, 'type' => 'Received', 'qty' => (float) $b->quantity_received, 'balance' => (float) $b->quantity_received]);
                }
            }
        }
        if (! $type || $type === 'sold') {
            foreach (Sale::with('batch.fruitType')->where('user_id', $u->id)->get() as $s) {
                if ($match($s->batch->fruitType->name)) {
                    $rows->push(['at' => $s->sold_at, 'has_time' => true, 'fruit' => $s->batch->fruitType->name,
                        'batch' => $s->batch->label(), 'unit' => $s->batch->unit, 'type' => 'Sold', 'qty' => (float) $s->quantity_kg, 'balance' => (float) $s->remaining_after]);
                }
            }
        }
        if (! $type || $type === 'wasted') {
            foreach (WasteRecord::with('batch.fruitType')->where('user_id', $u->id)->get() as $w) {
                if ($match($w->batch->fruitType->name)) {
                    $rows->push(['at' => $w->wasted_at, 'has_time' => true, 'fruit' => $w->batch->fruitType->name,
                        'batch' => $w->batch->label(), 'unit' => $w->batch->unit, 'type' => 'Wasted', 'qty' => (float) $w->quantity_kg, 'balance' => (float) $w->remaining_after]);
                }
            }
        }

        return $rows->sortByDesc(fn ($r) => $r['at']->timestamp)->values();
    }
}
