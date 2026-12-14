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
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\RemainderOne;
use BankAccount\Validation\CheckDigit\WeightedSum;

/**
 * Method 74: account numbers have 2 to 10 digits.
 *
 * Variant 1 is method 00. For 6-digit account numbers, the sum may also be rounded up to the next half decade (the next
 * multiple of 5); the difference is a second permitted check digit, e.g. a sum of 21 allows 9 and 4. A sum that is
 * already a multiple of 5 gives the difference 0.
 *
 * Variant 2 is method 04.
 */
final class Method74 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if ($accountNumber->significantLength() < 2) {
            return CheckResult::Invalid;
        }

        $sum = WeightedSum::calculate($accountNumber, [2, 1], transform: ProductTransform::CrossSum);
        $actual = $accountNumber->digit(10);

        if ((10 - $sum % 10) % 10 === $actual) {
            return CheckResult::Valid;
        }

        if (6 === $accountNumber->significantLength() && (5 - $sum % 5) % 5 === $actual) {
            return CheckResult::Valid;
        }

        return (new Modulus11([2, 3, 4, 5, 6, 7], RemainderOne::Invalid))->check($accountNumber, $bankCode);
    }
}
