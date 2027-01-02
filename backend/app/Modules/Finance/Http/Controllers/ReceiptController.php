<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\SaveReceipt;
use App\Modules\Finance\Http\Requests\ReceiptRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Justificatif d'une depense, reserve aux organisateurs : il pourrait trahir une surprise.
 */
final class ReceiptController
{
    /**
     * Sert le fichier. Un PDF est toujours telecharge : il n'est pas recompose, donc pas ouvert dans la page.
     */
    public function show(Event $event, Expense $expense): BaseResponse
    {
        $path = $expense->receiptPath();
        $disk = Expense::receiptDisk();
        abort_unless($path !== null && $disk->exists($path), 404);
        $isPdf = $expense->receiptType() === 'pdf';

        return $disk->response($path, 'justificatif.'.$expense->receiptType(), [
            'Content-Type' => $isPdf ? 'application/pdf' : 'image/jpeg',
            // L'adresse reste la meme quand le justificatif est remplace.
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ], $isPdf ? 'attachment' : 'inline');
    }

    /**
     * Ajoute ou remplace le justificatif.
     */
    public function store(ReceiptRequest $request, Event $event, Expense $expense, #[CurrentUser] User $user, SaveReceipt $save): Response
    {
        $save->handle($event, $expense, $request->receipt(), $user);

        return response()->noContent();
    }

    /**
     * Retire le justificatif.
     */
    public function destroy(Event $event, Expense $expense, #[CurrentUser] User $user, SaveReceipt $save): Response
    {
        $save->handle($event, $expense, null, $user);

        return response()->noContent();
    }
}
