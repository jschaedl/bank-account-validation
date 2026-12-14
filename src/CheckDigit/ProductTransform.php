<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit;

/**
 * What happens to each product of digit and weight before the products are added.
 */
enum ProductTransform
{
    /** The products are added as they are (e.g. method 01). */
    case None;

    /** Two-digit products are replaced by their cross sum, e.g. 16 becomes 7 (e.g. method 00). */
    case CrossSum;

    /** Only the unit digit of each product is used, e.g. 27 becomes 7 (e.g. method 22). */
    case UnitDigit;

    public function apply(int $product): int
    {
        return match ($this) {
            self::None => $product,
            self::CrossSum => WeightedSum::crossSum($product),
            self::UnitDigit => $product % 10,
        };
    }
}
