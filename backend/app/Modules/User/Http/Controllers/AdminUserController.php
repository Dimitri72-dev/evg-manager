<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Modules\User\Actions\SetAccountStatus;
use App\Modules\User\Http\Requests\AccountStatusRequest;
use App\Modules\User\Http\Requests\ListAccountsRequest;
use App\Modules\User\Http\Resources\AccountResource;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Gestion des comptes par les administrateurs.
 */
final class AdminUserController
{
    /**
     * Liste les comptes, du plus recent au plus ancien, avec recherche par nom ou email.
     */
    public function index(ListAccountsRequest $request): AnonymousResourceCollection
    {
        $search = $request->string('search')->trim()->toString();
        // Les jokers saisis sont recherches tels quels.
        $pattern = '%'.addcslashes($search, '%_\\').'%';

        return AccountResource::collection(
            User::query()
                ->when($search !== '', fn (Builder $query) => $query->whereLike('name', $pattern)->orWhereLike('email', $pattern))
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(25),
        );
    }

    /**
     * Active ou desactive un compte.
     *
     * L'identifiant est resolu ici, apres le controle du droit d'administrer.
     */
    public function update(AccountStatusRequest $request, string $user, #[CurrentUser] User $admin, SetAccountStatus $setStatus): AccountResource
    {
        $account = User::findOrFail($user);

        // Garantit aussi qu'il reste toujours un administrateur actif.
        if ($account->is($admin)) {
            throw new ConflictHttpException(__('account.own_status'));
        }

        $setStatus->handle($account, $request->boolean('disabled'), $admin);

        return new AccountResource($account);
    }
}
