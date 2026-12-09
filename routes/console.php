<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sla:escalate')->everyMinute()->withoutOverlapping();
