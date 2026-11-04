<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = ['user_id', 'type', 'message', 'link', 'dedupe_key', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function iconClass(): string
    {
        return match ($this->type) {
            'critical' => 'n-red',
            'warning' => 'n-yellow',
            'report' => 'n-green',
            default => 'n-orange',
        };
    }

    public function icon(): string
    {
        return match ($this->type) {
            'critical' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-clock-fill',
            'support' => 'bi-chat-dots-fill',
            'report' => 'bi-file-earmark-bar-graph-fill',
            'user' => 'bi-person-plus-fill',
            default => 'bi-bell-fill',
        };
    }

    /** Send a notification to every admin who has the given setting switched on. */
    public static function toAdmins(string $type, string $message, ?string $link, string $settingKey): void
    {
        if (Setting::get($settingKey, '1') !== '1') {
            return;
        }
        foreach (User::where('role', 'admin')->get() as $admin) {
            static::create(['user_id' => $admin->id, 'type' => $type, 'message' => $message, 'link' => $link]);
        }
    }
}
