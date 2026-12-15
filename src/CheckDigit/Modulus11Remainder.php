<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\BankCode;

/**
 * A modulus 11 method where the remainder itself is the check digit (e.g. method 31). A remainder of 10 cannot be a
 * check digit, so such account numbers are invalid, unless $remainderTenRepeatedDigit is set (method 35): then they are
 * valid if positions 9 and 10 hold the same digit.
 */
final class Modulus11Remainder implements CheckDigitMethod
{
    /**
     * @param non-empty-list<int> $weights weights from right to left, repeated if there are more positions than weights
     */
    public function __construct(
        private readonly array $weights,
        private readonly int $from = 1,
        private readonly int $to = 9,
        private readonly int $checkDigitPosition = 10,
        private readonly bool $remainderTenRepeatedDigit = false,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $remainder = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to) % 11;

        $actual = $accountNumber->digit($this->checkDigitPosition);

        if (10 === $remainder) {
            return CheckResult::fromBool($this->remainderTenRepeatedDigit && $accountNumber->digit($this->checkDigitPosition - 1) === $actual);
        }

        return CheckResult::fromBool($remainder === $actual);
    }
}
