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
 * Method D7: like method 00, but the unit digit of the sum itself is the check digit (it is not subtracted from 10).
 */
final class MethodD7 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $sum = WeightedSum::calculate($accountNumber, [2, 1], transform: ProductTransform::CrossSum);

        return CheckResult::fromBool($sum % 10 === $accountNumber->digit(10));
    }
}
