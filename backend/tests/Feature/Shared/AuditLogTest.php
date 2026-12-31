<?php

declare(strict_types=1);

use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\Artisan;

it('purge les entrees au-dela de la duree de conservation', function (): void {
    config(['evg.audit_retention_days' => 30]);
    app(AuditLogger::class)->record(AuditAction::LoginFailed);
    $this->travel(31)->days();
    app(AuditLogger::class)->record(AuditAction::LoggedOut);

    Artisan::call('model:prune', ['--model' => [AuditLog::class]]);

    expect(AuditLog::sole()->action)->toBe(AuditAction::LoggedOut);
});
