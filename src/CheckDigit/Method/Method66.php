<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit\Method;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\CheckDigit\CheckDigitMethod;
use BankAccount\Validation\CheckDigit\CheckResult;
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 66: 9-digit account numbers; position 1 of the 10-digit field must be 0. The base number in positions 2 and
 * 5 to 9 is multiplied from right to left with 2, 3, 4, 5, 6, 0, 0, 7 (the sub-account number in positions 3 and 4 is
 * weighted with 0). Remainder 0 gives the check digit 1, remainder 1 the check digit 0, all others 11 minus the
 * remainder.
 *
 * Account numbers with a 9 in position 2 are not checked (method 09).
 */
final class Method66 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (0 !== $accountNumber->digit(1)) {
            return CheckResult::Invalid;
        }

        if (9 === $accountNumber->digit(2)) {
            return CheckResult::NotCheckable;
        }

        $remainder = WeightedSum::calculate($accountNumber, [2, 3, 4, 5, 6, 0, 0, 7], 2) % 11;
        $checkDigit = match ($remainder) {
            0 => 1,
            1 => 0,
            default => 11 - $remainder,
        };

        return CheckResult::fromBool($checkDigit === $accountNumber->digit(10));
    }
}
