<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('mardis:daily-check')
    ->dailyAt('07:00')
    ->timezone(config('app.timezone', 'Asia/Manila'))
    ->withoutOverlapping();
