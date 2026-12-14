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
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 68: account numbers have 6 to 10 digits; the document counts positions from the right here.
 *
 * - 10 digits: like method 00 on positions 4 to 9 (from the left), and position 4 must be a 9.
 * - 9 digits from 400000000 to 499999999: not checked, they contain no check digit.
 * - 6 to 9 digits: like method 00; if that fails, again with the 7th and 8th position from the right (positions 4 and 3
 *   from the left) left out.
 */
final class Method68 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $length = $accountNumber->significantLength();

        if (10 === $length) {
            if (9 !== $accountNumber->digit(4)) {
                return CheckResult::Invalid;
            }

            return (new Modulus10([2, 1], ProductTransform::CrossSum, from: 4))->check($accountNumber, $bankCode);
        }

        if (9 === $length && $accountNumber->toInt() >= 400000000 && $accountNumber->toInt() <= 499999999) {
            return CheckResult::NotCheckable;
        }

        if ($length < 6) {
            return CheckResult::Invalid;
        }

        $method00 = new Modulus10([2, 1], ProductTransform::CrossSum);

        if (CheckResult::Valid === $method00->check($accountNumber, $bankCode)) {
            return CheckResult::Valid;
        }

        // Method 00 without positions 3 and 4: from right to left the weights stay 2, 1, 2 … by position.
        $sum = WeightedSum::calculate($accountNumber, [2, 1], 5, 9, ProductTransform::CrossSum)
            + WeightedSum::calculate($accountNumber, [1, 2], 1, 2, ProductTransform::CrossSum);

        return CheckResult::fromBool((10 - $sum % 10) % 10 === $accountNumber->digit(10));
    }
}
