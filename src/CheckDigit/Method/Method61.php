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
 * Method 61: like method 00 on positions 1 to 7 (structure BBBSSSSPAU), check digit in position 8. If the type digit
 * ("Artziffer") in position 9 is an 8, positions 9 and 10 are included as well; from left to right the weights are then
 * 2, 1, 2, 1, 2, 1, 2 for positions 1 to 7 and 1, 2 for positions 9 and 10.
 *
 * Method 65 is the same with the type digit 9 instead of 8.
 */
final class Method61 implements CheckDigitMethod
{
    public function __construct(
        private readonly int $typeDigit = 8,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $sum = WeightedSum::calculate($accountNumber, [2, 1], 1, 7, ProductTransform::CrossSum);

        if ($this->typeDigit === $accountNumber->digit(9)) {
            $sum += WeightedSum::calculate($accountNumber, [2, 1], 9, 10, ProductTransform::CrossSum);
        }

        return CheckResult::fromBool((10 - $sum % 10) % 10 === $accountNumber->digit(8));
    }
}
