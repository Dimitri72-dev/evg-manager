<?php

declare(strict_types=1);

use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Finance\Actions\CleanReceipts;
use App\Modules\Gallery\Actions\CleanGallery;
use App\Modules\Participant\Actions\SendReminders;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\Participant\Models\JoinRequest;
use App\Modules\Poll\Actions\CountAnonymousPolls;
use App\Modules\Privacy\Actions\PurgeExpiredData;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [AuditLog::class, MemberInvitation::class, JoinLink::class, JoinRequest::class]])->daily();
Schedule::call(fn () => app(CleanGallery::class)->handle())->daily()->name('clean-gallery');
Schedule::call(fn () => app(CleanReceipts::class)->handle())->daily()->name('clean-receipts');
// En journee : cette tache envoie des emails d'avertissement.
Schedule::call(fn () => app(PurgeExpiredData::class)->handle())->dailyAt('10:00')->name('purge-expired-data')->withoutOverlapping();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('queue:prune-failed', ['--hours' => 720])->daily();
// Efface les votes nominatifs des sondages anonymes clos, meme si personne n'en consulte les resultats.
Schedule::call(fn () => app(CountAnonymousPolls::class)->handle())->hourly()->name('count-anonymous-polls');

Artisan::command('evg:reminders', function (SendReminders $reminders): void {
    $this->info($reminders->handle().' rappel(s) mis en file d\'attente.');
})->purpose('Envoie aux participants les rappels dus');
Schedule::command('evg:reminders')->hourly()->withoutOverlapping();
