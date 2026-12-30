<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyEvent extends Model
{
    protected $fillable = ['day', 'event', 'channel', 'total'];

    protected $casts = [
        'day' => 'date',
        'total' => 'integer',
    ];
}
