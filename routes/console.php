<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\PedidoRetentionService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    app(PedidoRetentionService::class)->expireDrafts();
})->everyMinute()->name('expirar-borradores-pedido')->withoutOverlapping();
