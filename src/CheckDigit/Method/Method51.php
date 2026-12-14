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
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\ModulusN;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\Variants;

/**
 * Method 51: methods A to D are tried in order. A: like method 06 on positions 4 to 9. B: like method 33 on positions
 * 5 to 9. C: like method 00 on positions 4 to 9. D: account numbers with a 7, 8 or 9 in position 10 are invalid,
 * otherwise modulus 7 with the weights 2 to 6 on positions 5 to 9.
 *
 * Exception for a 9 in position 3 ("Sachkonten"): modulus 11 with the weights 2 to 8 on positions 3 to 9, then with
 * the weights 2 to 10 on positions 1 to 9; a remainder of 0 or 1 gives the check digit 0. Method A8 uses this exception
 * as well.
 */
final class Method51 implements CheckDigitMethod
{
    private readonly Variants $methodsAToC;
    private readonly ModulusN $methodD;
    private readonly Variants $exception;

    public function __construct()
    {
        $this->methodsAToC = new Variants(
            new Modulus11([2, 3, 4, 5, 6, 7], from: 4),
            new Modulus11([2, 3, 4, 5, 6], from: 5),
            new Modulus10([2, 1], ProductTransform::CrossSum, from: 4),
        );
        $this->methodD = new ModulusN(7, [2, 3, 4, 5, 6], from: 5);
        $this->exception = self::exception();
    }

    public static function exception(): Variants
    {
        return new Variants(
            new Modulus11([2, 3, 4, 5, 6, 7, 8], from: 3),
            new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10]),
        );
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (9 === $accountNumber->digit(3)) {
            return $this->exception->check($accountNumber, $bankCode);
        }

        if (CheckResult::Valid === $this->methodsAToC->check($accountNumber, $bankCode)) {
            return CheckResult::Valid;
        }

        // Method D: account numbers with a 7, 8 or 9 in position 10 are invalid.
        if ($accountNumber->digit(10) >= 7) {
            return CheckResult::Invalid;
        }

        return $this->methodD->check($accountNumber, $bankCode);
    }
}
