<?php

declare(strict_types=1);

use App\Modules\Event\EventServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Gallery\GalleryServiceProvider;
use App\Modules\Planning\PlanningServiceProvider;
use App\Modules\User\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    FinanceServiceProvider::class,
    GalleryServiceProvider::class,
    PlanningServiceProvider::class,
    UserServiceProvider::class,
];
