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
 * A weighted modulus method with a small divisor (7 in e.g. method 93, variant 2; 9 in method 90, method D): the
 * products are added, the sum is divided by the divisor and the remainder subtracted from the divisor. A remainder of 0
 * gives the check digit 0. With divisor 7 the check digits 7 to 9 and with divisor 9 the check digit 9 cannot occur.
 */
final class ModulusN implements CheckDigitMethod
{
    /**
     * @param int<2, 10>          $divisor
     * @param non-empty-list<int> $weights weights from right to left, repeated if there are more positions than weights
     */
    public function __construct(
        private readonly int $divisor,
        private readonly array $weights,
        private readonly int $from = 1,
        private readonly int $to = 9,
        private readonly int $checkDigitPosition = 10,
        private readonly ProductTransform $transform = ProductTransform::None,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $remainder = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to, $this->transform) % $this->divisor;

        return CheckResult::fromBool((0 === $remainder ? 0 : $this->divisor - $remainder) === $accountNumber->digit($this->checkDigitPosition));
    }
}
