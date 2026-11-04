<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConditionLog extends Model
{
    protected $fillable = ['batch_id', 'condition', 'note'];
}
