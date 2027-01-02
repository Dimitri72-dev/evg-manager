<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Http\Controllers;

use App\Modules\Event\Http\Resources\EventResource;
use App\Modules\Event\Models\Event;
use Illuminate\Http\JsonResponse;

/**
 * Regles de conservation : information publique et prolongation.
 */
final class PrivacyController
{
    /**
     * Reglages repris par la page de confidentialite, pour qu'elle dise vrai sur chaque installation.
     */
    public function show(): JsonResponse
    {
        return response()->json(['data' => [
            'controller' => config('evg.privacy_controller') ?: null,
            'contact' => config('evg.privacy_contact') ?: null,
            'event_retention_days' => config()->integer('evg.event_retention_days'),
            'purge_notice_days' => Event::PURGE_NOTICE_DAYS,
            'audit_retention_days' => config()->integer('evg.audit_retention_days'),
            'access_link_days' => config()->integer('evg.access_link_days'),
        ]]);
    }

    /**
     * Conserve l'evenement pour une nouvelle duree complete, a partir d'aujourd'hui.
     */
    public function extend(Event $event): EventResource
    {
        $event->update([
            'retention_until' => now()->addDays(config()->integer('evg.event_retention_days')),
            'purge_notified_at' => null,
        ]);

        return new EventResource($event);
    }
}
