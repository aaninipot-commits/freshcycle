<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    public const CONDITIONS = ['Fresh', 'Slightly Ripe', 'Ripe', 'Overripe', 'Damaged', 'Spoiled'];

    protected $fillable = [
        'user_id', 'fruit_type_id', 'batch_no', 'quantity_received', 'quantity_remaining',
        'date_received', 'shelf_life_days', 'expected_spoilage_date', 'condition', 'unit',
    ];

    protected $casts = [
        'quantity_received' => 'float',
        'quantity_remaining' => 'float',
        'date_received' => 'date',
        'expected_spoilage_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fruitType()
    {
        return $this->belongsTo(FruitType::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function wasteRecords()
    {
        return $this->hasMany(WasteRecord::class);
    }

    public function conditionLogs()
    {
        return $this->hasMany(ConditionLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function label(): string
    {
        return '#'.str_pad((string) $this->batch_no, 3, '0', STR_PAD_LEFT);
    }

    public function daysLeft(): int
    {
        return days_between(today(), $this->expected_spoilage_date);
    }

    public function batchAge(): int
    {
        return max(0, days_between($this->date_received, today()));
    }

    public function conditionClass(): string
    {
        return match ($this->condition) {
            'Fresh' => 'c-fresh',
            'Slightly Ripe' => 'c-slight',
            'Ripe' => 'c-ripe',
            'Overripe' => 'c-over',
            'Damaged' => 'c-damaged',
            default => 'c-spoiled',
        };
    }

    public static function conditionClassFor(string $c): string
    {
        return (new self(['condition' => $c]))->conditionClass();
    }
}
