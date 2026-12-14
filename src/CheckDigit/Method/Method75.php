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
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\ProductTransform;

/**
 * Method 75: like method 00 on a 5-digit base number with the weights 2, 1, 2, 1, 2. Its position depends on the length
 * of the account number:
 *
 * - 6 or 7 digits: positions 5 to 9, check digit in position 10.
 * - 9 digits: positions 2 to 6, check digit in position 7; if the account number starts with 9 (position 2), positions
 *   3 to 7, check digit in position 8.
 *
 * Account numbers of other lengths are invalid.
 */
final class Method75 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $method = match ($accountNumber->significantLength()) {
            6, 7 => new Modulus10([2, 1], ProductTransform::CrossSum, 5, 9, 10),
            9 => 9 === $accountNumber->digit(2)
                ? new Modulus10([2, 1], ProductTransform::CrossSum, 3, 7, 8)
                : new Modulus10([2, 1], ProductTransform::CrossSum, 2, 6, 7),
            default => null,
        };

        return null === $method ? CheckResult::Invalid : $method->check($accountNumber, $bankCode);
    }
}
