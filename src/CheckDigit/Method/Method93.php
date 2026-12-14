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
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\ModulusN;
use BankAccount\Validation\CheckDigit\Variants;

/**
 * Method 93: the 5-digit customer number is either in positions 1 to 5 with the check digit in position 6 (case a), or,
 * if positions 1 to 4 are "0000", in positions 5 to 9 with the check digit in position 10 (case b). Variant 1 is like
 * method 06 with the weights 2 to 6, variant 2 the same with modulus 7.
 */
final class Method93 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        [$from, $to, $checkDigitPosition] = '0000' === $accountNumber->digits(1, 4) ? [5, 9, 10] : [1, 5, 6];

        return (new Variants(
            new Modulus11([2, 3, 4, 5, 6], from: $from, to: $to, checkDigitPosition: $checkDigitPosition),
            new ModulusN(7, [2, 3, 4, 5, 6], $from, $to, $checkDigitPosition),
        ))->check($accountNumber, $bankCode);
    }
}
