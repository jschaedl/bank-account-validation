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
use BankAccount\Validation\CheckDigit\Conditional;
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\ModulusN;
use BankAccount\Validation\CheckDigit\Variants;

/**
 * Method 87: method A, then B (method 33), C (modulus 7 on positions 5 to 9) and D (method 06 on positions 4 to 9).
 * Account numbers with a 9 in position 3 use the exception of method 51.
 *
 * Method A is given in the document as pseudo code, which methodA() follows step by step.
 */
final class Method87 implements CheckDigitMethod
{
    private const TABLE_1 = [0, 4, 3, 2, 6];
    private const TABLE_2 = [7, 1, 5, 9, 8];

    private readonly Conditional $method;

    public function __construct()
    {
        $this->method = new Conditional(
            static fn (AccountNumber $number): bool => 9 === $number->digit(3),
            Method51::exception(),
            new Variants(
                new class implements CheckDigitMethod {
                    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
                    {
                        return CheckResult::fromBool(Method87::methodA($accountNumber));
                    }
                },
                new Modulus11([2, 3, 4, 5, 6], from: 5),
                new ModulusN(7, [2, 3, 4, 5, 6], from: 5),
                new Modulus11([2, 3, 4, 5, 6, 7], from: 4),
            ),
        );
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return $this->method->check($accountNumber, $bankCode);
    }

    public static function methodA(AccountNumber $accountNumber): bool
    {
        $konto = [];

        for ($position = 1; $position <= 10; ++$position) {
            $konto[$position] = $accountNumber->digit($position);
        }

        // Skip leading zeros from position 4; the bound is not in the document, which would read past position 10 if
        // positions 4 to 10 were all 0.
        $i = 4;

        while ($i < 10 && 0 === $konto[$i]) {
            ++$i;
        }

        $c2 = $i % 2;
        $d2 = 0;
        $a5 = 0;

        while ($i < 10) {
            $konto[$i] = match ($konto[$i]) {
                0 => 5,
                1 => 6,
                5 => 10,
                6 => 1,
                default => $konto[$i],
            };
            $value = $konto[$i];

            // The document tests "C2 = 0 AND D2 = 0" inside this branch; with C2 = D2 that is the same as C2 = 0.
            if ($c2 === $d2) {
                if ($value > 5) {
                    if (0 === $c2) {
                        $c2 = 1;
                        $d2 = 1;
                        $a5 += 6 - ($value - 6);
                    } else {
                        $c2 = 0;
                        $d2 = 0;
                        $a5 += $value;
                    }
                } else {
                    $c2 = 0 === $c2 ? 1 : 0;
                    $a5 += $value;
                }
            } elseif ($value > 5) {
                if (0 === $c2) {
                    $c2 = 1;
                    $d2 = 0;
                    $a5 += -6 + ($value - 6);
                } else {
                    $c2 = 0;
                    $d2 = 1;
                    $a5 -= $value;
                }
            } else {
                $c2 = 0 === $c2 ? 1 : 0;
                $a5 -= $value;
            }

            ++$i;
        }

        while ($a5 < 0 || $a5 > 4) {
            $a5 += $a5 > 4 ? -5 : 5;
        }

        $p = 0 === $d2 ? self::TABLE_1[$a5] : self::TABLE_2[$a5];

        if ($p === $konto[10]) {
            return true;
        }

        if (0 === $konto[4]) {
            $p = $p > 4 ? $p - 5 : $p + 5;

            return $p === $konto[10];
        }

        return false;
    }
}
