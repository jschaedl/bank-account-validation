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
 * The weighted modulus 10 method as described for methods 00 and 01.
 *
 * The digits are multiplied with the weights from right to left and the products are added (method 00 first replaces
 * two-digit products by their cross sum). The unit digit of the sum is subtracted from 10; the result is the check
 * digit, where 10 becomes 0.
 */
final class Modulus10 implements CheckDigitMethod
{
    /**
     * @param non-empty-list<int> $weights weights from right to left, repeated if there are more positions than weights
     * @param int                 $from    leftmost position included in the sum
     * @param int                 $to      rightmost position included in the sum
     */
    public function __construct(
        private readonly array $weights,
        private readonly ProductTransform $transform = ProductTransform::None,
        private readonly int $from = 1,
        private readonly int $to = 9,
        private readonly int $checkDigitPosition = 10,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return CheckResult::fromBool($this->checkDigit($accountNumber) === $accountNumber->digit($this->checkDigitPosition));
    }

    public function checkDigit(AccountNumber $accountNumber): int
    {
        $sum = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to, $this->transform);

        return (10 - $sum % 10) % 10;
    }
}
