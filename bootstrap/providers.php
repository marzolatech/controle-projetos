<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditoriaServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    AuditoriaServiceProvider::class,
];
