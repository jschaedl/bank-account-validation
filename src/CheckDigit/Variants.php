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
 * Tries the variants in order: "Führt die Berechnung nach Variante 1 zu einem Prüfzifferfehler, so ist nach
 * Variante 2 zu prüfen." The first result that is not Invalid wins; if every variant fails, the result is Invalid.
 */
final class Variants implements CheckDigitMethod
{
    /** @var non-empty-list<CheckDigitMethod> */
    private readonly array $variants;

    public function __construct(CheckDigitMethod $first, CheckDigitMethod ...$others)
    {
        $this->variants = [$first, ...array_values($others)];
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        foreach ($this->variants as $variant) {
            $result = $variant->check($accountNumber, $bankCode);

            if (CheckResult::Invalid !== $result) {
                return $result;
            }
        }

        return CheckResult::Invalid;
    }
}
