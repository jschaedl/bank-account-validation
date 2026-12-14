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
 * Account numbers within the inclusive ranges are not checked (NotCheckable), all others are invalid. Used as the last
 * variant of method 96: "Trifft dies zu, so gilt die Prüfziffer als richtig; trifft dies nicht zu, so ist die
 * Prüfziffer falsch.".
 */
final class Ranges implements CheckDigitMethod
{
    /**
     * @param list<array{int, int}> $ranges pairs of 10-digit account numbers
     */
    public function __construct(
        private readonly array $ranges,
    ) {
    }

    public function contains(AccountNumber $accountNumber): bool
    {
        foreach ($this->ranges as [$from, $to]) {
            if ($accountNumber->toInt() >= $from && $accountNumber->toInt() <= $to) {
                return true;
            }
        }

        return false;
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return $this->contains($accountNumber) ? CheckResult::NotCheckable : CheckResult::Invalid;
    }
}
