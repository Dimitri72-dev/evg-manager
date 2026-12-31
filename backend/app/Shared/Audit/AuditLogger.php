<?php

declare(strict_types=1);

namespace App\Shared\Audit;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Seul point d'ecriture du journal d'audit.
 */
final readonly class AuditLogger
{
    /**
     * @param  Request  $request  requete courante, source de l'adresse IP
     */
    public function __construct(private Request $request) {}

    /**
     * Consigne une action.
     *
     * Ne jamais transmettre de mot de passe, de jeton ni d'adresse email dans $metadata.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(AuditAction $action, ?User $user = null, ?Model $subject = null, ?array $metadata = null, ?string $eventId = null): void
    {
        AuditLog::create([
            'user_id' => $user?->id,
            'event_id' => $eventId,
            'action' => $action,
            'subject_type' => $subject === null ? null : class_basename($subject),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            // Hors requete HTTP (file d'attente, commande), l'adresse n'a pas de sens.
            'ip' => $this->request->route() === null ? null : $this->request->ip(),
        ]);
    }
}
