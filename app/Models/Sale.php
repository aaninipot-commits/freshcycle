<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = ['user_id', 'batch_id', 'quantity_kg', 'remaining_after', 'sold_at'];

    protected $casts = ['quantity_kg' => 'float', 'remaining_after' => 'float', 'sold_at' => 'datetime'];

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }
}
