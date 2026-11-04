<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportMessage extends Model
{
    protected $fillable = ['support_request_id', 'user_id', 'is_admin', 'body'];

    protected $casts = ['is_admin' => 'boolean'];
}
