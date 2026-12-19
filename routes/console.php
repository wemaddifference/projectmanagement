<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('projecthub:remind')->dailyAt('08:00');
