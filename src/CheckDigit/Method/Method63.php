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
 * Method 63: like method 00 on the six-digit base number in positions 2 to 7, check digit in position 8; positions 9
 * and 10 are a sub-account number. Position 1 must be 0, otherwise the account number is invalid.
 *
 * If the sub-account number "00" was left out, positions 1 to 3 are "000" and the check digit is in position 10; such
 * account numbers are checked again shifted two positions to the left.
 */
final class Method63 implements CheckDigitMethod
{
    private readonly Modulus10 $modulus10;

    public function __construct()
    {
        $this->modulus10 = new Modulus10([2, 1], ProductTransform::CrossSum, 2, 7, 8);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (0 !== $accountNumber->digit(1)) {
            return CheckResult::Invalid;
        }

        $result = $this->modulus10->check($accountNumber, $bankCode);

        if (CheckResult::Invalid === $result && '000' === $accountNumber->digits(1, 3)) {
            return $this->modulus10->check($accountNumber->shiftedLeft(2), $bankCode);
        }

        return $result;
    }
}
