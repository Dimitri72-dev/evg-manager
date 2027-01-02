<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Envoi d'un justificatif.
 */
final class ReceiptRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        // Type lu dans le contenu, et non dans le nom du fichier.
        return ['receipt' => ['bail', 'required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:10240']];
    }

    /**
     * Messages propres a ce formulaire.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receipt.mimetypes' => __('finance.receipt.wrong_type'),
            'receipt.max' => __('finance.receipt.too_heavy'),
            'receipt.uploaded' => __('finance.receipt.too_heavy'),
        ];
    }

    /**
     * Fichier recu.
     */
    public function receipt(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->validated('receipt');
    }
}
