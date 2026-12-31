<?php

declare(strict_types=1);

use App\Modules\Event\EventServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Planning\PlanningServiceProvider;
use App\Modules\User\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    FinanceServiceProvider::class,
    PlanningServiceProvider::class,
    UserServiceProvider::class,
];
