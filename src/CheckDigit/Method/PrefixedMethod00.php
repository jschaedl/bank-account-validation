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
use BankAccount\Validation\CheckDigit\ProductTransform;

/**
 * Methods C6, D1, D4 and E2: a constant that depends on the first digit is put in front of the account number digits
 * (positions 2 to 9, or 1 to 9 for D4), and the resulting 15-digit number is checked like method 00: multiplied from
 * right to left with 2, 1, 2, 1, …, two-digit products replaced by their cross sum, the check digit in position 10 is
 * the difference of the sum to the next multiple of 10. Account numbers with a first digit without a constant are
 * invalid.
 */
final class PrefixedMethod00 implements CheckDigitMethod
{
    /**
     * @param array<int, string> $constants the constant for each first digit
     */
    private function __construct(
        private readonly array $constants,
        private readonly int $from,
    ) {
    }

    public static function methodC6(): self
    {
        return new self([
            0 => '4451970',
            1 => '4451981',
            2 => '4451992',
            3 => '4451993',
            4 => '4344992',
            5 => '4344990',
            6 => '4344991',
            7 => '5499570',
            8 => '4451994',
            9 => '5499579',
        ], 2);
    }

    public static function methodD1(): self
    {
        $constants = [];

        foreach ([0, 1, 2, 3, 4, 5, 6, 7, 9] as $digit) {
            $constants[$digit] = '436338'.$digit;
        }

        return new self($constants, 2);
    }

    public static function methodD4(): self
    {
        return new self(array_fill(1, 9, '428259'), 1);
    }

    public static function methodE2(): self
    {
        $constants = [];

        foreach ([0, 1, 2, 3, 4, 5] as $digit) {
            $constants[$digit] = '438320'.$digit;
        }

        return new self($constants, 2);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $constant = $this->constants[$accountNumber->digit(1)] ?? null;

        if (null === $constant) {
            return CheckResult::Invalid;
        }

        $digits = array_reverse(str_split($constant.$accountNumber->digits($this->from, 9)));
        $sum = 0;

        foreach ($digits as $i => $digit) {
            $sum += ProductTransform::CrossSum->apply((int) $digit * (0 === $i % 2 ? 2 : 1));
        }

        return CheckResult::fromBool((10 - $sum % 10) % 10 === $accountNumber->digit(10));
    }
}
