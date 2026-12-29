<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyCapacity extends Model
{
    protected $primaryKey = 'calendar_date';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'calendar_date',
        'max_events',
        'note',
    ];

    protected $casts = [
        'max_events' => 'integer',
    ];
}
