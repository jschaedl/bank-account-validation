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
 * Method 56: positions 1 to 9 are multiplied from right to left with 2, 3, 4, 5, 6, 7, 2, 3, 4; the remainder of the
 * sum divided by 11 is subtracted from 11. A result of 10 or 11 makes the account number invalid, except for 10-digit
 * account numbers starting with 9, where 10 gives the check digit 7 and 11 the check digit 8.
 */
final class Method56 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $result = 11 - WeightedSum::calculate($accountNumber, [2, 3, 4, 5, 6, 7]) % 11;

        if ($result >= 10) {
            if (10 !== $accountNumber->significantLength() || 9 !== $accountNumber->digit(1)) {
                return CheckResult::Invalid;
            }

            $result = 10 === $result ? 7 : 8;
        }

        return CheckResult::fromBool($result === $accountNumber->digit(10));
    }
}
