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
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 17: modulus 11 on the six-digit base number in positions 2 to 7 (structure KSSSSSSPUU).
 *
 * The base number is multiplied from left to right with 1, 2, 1, 2, 1, 2; two-digit products are replaced by their
 * cross sum. 1 is subtracted from the sum, the result divided by 11 and the remainder subtracted from 10. A remainder
 * of 0 gives the check digit 0. The check digit is in position 8.
 *
 * Method C1, variant 2 uses the same calculation on positions 1 to 9 with the check digit in position 10.
 */
final class Method17 implements CheckDigitMethod
{
    /**
     * @param non-empty-list<int> $weights weights from right to left
     */
    public function __construct(
        private readonly array $weights = [2, 1],
        private readonly int $from = 2,
        private readonly int $to = 7,
        private readonly int $checkDigitPosition = 8,
    ) {
    }

    public static function methodC1(): self
    {
        // From left to right 1, 2, 1, 2, 1, 2, 1, 2, 1 on positions 1 to 9.
        return new self([1, 2], 1, 9, 10);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        // Method 17: from right to left the weights are 2, 1, 2, 1, 2, 1.
        $sum = WeightedSum::calculate($accountNumber, $this->weights, $this->from, $this->to, ProductTransform::CrossSum);
        $remainder = (($sum - 1) % 11 + 11) % 11;
        $checkDigit = 0 === $remainder ? 0 : 10 - $remainder;

        return CheckResult::fromBool($checkDigit === $accountNumber->digit($this->checkDigitPosition));
    }
}
