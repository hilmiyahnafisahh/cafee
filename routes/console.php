<?php

use Illuminate\Support\Facades\Schedule;

// Hosting: tambahkan cron "* * * * * php /path/artisan schedule:run".
// Tanpa cron, pesanan kedaluwarsa juga dibersihkan saat panel dibuka (lihat AppServiceProvider).
Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();
