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
 * Method 57: the variant depends on the first two digits of the 10-digit account number. Account numbers starting with
 * 00 are invalid; a failed check is not followed by another variant.
 *
 * - Variant 1 (51, 55, 61, 64–66, 70, 73–82, 88, 94, 95): like method 00 with the weights 1, 2, 1, 2 … from left to
 *   right on positions 1 to 9. Account numbers starting with 777777 or 888888 are not checked.
 * - Variant 2 (32–39, 41–49, 52–54, 56–60, 62, 63, 67–69, 71, 72, 83–87, 89, 90, 92, 93, 96–98): like method 00 with the
 *   weights 1, 2, 1, 2 … from left to right on positions 1, 2 and 4 to 10; the check digit is in position 3.
 * - Variant 3 (40, 50, 91, 99): not checked.
 * - Variant 4 (01–31): positions 3 and 4 hold 01 to 12, and positions 7 to 9 a value below 500. The account number
 *   0185125434 is valid as an exception.
 */
final class Method57 implements CheckDigitMethod
{
    private const VARIANT_1 = [51, 55, 61, 64, 65, 66, 70, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 88, 94, 95];
    private const VARIANT_3 = [40, 50, 91, 99];

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $prefix = (int) $accountNumber->digits(1, 2);

        if (0 === $prefix) {
            return CheckResult::Invalid;
        }

        if ($prefix <= 31) {
            if ('0185125434' === $accountNumber->value) {
                return CheckResult::Valid;
            }

            $month = (int) $accountNumber->digits(3, 4);

            return CheckResult::fromBool($month >= 1 && $month <= 12 && (int) $accountNumber->digits(7, 9) < 500);
        }

        if (\in_array($prefix, self::VARIANT_3, true)) {
            return CheckResult::NotCheckable;
        }

        if (\in_array($prefix, self::VARIANT_1, true)) {
            if (str_starts_with($accountNumber->value, '777777') || str_starts_with($accountNumber->value, '888888')) {
                return CheckResult::NotCheckable;
            }

            // From left to right 1, 2, 1 … on positions 1 to 9 is from right to left 1, 2, 1 … starting at position 9.
            return (new Modulus10([1, 2], ProductTransform::CrossSum))->check($accountNumber, $bankCode);
        }

        // Variant 2: from left to right 1, 2 on positions 1 and 2, then 1, 2, 1, 2, 1, 2, 1 on positions 4 to 10.
        $sum = WeightedSum::calculate($accountNumber, [2, 1], 1, 2, ProductTransform::CrossSum)
            + WeightedSum::calculate($accountNumber, [1, 2], 4, 10, ProductTransform::CrossSum);

        return CheckResult::fromBool((10 - $sum % 10) % 10 === $accountNumber->digit(3));
    }
}
