<?php

declare(strict_types=1);

use App\Modules\Event\EventServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Gallery\GalleryServiceProvider;
use App\Modules\Planning\PlanningServiceProvider;
use App\Modules\User\UserServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\OpenApiServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    FinanceServiceProvider::class,
    GalleryServiceProvider::class,
    OpenApiServiceProvider::class,
    PlanningServiceProvider::class,
    UserServiceProvider::class,
];
