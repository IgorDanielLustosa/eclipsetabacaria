<?php

use Illuminate\Support\Facades\Schedule;

// Requer cron no hPanel: * * * * * php /home/u626313648/domains/eclipsetabacaria.com.br/laravel/artisan schedule:run
Schedule::command('audit:verify')->dailyAt('03:00');
Schedule::command('auth:clear-resets')->hourly();
