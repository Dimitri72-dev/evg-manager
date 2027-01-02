<?php

declare(strict_types=1);

namespace App\Modules\Contact\Http\Controllers;

use App\Modules\Contact\Http\Requests\ContactRequest;
use App\Modules\Contact\Models\Contact;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use App\Shared\Visibility\Visibility;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Contacts utiles d'un evenement.
 */
final class ContactController
{
    private const MAX_PER_EVENT = 50;

    /**
     * Liste tous les contacts, pour les organisateurs.
     */
    public function index(Event $event): JsonResponse
    {
        return response()->json(['data' => $event->contacts()->orderBy('name')->orderBy('id')->get()->map($this->present(...))]);
    }

    /**
     * Liste les contacts que le participant peut voir.
     */
    public function guest(Request $request): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);

        return response()->json(['data' => Contact::where('event_id', $participant->event_id)
            ->whereIn('visibility', Visibility::visibleTo($participant->is_honoree))
            ->orderBy('name')->orderBy('id')->get()
            ->map(fn (Contact $contact): array => $contact->only(['id', 'name', 'role', 'phone', 'email']))]);
    }

    /**
     * Ajoute un contact.
     */
    public function store(ContactRequest $request, Event $event): JsonResponse
    {
        if ($event->contacts()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('contact.too_many'));
        }

        return response()->json(['data' => $this->present($event->contacts()->create($request->contactData()))], 201);
    }

    /**
     * Remplace une fiche.
     */
    public function update(ContactRequest $request, Event $event, Contact $contact): JsonResponse
    {
        $contact->update($request->contactData());

        return response()->json(['data' => $this->present($contact)]);
    }

    /**
     * Supprime un contact.
     */
    public function destroy(Event $event, Contact $contact, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $contact->delete();
        $audit->record(AuditAction::ContactDeleted, $user, $contact, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Champs exposes aux organisateurs.
     *
     * @return array<string, mixed>
     */
    private function present(Contact $contact): array
    {
        return $contact->only(['id', 'name', 'role', 'phone', 'email', 'visibility']);
    }
}
