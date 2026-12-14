<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation;

use BankAccount\Validation\CheckDigit\CheckResult;

final class ValidationResult
{
    /**
     * @param list<Violation> $violations
     */
    public function __construct(
        public readonly array $violations,
        /** The bank, if the bank code is known. */
        public readonly ?Bank $bank = null,
        /** The normalized account number, if it is formally valid. */
        public readonly ?AccountNumber $accountNumber = null,
        /** The result of the check-digit method, if it was applied. */
        public readonly ?CheckResult $checkResult = null,
    ) {
    }

    /**
     * Whether no violation was found. This includes account numbers the bank's method does not check
     * (CheckResult::NotCheckable), which the Bundesbank says are to be treated as correct.
     */
    public function isValid(): bool
    {
        return [] === $this->violations;
    }

    public function hasViolation(Violation $violation): bool
    {
        return \in_array($violation, $this->violations, true);
    }
}
