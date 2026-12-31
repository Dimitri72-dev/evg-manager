<?php

declare(strict_types=1);

use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [AuditLog::class]])->daily();
Schedule::command('auth:clear-resets')->daily();
