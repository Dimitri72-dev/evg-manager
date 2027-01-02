<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\Expense;
use App\Modules\Gallery\Actions\ConvertPhoto;
use App\Modules\Gallery\Enums\PhotoSize;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Ajoute, remplace ou retire le justificatif d'une depense.
 */
final readonly class SaveReceipt
{
    public function __construct(
        private AccountsLock $lock,
        private ConvertPhoto $convert,
        private AuditLogger $audit,
    ) {}

    /**
     * Enregistre le fichier a la place du precedent ; null le retire.
     *
     * @throws ConflictHttpException comptes clos ou place insuffisante
     * @throws ValidationException image illisible
     */
    public function handle(Event $event, Expense $expense, ?UploadedFile $file, User $author): void
    {
        $disk = Expense::receiptDisk();
        $directory = Expense::receiptDirectory($event->id);
        [$name, $content] = $file === null ? [null, ''] : $this->read($file);

        $previous = $this->lock->whileOpen($event, function (Event $event) use ($expense, $author, $disk, $directory, $name, $content): ?string {
            $expense->refresh();
            $previous = $expense->receiptPath();

            if ($name !== null) {
                // Sous verrou : des envois simultanes ne doivent pas depasser la limite.
                $used = array_sum(array_map($disk->size(...), array_diff($disk->files($directory), [$previous])));

                if ($used + strlen($content) > config()->integer('evg.receipts_max_mb') * 1_000_000) {
                    throw new ConflictHttpException(__('finance.receipt.full'));
                }
                $disk->put("$directory/$name", $content);
            }
            $expense->forceFill(['receipt' => $name])->save();
            $this->audit->record(AuditAction::ExpenseUpdated, $author, $expense, ['receipt' => $name !== null], $event->id);

            return $previous;
        });

        // Une fois la base a jour : en cas d'echec avant, l'ancien justificatif reste.
        if ($previous !== null) {
            $disk->delete($previous);
        }
    }

    /**
     * Nom et contenu a enregistrer. Une photo est recompressee, sans ses metadonnees ; un PDF est garde tel quel.
     *
     * @return array{string, string}
     */
    private function read(UploadedFile $file): array
    {
        if ($file->getMimeType() === 'application/pdf') {
            return [Str::uuid7().'.pdf', $file->getContent()];
        }

        try {
            return [Str::uuid7().'.jpg', $this->convert->handle($file->getPathname())['files'][PhotoSize::Full->value]];
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['receipt' => $exception->validator->errors()->first()]);
        }
    }
}
