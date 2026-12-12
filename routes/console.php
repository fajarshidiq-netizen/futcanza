<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservasi:batalkan-kedaluwarsa')->everyMinute();
