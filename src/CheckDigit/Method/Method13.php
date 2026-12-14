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
 * Method 13: like method 00 on the six-digit base number in positions 2 to 7, check digit in position 8. Positions 9
 * and 10 are a sub-account number that is sometimes left out when it is "00", so a failed check is repeated with the
 * account number shifted two positions to the left.
 */
final class Method13 implements CheckDigitMethod
{
    private readonly Modulus10 $modulus10;

    public function __construct()
    {
        $this->modulus10 = new Modulus10([2, 1], ProductTransform::CrossSum, 2, 7, 8);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $result = $this->modulus10->check($accountNumber, $bankCode);

        if (CheckResult::Invalid === $result) {
            return $this->modulus10->check($accountNumber->shiftedLeft(2), $bankCode);
        }

        return $result;
    }
}
