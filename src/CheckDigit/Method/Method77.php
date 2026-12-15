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
 * Method 77: positions 6 to 10 (including the check digit) are multiplied from right to left with 1, 2, 3, 4, 5. The
 * account number is valid if the sum is divisible by 11; otherwise the weights 5, 4, 3, 4, 5 are tried, and the sum
 * must then be divisible by 11.
 */
final class Method77 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return CheckResult::fromBool(
            0 === WeightedSum::calculate($accountNumber, [1, 2, 3, 4, 5], 6, 10) % 11
            || 0 === WeightedSum::calculate($accountNumber, [5, 4, 3, 4, 5], 6, 10) % 11,
        );
    }
}
