<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['name', 'value'];

    public static function get(string $name, $default = null)
    {
        $s = static::where('name', $name)->first();

        return $s ? $s->value : $default;
    }

    public static function put(string $name, $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => (string) $value]);
    }
}
