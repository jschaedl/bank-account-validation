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
 * Method 29, modulus 10 with iterated transformation (M10H): each of the positions 1 to 9 is translated with one row of
 * the transformation table, rows 1, 2, 3, 4, 1, 2 … from right to left. The translated values are added; the unit
 * digit of the sum is subtracted from 10. The result is the check digit in position 10, where 10 becomes 0.
 */
final class Method29 implements CheckDigitMethod
{
    private const TABLE = [
        [0, 1, 5, 9, 3, 7, 4, 8, 2, 6],
        [0, 1, 7, 6, 9, 8, 3, 2, 5, 4],
        [0, 1, 8, 4, 6, 2, 9, 5, 7, 3],
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
    ];

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $sum = 0;

        for ($position = 9, $row = 0; $position >= 1; --$position, ++$row) {
            $sum += self::TABLE[$row % 4][$accountNumber->digit($position)];
        }

        return CheckResult::fromBool((10 - $sum % 10) % 10 === $accountNumber->digit(10));
    }
}
