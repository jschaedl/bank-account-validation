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
use BankAccount\Validation\Exception\InvalidAccountNumberException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AccountNumber::class)]
#[CoversClass(InvalidAccountNumberException::class)]
final class AccountNumberTest extends TestCase
{
    public function test_it_pads_to_10_digits(): void
    {
        $accountNumber = AccountNumber::fromString(' 12 3456 ');

        self::assertSame('0000123456', $accountNumber->value);
        self::assertSame('0000123456', (string) $accountNumber);
        self::assertSame(123456, $accountNumber->toInt());
        self::assertSame(6, $accountNumber->significantLength());
    }

    public function test_it_returns_digits_by_position(): void
    {
        $accountNumber = AccountNumber::fromString('1234567890');

        self::assertSame(1, $accountNumber->digit(1));
        self::assertSame(0, $accountNumber->digit(10));
        self::assertSame('345', $accountNumber->digits(3, 5));
        self::assertSame('3456789000', $accountNumber->shiftedLeft(2)->value);
    }

    public function test_it_rejects_positions_outside_the_number(): void
    {
        $this->expectException(\OutOfRangeException::class);

        AccountNumber::fromString('1')->digit(11);
    }

    #[DataProvider('invalidAccountNumbers')]
    public function test_it_rejects_invalid_account_numbers(string $value): void
    {
        $this->expectException(InvalidAccountNumberException::class);

        AccountNumber::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAccountNumbers(): iterable
    {
        yield 'empty' => [''];
        yield 'zero' => ['0'];
        yield 'zeros' => ['0000000000'];
        yield 'too long' => ['12345678901'];
        yield 'letters' => ['12345A'];
        yield 'dashes' => ['123-456'];
    }
}
