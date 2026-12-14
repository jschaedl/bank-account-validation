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

enum CheckResult
{
    /** The check digit is correct. */
    case Valid;

    /** The check digit is wrong, or the account number cannot exist under this method. */
    case Invalid;

    /**
     * The method does not check this account number, e.g. method 09 or the exempt number ranges of method 95.
     * The Bundesbank says such account numbers are to be treated as correct ("als richtig anzusehen").
     */
    case NotCheckable;

    public static function fromBool(bool $valid): self
    {
        return $valid ? self::Valid : self::Invalid;
    }
}
