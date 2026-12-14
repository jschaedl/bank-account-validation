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
 * Account numbers matching the condition are not checked (NotCheckable); all others are checked with the method.
 */
final class Exempt implements CheckDigitMethod
{
    /**
     * @param \Closure(AccountNumber): bool $condition
     */
    public function __construct(
        private readonly \Closure $condition,
        private readonly CheckDigitMethod $method,
    ) {
    }

    /**
     * Exempts account numbers within the inclusive ranges, given as pairs of 10-digit numbers.
     *
     * @param list<array{int, int}> $ranges
     */
    public static function ranges(array $ranges, CheckDigitMethod $method): self
    {
        return new self(
            static function (AccountNumber $accountNumber) use ($ranges): bool {
                foreach ($ranges as [$from, $to]) {
                    if ($accountNumber->toInt() >= $from && $accountNumber->toInt() <= $to) {
                        return true;
                    }
                }

                return false;
            },
            $method,
        );
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return ($this->condition)($accountNumber) ? CheckResult::NotCheckable : $this->method->check($accountNumber, $bankCode);
    }
}
