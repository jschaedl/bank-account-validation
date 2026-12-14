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
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 25: like method 06 with the weights 2 to 9 on positions 2 to 9. A remainder of 1 gives the check digit 0, but
 * only for the work digit ("Arbeitsziffer") 8 or 9 in position 2; with any other work digit the account number cannot
 * exist.
 */
final class Method25 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $remainder = WeightedSum::calculate($accountNumber, [2, 3, 4, 5, 6, 7, 8, 9], 2, 9) % 11;
        $actual = $accountNumber->digit(10);

        return match ($remainder) {
            0 => CheckResult::fromBool(0 === $actual),
            1 => CheckResult::fromBool(0 === $actual && $accountNumber->digit(2) >= 8),
            default => CheckResult::fromBool(11 - $remainder === $actual),
        };
    }
}
