<?php

declare(strict_types=1);

use App\Modules\Event\Models\MemberInvitation;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [AuditLog::class, MemberInvitation::class]])->daily();
Schedule::command('auth:clear-resets')->daily();
