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
 * Method 41: like method 00, but if position 4 is a 9, positions 1 to 3 are left out.
 */
final class Method41 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $from = 9 === $accountNumber->digit(4) ? 4 : 1;

        return (new Modulus10([2, 1], ProductTransform::CrossSum, from: $from))->check($accountNumber, $bankCode);
    }
}
