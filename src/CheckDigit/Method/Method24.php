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
 * Method 24: positions 1 to 9 are multiplied from left to right with 1, 2, 3, 1, 2, 3 …, starting at the first digit
 * that is not 0. The weight is added to each product and the result divided by 11; the remainders are added. The last
 * digit of this sum is the check digit in position 10.
 *
 * A 3, 4, 5 or 6 in position 1 counts as 0. A 9 in position 1 makes positions 1 to 3 count as 0.
 */
final class Method24 implements CheckDigitMethod
{
    private const WEIGHTS = [1, 2, 3];

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $digits = array_map(intval(...), str_split($accountNumber->digits(1, 9)));

        if (\in_array($digits[0], [3, 4, 5, 6], true)) {
            $digits[0] = 0;
        } elseif (9 === $digits[0]) {
            $digits[0] = $digits[1] = $digits[2] = 0;
        }

        $sum = 0;
        $weightIndex = null;

        foreach ($digits as $digit) {
            if (null === $weightIndex && 0 === $digit) {
                continue;
            }

            $weight = self::WEIGHTS[$weightIndex = null === $weightIndex ? 0 : ($weightIndex + 1) % 3];
            $sum += ($digit * $weight + $weight) % 11;
        }

        return CheckResult::fromBool($sum % 10 === $accountNumber->digit(10));
    }
}
