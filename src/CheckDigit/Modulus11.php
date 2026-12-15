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
 * The weighted modulus 11 method as described for methods 02 and 06.
 *
 * The digits are multiplied with the weights from right to left and the products are added. The sum is divided by 11
 * and the remainder subtracted from 11; the result is the check digit. A remainder of 0 gives the check digit 0.
 * A remainder of 1 depends on the method, see RemainderOne.
 */
final class Modulus11 implements CheckDigitMethod
{
    /**
     * @param non-empty-list<int> $weights weights from right to left, repeated if there are more positions than weights
     * @param int                 $from    leftmost position included in the sum
     * @param int                 $to      rightmost position included in the sum
     */
    public function __construct(
        private readonly array $weights,
        private readonly RemainderOne $remainderOne = RemainderOne::CheckDigitZero,
        private readonly int $from = 1,
        private readonly int $to = 9,
        private readonly int $checkDigitPosition = 10,
        private readonly ProductTransform $transform = ProductTransform::None,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $remainder = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to, $this->transform) % 11;
        $actual = $accountNumber->digit($this->checkDigitPosition);

        if (1 !== $remainder) {
            return CheckResult::fromBool((0 === $remainder ? 0 : 11 - $remainder) === $actual);
        }

        return match ($this->remainderOne) {
            RemainderOne::CheckDigitZero => CheckResult::fromBool(0 === $actual),
            RemainderOne::Invalid => CheckResult::Invalid,
            RemainderOne::CheckDigitNine => CheckResult::fromBool(9 === $actual),
            RemainderOne::CheckDigitOne => CheckResult::fromBool(1 === $actual),
            RemainderOne::RepeatedDigitOrCheckDigitZero => CheckResult::fromBool(0 === $actual || $accountNumber->digit($this->checkDigitPosition - 1) === $actual),
            RemainderOne::RepeatedDigit => CheckResult::fromBool($accountNumber->digit($this->checkDigitPosition - 1) === $actual),
        };
    }
}
