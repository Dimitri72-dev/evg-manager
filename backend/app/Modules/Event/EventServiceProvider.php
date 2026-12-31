<?php

declare(strict_types=1);

namespace App\Modules\Event;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\User\Events\AccountDeletionRequested;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as EventBus;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Isolation des evenements et liens avec le module User.
 */
class EventServiceProvider extends ServiceProvider
{
    /**
     * Enregistre la liaison de route et les reactions a la suppression d'un compte.
     */
    public function boot(): void
    {
        Route::bind('event', $this->resolveEvent(...));

        // Un evenement ne peut pas rester sans organisateur principal.
        EventBus::listen(function (AccountDeletionRequested $request): void {
            if (EventMember::where('user_id', $request->user->id)->where('role', EventRole::Owner)->exists()) {
                throw new ConflictHttpException(__('event.account_owns_events'));
            }
        });

        User::deleting(function (User $user): void {
            EventMember::where('user_id', $user->id)->where('role', '!=', EventRole::Owner)->delete();
            MemberInvitation::where('email', $user->email)->delete();
        });
    }

    /**
     * Charge l'evenement d'une route uniquement a travers l'appartenance de l'utilisateur connecte.
     *
     * Toute route contenant {event} est donc isolee, y compris si elle oublie son controle d'acces.
     * Un evenement interdit et un evenement inexistant sont indiscernables.
     *
     * @throws ModelNotFoundException<Event>
     */
    private function resolveEvent(string $id): Event
    {
        $user = Auth::user();

        if (! $user instanceof User || ! Str::isUuid($id)) {
            throw (new ModelNotFoundException)->setModel(Event::class);
        }

        return Event::organizedBy($user)->findOrFail($id);
    }
}
