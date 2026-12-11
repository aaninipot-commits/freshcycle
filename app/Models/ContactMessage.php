<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message sent from the landing page by someone who may not be able to log in. */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'category', 'message', 'status'];
}
