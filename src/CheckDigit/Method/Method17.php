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
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 17: modulus 11 on the six-digit base number in positions 2 to 7 (structure KSSSSSSPUU).
 *
 * The base number is multiplied from left to right with 1, 2, 1, 2, 1, 2; two-digit products are replaced by their
 * cross sum. 1 is subtracted from the sum, the result divided by 11 and the remainder subtracted from 10. A remainder
 * of 0 gives the check digit 0. The check digit is in position 8.
 */
final class Method17 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        // From right to left the weights are 2, 1, 2, 1, 2, 1.
        $sum = WeightedSum::calculate($accountNumber, [2, 1], 2, 7, ProductTransform::CrossSum);
        $remainder = (($sum - 1) % 11 + 11) % 11;
        $checkDigit = 0 === $remainder ? 0 : 10 - $remainder;

        return CheckResult::fromBool($checkDigit === $accountNumber->digit(8));
    }
}
