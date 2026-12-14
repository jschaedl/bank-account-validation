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

use BankAccount\Validation\BankCode;
use BankAccount\Validation\Exception\InvalidBankCodeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BankCode::class)]
#[CoversClass(InvalidBankCodeException::class)]
final class BankCodeTest extends TestCase
{
    #[DataProvider('validBankCodes')]
    public function test_it_accepts_valid_bank_codes(string $input, string $expected): void
    {
        $bankCode = BankCode::fromString($input);

        self::assertSame($expected, $bankCode->value);
        self::assertSame($expected, (string) $bankCode);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function validBankCodes(): iterable
    {
        yield 'electronic format' => ['10010010', '10010010'];
        yield 'print format' => ['100 100 10', '10010010'];
        yield 'surrounding whitespace' => [' 10010010 ', '10010010'];
    }

    #[DataProvider('invalidBankCodes')]
    public function test_it_rejects_invalid_bank_codes(string $input): void
    {
        $this->expectException(InvalidBankCodeException::class);
        $this->expectExceptionMessage(sprintf('"%s" is not a valid bank code.', $input));

        BankCode::fromString($input);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBankCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['1001001'];
        yield 'too long' => ['100100100'];
        yield 'letters' => ['1001001A'];
        yield 'dashes' => ['100-100-10'];
    }

    public function test_it_compares_bank_codes(): void
    {
        self::assertTrue(BankCode::fromString('10010010')->equals(BankCode::fromString('100 100 10')));
        self::assertFalse(BankCode::fromString('10010010')->equals(BankCode::fromString('10020890')));
    }
}
