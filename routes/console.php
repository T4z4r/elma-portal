<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('Build a reliable operations portal.');
})->purpose('Display an inspiring quote');
