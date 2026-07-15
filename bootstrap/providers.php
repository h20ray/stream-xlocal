<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Modules\Radio\Providers\RadioServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    RadioServiceProvider::class,
];
