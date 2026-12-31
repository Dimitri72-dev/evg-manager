<?php

declare(strict_types=1);

use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Poll\Actions\CountAnonymousPolls;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [AuditLog::class, MemberInvitation::class]])->daily();
Schedule::command('auth:clear-resets')->daily();
// Efface les votes nominatifs des sondages anonymes clos, meme si personne n'en consulte les resultats.
Schedule::call(fn () => app(CountAnonymousPolls::class)->handle())->hourly()->name('count-anonymous-polls');
