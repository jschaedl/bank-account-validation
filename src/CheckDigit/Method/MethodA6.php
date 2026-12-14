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
 * Method A6: account numbers with an 8 in position 2 are checked like method 00, all others like method 01.
 */
final class MethodA6 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $method = 8 === $accountNumber->digit(2)
            ? new Modulus10([2, 1], ProductTransform::CrossSum)
            : new Modulus10([3, 7, 1]);

        return $method->check($accountNumber, $bankCode);
    }
}
