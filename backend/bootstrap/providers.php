<?php

declare(strict_types=1);

use App\Modules\Event\EventServiceProvider;
use App\Modules\User\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    UserServiceProvider::class,
];
