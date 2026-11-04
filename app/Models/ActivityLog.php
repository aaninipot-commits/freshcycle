<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'user_name', 'role', 'action'];

    public static function record(?User $user, string $action, ?string $name = null, ?string $role = null): void
    {
        static::create([
            'user_id' => $user?->id,
            'user_name' => $name ?? ($user->name ?? 'System'),
            'role' => $role ?? ($user->role ?? 'system'),
            'action' => $action,
        ]);
    }
}
