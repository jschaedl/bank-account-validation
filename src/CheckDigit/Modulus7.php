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
 * The weighted modulus 7 method (e.g. method 93, variant 2): the products are added, the sum is divided by 7 and the
 * remainder subtracted from 7. A remainder of 0 gives the check digit 0.
 */
final class Modulus7 implements CheckDigitMethod
{
    /**
     * @param non-empty-list<int> $weights weights from right to left, repeated if there are more positions than weights
     */
    public function __construct(
        private readonly array $weights,
        private readonly int $from = 1,
        private readonly int $to = 9,
        private readonly int $checkDigitPosition = 10,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $remainder = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to) % 7;

        return CheckResult::fromBool((0 === $remainder ? 0 : 7 - $remainder) === $accountNumber->digit($this->checkDigitPosition));
    }
}
