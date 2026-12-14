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
 * Method B5: variant 1 is method 01 with the weights of method 05 (7, 3, 1). If it fails, account numbers with an 8 or
 * 9 in position 1 are invalid; all others are checked with method 00 as variant 2.
 */
final class MethodB5 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (CheckResult::Valid === (new Modulus10([7, 3, 1]))->check($accountNumber, $bankCode)) {
            return CheckResult::Valid;
        }

        if ($accountNumber->digit(1) >= 8) {
            return CheckResult::Invalid;
        }

        return (new Modulus10([2, 1], ProductTransform::CrossSum))->check($accountNumber, $bankCode);
    }
}
