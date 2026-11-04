<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FruitType extends Model
{
    protected $fillable = ['name', 'default_shelf_life_days', 'default_unit', 'user_id'];

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Shared catalog types plus the vendor's own custom types. */
    public function scopeAvailableTo($q, User $user)
    {
        return $q->where(function ($w) use ($user) {
            $w->whereNull('user_id')->orWhere('user_id', $user->id);
        });
    }
}
