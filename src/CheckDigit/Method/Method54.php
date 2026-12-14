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
 * Method 54: 10-digit account numbers starting with 49. Positions 3 to 9 are multiplied from right to left with
 * 2, 3, 4, 5, 6, 7, 2; the remainder of the sum divided by 11 is subtracted from 11. A remainder of 0 or 1 would give a
 * two-digit check digit, so such account numbers cannot be used.
 */
final class Method54 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if ('49' !== $accountNumber->digits(1, 2)) {
            return CheckResult::Invalid;
        }

        $remainder = WeightedSum::calculate($accountNumber, [2, 3, 4, 5, 6, 7, 2], 3) % 11;

        return CheckResult::fromBool($remainder > 1 && 11 - $remainder === $accountNumber->digit(10));
    }
}
