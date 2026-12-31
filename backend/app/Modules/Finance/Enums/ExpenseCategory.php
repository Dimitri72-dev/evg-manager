<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

/**
 * Categorie d'une depense ou d'une prevision.
 */
enum ExpenseCategory: string
{
    case Accommodation = 'accommodation';
    case Activities = 'activities';
    case Restaurants = 'restaurants';
    case Drinks = 'drinks';
    case Transport = 'transport';
    case Groceries = 'groceries';
    case Gifts = 'gifts';
    case Other = 'other';
}
