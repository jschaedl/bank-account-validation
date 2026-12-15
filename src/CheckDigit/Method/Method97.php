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

/**
 * Method 97: account numbers with 5 to 10 digits. The account number without the check digit is divided by 11; the
 * remainder is the check digit, a remainder of 10 gives the check digit 0.
 */
final class Method97 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if ($accountNumber->significantLength() < 5) {
            return CheckResult::Invalid;
        }

        $remainder = intdiv($accountNumber->toInt(), 10) % 11;

        return CheckResult::fromBool($remainder % 10 === $accountNumber->digit(10));
    }
}
