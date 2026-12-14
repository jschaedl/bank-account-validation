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
use BankAccount\Validation\CheckDigit\Modulus11Remainder;

/**
 * Method 76: structure ASSSSSSPUU with the account type A (0, 4, 6, 7, 8 or 9), the base number S (5 to 7 digits,
 * the last digit of which is the check digit P) and the sub-account number U. Positions 2 to 7 are multiplied from
 * right to left with 2, 3, 4, 5 …; the remainder of the sum divided by 11 is the check digit. A remainder of 10 means
 * the account number cannot be checked, which is treated as invalid.
 *
 * If the sub-account number "00" was left out, the check digit is in position 10; such account numbers (positions 1
 * and 2 are 0) are checked again shifted two positions to the left.
 */
final class Method76 implements CheckDigitMethod
{
    private const ACCOUNT_TYPES = [0, 4, 6, 7, 8, 9];

    private readonly Modulus11Remainder $modulus11;

    public function __construct()
    {
        $this->modulus11 = new Modulus11Remainder([2, 3, 4, 5, 6, 7], 2, 7, 8);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (CheckResult::Valid === $this->checkStructure($accountNumber, $bankCode)) {
            return CheckResult::Valid;
        }

        if ('00' === $accountNumber->digits(1, 2)) {
            return $this->checkStructure($accountNumber->shiftedLeft(2), $bankCode);
        }

        return CheckResult::Invalid;
    }

    private function checkStructure(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (!\in_array($accountNumber->digit(1), self::ACCOUNT_TYPES, true)) {
            return CheckResult::Invalid;
        }

        return $this->modulus11->check($accountNumber, $bankCode);
    }
}
