<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\ExpenseCategory;
use App\Modules\Finance\Enums\SplitMode;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Depense payee par un participant pour plusieurs.
 *
 * @property string $id
 * @property string $event_id
 * @property string $label
 * @property ExpenseCategory $category
 * @property int $amount_cents
 * @property CarbonImmutable $spent_on
 * @property string $paid_by_id
 * @property SplitMode $split_mode
 * @property string|null $description reservee aux organisateurs
 * @property string|null $receipt nom du fichier justificatif, reserve aux organisateurs
 * @property string|null $created_by_user_id
 */
#[Fillable(['label', 'category', 'amount_cents', 'spent_on', 'paid_by_id', 'split_mode', 'description'])]
class Expense extends Model
{
    use HasUuids;

    /**
     * Parts enregistrees. Vides pour une depense entre tous tant que les comptes sont ouverts.
     *
     * @return HasMany<ExpenseShare, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(ExpenseShare::class);
    }

    /**
     * Remplace les parts enregistrees.
     *
     * @param  array<string, int>  $shares  part de chaque participant, en centimes
     */
    public function replaceShares(array $shares): void
    {
        $this->shares()->delete();
        $this->shares()->createMany(array_map(
            fn (string $id, int $amount): array => ['event_id' => $this->event_id, 'participant_id' => $id, 'amount_cents' => $amount],
            array_keys($shares),
            $shares,
        ));
        $this->unsetRelation('shares');
    }

    /**
     * Espace de stockage des justificatifs : celui de la galerie, deja sauvegarde et efface avec l'evenement.
     */
    public static function receiptDisk(): Filesystem&FilesystemAdapter
    {
        return Storage::disk('gallery');
    }

    /**
     * Dossier des justificatifs d'un evenement.
     */
    public static function receiptDirectory(string $eventId): string
    {
        return "$eventId/receipts";
    }

    /**
     * Chemin du justificatif, null s'il n'y en a pas.
     */
    public function receiptPath(): ?string
    {
        return $this->receipt === null ? null : self::receiptDirectory($this->event_id)."/$this->receipt";
    }

    /**
     * Type du justificatif : "jpg", "pdf" ou null.
     */
    public function receiptType(): ?string
    {
        return $this->receipt === null ? null : pathinfo($this->receipt, PATHINFO_EXTENSION);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount_cents' => 'integer',
            'spent_on' => 'immutable_date',
            'split_mode' => SplitMode::class,
        ];
    }
}
