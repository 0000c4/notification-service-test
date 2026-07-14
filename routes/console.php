<?php

use App\Console\Commands\RetryFailedNotifications;
use Illuminate\Support\Facades\Schedule;

Schedule::command(RetryFailedNotifications::class)->everyMinute();
