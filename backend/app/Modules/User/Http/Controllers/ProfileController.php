<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Modules\User\Actions\ChangePassword;
use App\Modules\User\Actions\DeleteAccount;
use App\Modules\User\Http\Requests\DeleteAccountRequest;
use App\Modules\User\Http\Requests\UpdateProfileRequest;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Gestion de son propre compte.
 */
final class ProfileController
{
    /**
     * Modifie le nom ou le mot de passe.
     */
    public function update(UpdateProfileRequest $request, #[CurrentUser] User $user, ChangePassword $changePassword): UserResource
    {
        if ($request->has('name')) {
            $user->update($request->safe()->only('name'));
        }

        if ($request->has('password')) {
            $changePassword->handle($user, $request->string('password')->toString());
            // Les autres sessions sont fermees, celle-ci est rouverte.
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return new UserResource($user);
    }

    /**
     * Supprime le compte.
     */
    public function destroy(DeleteAccountRequest $request, #[CurrentUser] User $user, DeleteAccount $deleteAccount): Response
    {
        $deleteAccount->ensureAllowed($user);

        // Deconnexion avant suppression : elle ecrit encore sur le compte.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $deleteAccount->handle($user);

        return response()->noContent();
    }
}
