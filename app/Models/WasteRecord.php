<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WasteRecord extends Model
{
    public const REASONS = ['Overripe', 'Bruised / moldy', 'Damaged in storage', 'Other'];

    protected $fillable = ['user_id', 'batch_id', 'quantity_kg', 'remaining_after', 'reason', 'wasted_at'];

    protected $casts = ['quantity_kg' => 'float', 'remaining_after' => 'float', 'wasted_at' => 'datetime'];

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }
}
