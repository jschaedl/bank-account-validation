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
 * Method B9: account numbers with exactly two leading zeros use variant 1, with exactly three leading zeros variant 2;
 * all others are invalid.
 *
 * Variant 1, modulus (11, 10): positions 3 to 9 are multiplied from right to left with 1, 3, 2, 1, 3, 2, 1; the weight
 * is added to each product and the remainders of these values divided by 11 are added. The sum modulo 10 is the check
 * digit.
 *
 * Variant 2, modulus 11: positions 4 to 9 are multiplied from right to left with 1, 2, 3, 4, 5, 6; the remainder of the
 * sum divided by 11 is the check digit.
 *
 * In both variants, if the calculated check digit is wrong, it is increased by 5 (minus 10 if that reaches 10 or more)
 * and checked again.
 */
final class MethodB9 implements CheckDigitMethod
{
    private const VARIANT_1_WEIGHTS = [1, 3, 2, 1, 3, 2, 1];

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $checkDigit = match ($accountNumber->significantLength()) {
            8 => $this->variant1($accountNumber),
            7 => WeightedSum::calculate($accountNumber, [1, 2, 3, 4, 5, 6], 4) % 11,
            default => null,
        };

        if (null === $checkDigit) {
            return CheckResult::Invalid;
        }

        $actual = $accountNumber->digit(10);
        $second = $checkDigit + 5;

        return CheckResult::fromBool($checkDigit === $actual || ($second >= 10 ? $second - 10 : $second) === $actual);
    }

    private function variant1(AccountNumber $accountNumber): int
    {
        $sum = 0;

        foreach (self::VARIANT_1_WEIGHTS as $i => $weight) {
            $sum += ($accountNumber->digit(9 - $i) * $weight + $weight) % 11;
        }

        return $sum % 10;
    }
}
