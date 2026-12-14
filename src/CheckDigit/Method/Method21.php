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
 * Method 21: like method 00, but instead of using only the unit digit, the cross sum of the sum is taken repeatedly
 * until a single digit remains. The difference between this digit and 10 is the check digit.
 */
final class Method21 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $sum = WeightedSum::calculate($accountNumber, [2, 1], 1, 9, ProductTransform::CrossSum);

        while ($sum > 9) {
            $sum = WeightedSum::crossSum($sum);
        }

        // A sum of 0 is only possible for positions 1 to 9 being 0; the difference 10 is then treated as 0, like in method 00.
        return CheckResult::fromBool((10 - $sum) % 10 === $accountNumber->digit(10));
    }
}
