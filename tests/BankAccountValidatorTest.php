<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\Bank;
use BankAccount\Validation\BankAccountValidator;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\BankData;
use BankAccount\Validation\BankDirectory;
use BankAccount\Validation\ChangeIndicator;
use BankAccount\Validation\CheckDigit\CheckDigitMethods;
use BankAccount\Validation\CheckDigit\CheckResult;
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\NoCheck;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\WeightedSum;
use BankAccount\Validation\Exception\InvalidAccountNumberException;
use BankAccount\Validation\Exception\InvalidBankCodeException;
use BankAccount\Validation\Loader\BankDataLoaderInterface;
use BankAccount\Validation\Office;
use BankAccount\Validation\ValidationResult;
use BankAccount\Validation\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BankAccountValidator::class)]
#[CoversClass(ValidationResult::class)]
#[UsesClass(AccountNumber::class)]
#[UsesClass(Bank::class)]
#[UsesClass(BankCode::class)]
#[UsesClass(BankData::class)]
#[UsesClass(BankDirectory::class)]
#[UsesClass(CheckDigitMethods::class)]
#[UsesClass(CheckResult::class)]
#[UsesClass(InvalidAccountNumberException::class)]
#[UsesClass(InvalidBankCodeException::class)]
#[UsesClass(Modulus10::class)]
#[UsesClass(NoCheck::class)]
#[UsesClass(Office::class)]
#[UsesClass(ProductTransform::class)]
#[UsesClass(WeightedSum::class)]
final class BankAccountValidatorTest extends TestCase
{
    private BankAccountValidator $validator;

    protected function setUp(): void
    {
        $loader = new class implements BankDataLoaderInterface {
            public function load(): BankData
            {
                $office = new Office('Testbank', 'Testbank', '10115', 'Berlin', null, null, 1, ChangeIndicator::Unchanged, false, null);

                return new BankData([
                    new Bank(BankCode::fromString('12030000'), '00', null, $office),
                    new Bank(BankCode::fromString('45060000'), '09', null, $office),
                    // "E9" is not a Bundesbank method, so it stays unsupported.
                    new Bank(BankCode::fromString('70080000'), 'E9', null, $office),
                ], 'test');
            }
        };

        $this->validator = new BankAccountValidator(new BankDirectory($loader));
    }

    public function test_it_accepts_a_correct_check_digit(): void
    {
        // Test account number for method 00 from the Bundesbank document.
        $result = $this->validator->validate('12030000', '9290701');

        self::assertTrue($result->isValid());
        self::assertSame([], $result->violations);
        self::assertSame(CheckResult::Valid, $result->checkResult);
        self::assertSame('12030000', $result->bank?->bankCode->value);
        self::assertSame('0009290701', $result->accountNumber?->value);
        self::assertTrue($this->validator->isValid(BankCode::fromString('12030000'), AccountNumber::fromString('9290701')));
    }

    public function test_it_rejects_a_wrong_check_digit(): void
    {
        $result = $this->validator->validate('12030000', '9290702');

        self::assertFalse($result->isValid());
        self::assertSame([Violation::InvalidCheckDigit], $result->violations);
        self::assertTrue($result->hasViolation(Violation::InvalidCheckDigit));
        self::assertSame(CheckResult::Invalid, $result->checkResult);
    }

    public function test_account_numbers_a_method_does_not_check_are_valid(): void
    {
        $result = $this->validator->validate('45060000', '1234567890');

        self::assertTrue($result->isValid());
        self::assertSame(CheckResult::NotCheckable, $result->checkResult);
    }

    public function test_it_reports_unsupported_methods(): void
    {
        $result = $this->validator->validate('70080000', '1234567890');

        self::assertSame([Violation::UnsupportedCheckDigitMethod], $result->violations);
        self::assertNull($result->checkResult);
    }

    public function test_it_reports_unknown_bank_codes(): void
    {
        $result = $this->validator->validate('99999999', '1234567890');

        self::assertSame([Violation::UnknownBankCode], $result->violations);
        self::assertNull($result->bank);
        self::assertSame('1234567890', $result->accountNumber?->value);
    }

    public function test_it_reports_all_format_violations(): void
    {
        $result = $this->validator->validate('1203', 'abc');

        self::assertSame([Violation::InvalidBankCode, Violation::InvalidAccountNumber], $result->violations);
        self::assertFalse($this->validator->isValid('12030000', '0'));
    }

    public function test_an_invalid_account_number_is_reported_with_a_known_bank(): void
    {
        $result = $this->validator->validate('12030000', '12345678901');

        self::assertSame([Violation::InvalidAccountNumber], $result->violations);
        self::assertNotNull($result->bank);
    }
}
