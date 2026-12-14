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

use BankAccount\Validation\CheckDigit\CheckDigitMethods;
use BankAccount\Validation\CheckDigit\CheckResult;
use BankAccount\Validation\Exception\InvalidAccountNumberException;
use BankAccount\Validation\Exception\InvalidBankCodeException;

/**
 * Validates a German account number against its bank code with the bank's check-digit method.
 */
final class BankAccountValidator
{
    public function __construct(
        private readonly BankDirectory $directory,
        private readonly CheckDigitMethods $methods = new CheckDigitMethods(),
    ) {
    }

    public function validate(BankCode|string $bankCode, AccountNumber|string $accountNumber): ValidationResult
    {
        $violations = [];

        try {
            $bankCode = $bankCode instanceof BankCode ? $bankCode : BankCode::fromString($bankCode);
        } catch (InvalidBankCodeException) {
            $violations[] = Violation::InvalidBankCode;
            $bankCode = null;
        }

        try {
            $accountNumber = $accountNumber instanceof AccountNumber ? $accountNumber : AccountNumber::fromString($accountNumber);
        } catch (InvalidAccountNumberException) {
            $violations[] = Violation::InvalidAccountNumber;
            $accountNumber = null;
        }

        $bank = null === $bankCode ? null : $this->directory->find($bankCode);

        if (null !== $bankCode && null === $bank) {
            $violations[] = Violation::UnknownBankCode;
        }

        if (null === $bank || null === $accountNumber) {
            return new ValidationResult($violations, $bank, $accountNumber);
        }

        if (!$this->methods->has($bank->checkDigitMethod)) {
            return new ValidationResult([Violation::UnsupportedCheckDigitMethod], $bank, $accountNumber);
        }

        $checkResult = $this->methods->get($bank->checkDigitMethod)->check($accountNumber, $bank->bankCode);

        return new ValidationResult(
            CheckResult::Invalid === $checkResult ? [Violation::InvalidCheckDigit] : [],
            $bank,
            $accountNumber,
            $checkResult,
        );
    }

    public function isValid(BankCode|string $bankCode, AccountNumber|string $accountNumber): bool
    {
        return $this->validate($bankCode, $accountNumber)->isValid();
    }
}
