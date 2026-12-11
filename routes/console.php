<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:task')->daily()->withoutOverlapping();
Schedule::command('send:anniversaryMail')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('employee:suspend-deboarded')->daily()->withoutOverlapping();
