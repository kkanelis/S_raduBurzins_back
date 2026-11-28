<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('calendar:send-reminders')
    ->dailyAt('18:00')
    ->withoutOverlapping();
