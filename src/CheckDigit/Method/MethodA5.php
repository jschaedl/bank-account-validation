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
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\ProductTransform;

/**
 * Method A5: variant 1 is method 00. If it fails, 10-digit account numbers with a 9 in position 1 are invalid; all
 * others are checked with method 10 as variant 2.
 */
final class MethodA5 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (CheckResult::Valid === (new Modulus10([2, 1], ProductTransform::CrossSum))->check($accountNumber, $bankCode)) {
            return CheckResult::Valid;
        }

        if (10 === $accountNumber->significantLength() && 9 === $accountNumber->digit(1)) {
            return CheckResult::Invalid;
        }

        return (new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10]))->check($accountNumber, $bankCode);
    }
}
