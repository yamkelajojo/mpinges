<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('mpinge:status', function () {
    $this->info("Mpinge's Fashion Boutique is ready.");
})->purpose('Show the boutique application status');
