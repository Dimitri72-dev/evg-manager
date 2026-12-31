<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Modules\User\Actions\ChangePassword;
use App\Modules\User\Actions\LogIn;
use App\Modules\User\Http\Requests\ForgotPasswordRequest;
use App\Modules\User\Http\Requests\LoginRequest;
use App\Modules\User\Http\Requests\RegisterRequest;
use App\Modules\User\Http\Requests\ResetPasswordRequest;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Jobs\RegisterAccount;
use App\Modules\User\Jobs\SendPasswordLink;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Inscription, connexion et mot de passe oublie.
 */
final class AuthController
{
    /**
     * Demande de creation de compte. La reponse est identique si l'adresse est deja connue.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        RegisterAccount::dispatch($request->string('name')->toString(), $request->string('email')->toString());

        return new JsonResponse(['message' => __('account.link_sent')], 202);
    }

    /**
     * Demande de lien de reinitialisation. La reponse est identique si l'adresse est inconnue.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        SendPasswordLink::dispatch($request->string('email')->toString());

        return new JsonResponse(['message' => __('account.link_sent')], 202);
    }

    /**
     * Enregistre le mot de passe choisi, confirme l'adresse et connecte l'utilisateur.
     *
     * @throws ValidationException lien invalide ou expire
     */
    public function resetPassword(ResetPasswordRequest $request, ChangePassword $changePassword): UserResource
    {
        $account = null;

        $status = Password::reset(
            $request->safe()->only(['email', 'token', 'password']),
            function (User $user, string $password) use ($changePassword, &$account): void {
                // Le lien recu par email prouve que l'adresse appartient bien a l'utilisateur.
                $user->email_verified_at ??= now()->toImmutable();
                $changePassword->handle($user, $password);
                $account = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET || $account === null) {
            throw ValidationException::withMessages(['token' => __('account.invalid_link')]);
        }

        Auth::guard('web')->login($account);
        $request->session()->regenerate();

        return new UserResource($account);
    }

    /**
     * Connexion par email et mot de passe.
     */
    public function login(LoginRequest $request, LogIn $logIn): UserResource
    {
        $user = $logIn->handle(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->boolean('remember'),
            (string) $request->ip(),
        );
        // Empeche la fixation de session.
        $request->session()->regenerate();

        return new UserResource($user);
    }

    /**
     * Deconnexion.
     */
    public function logout(Request $request, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $audit->record(AuditAction::LoggedOut, $user);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /**
     * Compte connecte.
     */
    public function me(#[CurrentUser] User $user): UserResource
    {
        return new UserResource($user);
    }
}
