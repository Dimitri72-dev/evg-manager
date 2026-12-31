<?php

declare(strict_types=1);

use App\Modules\Event\EventServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
];
