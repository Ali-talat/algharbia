<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('بسم الله');
})->purpose('Display an inspiring quote');
