<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bids:end-expired')->everyMinute();
Schedule::command('otp:cleanup')->hourly();
Schedule::command('trust:update')->daily();
