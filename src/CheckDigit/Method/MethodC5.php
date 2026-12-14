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

/**
 * Method C5: the variant depends on the number range. Account numbers outside all ranges are invalid, and a failed
 * check is not followed by another variant.
 *
 * - Variant 1, method 75: 0000100000 to 0000899999 and 0100000000 to 0899999999.
 * - Variant 2, method 29: 1000000000 to 1999999999, 4000000000 to 6999999999 and 9000000000 to 9999999999.
 * - Variant 3, method 00: 3000000000 to 3999999999.
 * - Variant 4, not checked: 0030000000 to 0059999999, 7000000000 to 7099999999 and 8500000000 to 8599999999.
 */
final class MethodC5 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $number = $accountNumber->toInt();
        $in = static fn (int $from, int $to): bool => $number >= $from && $number <= $to;

        return match (true) {
            $in(100000, 899999), $in(100000000, 899999999) => (new Method75())->check($accountNumber, $bankCode),
            $in(1000000000, 1999999999), $in(4000000000, 6999999999), $in(9000000000, 9999999999) => (new Method29())->check($accountNumber, $bankCode),
            $in(3000000000, 3999999999) => (new Modulus10([2, 1], ProductTransform::CrossSum))->check($accountNumber, $bankCode),
            $in(30000000, 59999999), $in(7000000000, 7099999999), $in(8500000000, 8599999999) => CheckResult::NotCheckable,
            default => CheckResult::Invalid,
        };
    }
}
