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

/**
 * Method E1: 9-digit account numbers (position 1 of the 10-digit field is 0). The digits in positions 1 to 9 are
 * replaced by their ASCII values (48 to 57) and multiplied from right to left with 1, 2, 3, 4, 5, 6, 11, 10, 9. The
 * remainder of the sum divided by 11 is the check digit; a remainder of 10 makes the account number invalid.
 */
final class MethodE1 implements CheckDigitMethod
{
    private const WEIGHTS = [1, 2, 3, 4, 5, 6, 11, 10, 9];

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (0 !== $accountNumber->digit(1)) {
            return CheckResult::Invalid;
        }

        $sum = 0;

        foreach (self::WEIGHTS as $i => $weight) {
            $sum += ($accountNumber->digit(9 - $i) + 48) * $weight;
        }

        $remainder = $sum % 11;

        return CheckResult::fromBool(10 !== $remainder && $remainder === $accountNumber->digit(10));
    }
}
