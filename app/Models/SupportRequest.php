<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportRequest extends Model
{
    public const CATEGORIES = ['Login problem', 'Wrong data', 'Bug or error', 'Other'];

    protected $fillable = ['user_id', 'category', 'subject', 'status', 'vendor_unread'];

    protected $casts = ['vendor_unread' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status);
    }
}
