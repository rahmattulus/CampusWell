<?php

use App\Services\TicketLifecycleService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tickets:expire', function (TicketLifecycleService $lifecycle) {
    $count = $lifecycle->expireStaleTickets();
    $this->info("Tiket kedaluwarsa diperbarui: {$count}");
})->purpose('Tandai tiket konsultasi yang melewati batas waktu menjadi expired');

Schedule::command('tickets:expire')->everyFiveMinutes();
