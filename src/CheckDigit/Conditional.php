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
 * Checks account numbers matching the condition with one method and all others with another, e.g. method B2, which
 * uses method 02 for account numbers starting with 0 to 7 and method 00 for those starting with 8 or 9.
 */
final class Conditional implements CheckDigitMethod
{
    /**
     * @param \Closure(AccountNumber): bool $condition
     */
    public function __construct(
        private readonly \Closure $condition,
        private readonly CheckDigitMethod $then,
        private readonly CheckDigitMethod $else,
    ) {
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return (($this->condition)($accountNumber) ? $this->then : $this->else)->check($accountNumber, $bankCode);
    }
}
