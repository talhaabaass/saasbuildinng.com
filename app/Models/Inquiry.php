<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'won', 'lost', 'spam'];

    protected $guarded = [];
}
